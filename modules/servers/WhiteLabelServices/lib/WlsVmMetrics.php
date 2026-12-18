<?php

if (!defined('WHMCS')) {
    die('This file cannot be accessed directly');
}

require_once __DIR__ . '/TokenManager.php';
require_once __DIR__ . '/WlsClusterConsole.php';

/**
 * White-Label Proxmox VE Telemetry & RRD Performance Metrics Engine.
 * Fetches live VM status + RRD time-series (CPU, Memory, Network, Disk I/O)
 * using WlsClusterConsole's multi-location cluster discovery and live node lookup.
 * Never exposes Proxmox credentials, tickets, or hostnames to end-user browsers.
 */
class WlsVmMetrics {
    const ALLOWED_TIMEFRAMES = ['hour', 'day', 'week', 'month', 'year'];
    const ALLOWED_CF = ['AVERAGE', 'MAX'];
    const SESSION_TTL = 900; // 15 min cached PVE ticket (PVE tickets live 2h)

    public static function sanitizeTimeframe($raw) {
        $tf = strtolower(trim((string) $raw));
        return in_array($tf, self::ALLOWED_TIMEFRAMES, true) ? $tf : 'hour';
    }

    public static function sanitizeCf($raw) {
        $cf = strtoupper(trim((string) $raw));
        return in_array($cf, self::ALLOWED_CF, true) ? $cf : 'AVERAGE';
    }

    private static function getCachedPveSession($serviceId) {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            return null;
        }
        $key = 'wls_pve_metrics_sess_' . (int) $serviceId;
        if (empty($_SESSION[$key]) || !is_array($_SESSION[$key])) {
            return null;
        }
        $s = $_SESSION[$key];
        $age = time() - (int) ($s['cached_at'] ?? 0);
        if ($age < 0 || $age > self::SESSION_TTL) {
            unset($_SESSION[$key]);
            return null;
        }
        if (empty($s['pve_host']) || empty($s['node']) || empty($s['vmid']) || empty($s['pve_ticket'])) {
            unset($_SESSION[$key]);
            return null;
        }
        return $s;
    }

    private static function storeCachedPveSession($serviceId, array $sess) {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            return;
        }
        $key = 'wls_pve_metrics_sess_' . (int) $serviceId;
        $_SESSION[$key] = [
            'cached_at' => time(),
            'cluster_id' => (string) ($sess['cluster_id'] ?? ''),
            'cluster_name' => (string) ($sess['cluster_name'] ?? ''),
            'pve_host' => (string) ($sess['pve_host'] ?? ''),
            'pve_port' => (int) ($sess['pve_port'] ?? 443),
            'node' => (string) ($sess['node'] ?? ''),
            'vmid' => (int) ($sess['vmid'] ?? 0),
            'vm_type' => ($sess['vm_type'] ?? 'qemu') === 'lxc' ? 'lxc' : 'qemu',
            'pve_ticket' => (string) ($sess['pve_ticket'] ?? ''),
            'pve_csrf' => (string) ($sess['pve_csrf'] ?? ''),
        ];
    }

    private static function clearCachedPveSession($serviceId) {
        if (session_status() === PHP_SESSION_ACTIVE) {
            unset($_SESSION['wls_pve_metrics_sess_' . (int) $serviceId]);
        }
    }

    private static function queryPvePair(array $sess, $timeframe, $cf) {
        $host = (string) $sess['pve_host'];
        $port = (int) ($sess['pve_port'] ?? 443);
        $node = (string) $sess['node'];
        $vmType = ($sess['vm_type'] ?? 'qemu') === 'lxc' ? 'lxc' : 'qemu';
        $vmid = (int) $sess['vmid'];
        $basePath = '/api2/json/nodes/' . rawurlencode($node) . '/' . $vmType . '/' . $vmid;

        $opts = [
            'cookie' => (string) $sess['pve_ticket'],
            'csrf' => (string) ($sess['pve_csrf'] ?? ''),
            'timeout' => 10,
            'connect_timeout' => 4,
        ];

        $curResp = WhiteLabelServices_pveApiRequest($host, $port, 'GET', $basePath . '/status/current', $opts);
        if (!$curResp['ok']) {
            return ['ok' => false, 'http_code' => (int) ($curResp['http_code'] ?? 0), 'error' => 'status/current HTTP ' . ($curResp['http_code'] ?? 0)];
        }

        $rrdUrl = $basePath . '/rrddata?timeframe=' . rawurlencode($timeframe) . '&cf=' . rawurlencode($cf);
        $rrdResp = WhiteLabelServices_pveApiRequest($host, $port, 'GET', $rrdUrl, $opts);
        if (!$rrdResp['ok']) {
            return ['ok' => false, 'http_code' => (int) ($rrdResp['http_code'] ?? 0), 'error' => 'rrddata HTTP ' . ($rrdResp['http_code'] ?? 0)];
        }

        return [
            'ok' => true,
            'current' => is_array($curResp['body']['data'] ?? null) ? $curResp['body']['data'] : [],
            'rrd' => is_array($rrdResp['body']['data'] ?? null) ? $rrdResp['body']['data'] : [],
        ];
    }

    /**
     * Fetch live VM telemetry and RRD time series for a WHMCS service.
     *
     * @param array  $params          WHMCS module params (must contain serviceid)
     * @param string $timeframe       hour | day | week | month | year
     * @param string $cf              AVERAGE | MAX
     * @param bool   $includeAdminMeta Include cluster/node/vmid metadata (ADMIN ONLY; false for end-users)
     * @return array
     */
    public static function fetchMetrics(array $params, $timeframe = 'hour', $cf = 'AVERAGE', $includeAdminMeta = false) {
        $serviceId = (int) ($params['serviceid'] ?? 0);
        if ($serviceId <= 0) {
            return ['ok' => false, 'error' => 'Invalid service ID'];
        }

        $tf = self::sanitizeTimeframe($timeframe);
        $cfClean = self::sanitizeCf($cf);

        $sess = self::getCachedPveSession($serviceId);
        $pair = null;

        if ($sess !== null) {
            $pair = self::queryPvePair($sess, $tf, $cfClean);
            if (!$pair['ok']) {
                $hc = (int) ($pair['http_code'] ?? 0);
                // Only clear cached PVE session & re-discover on auth expiry (401) or node migration (404/500), never on 403/503/timeout
                if (in_array($hc, [401, 404, 500], true)) {
                    self::clearCachedPveSession($serviceId);
                    $sess = null;
                    $pair = null;
                } else {
                    return [
                        'ok' => false,
                        'error' => $includeAdminMeta
                            ? ('Could not fetch telemetry from hypervisor (' . ($pair['error'] ?? 'unknown') . ')')
                            : 'Telemetry temporarily unavailable',
                    ];
                }
            }
        }

        if ($sess === null) {
            $sess = WlsClusterConsole::prepareConsoleSession($params);
            if (!is_array($sess) || !empty($sess['error'])) {
                return [
                    'ok' => false,
                    'error' => ($includeAdminMeta && is_array($sess) && !empty($sess['error']))
                        ? (string) $sess['error']
                        : 'Telemetry temporarily unavailable',
                ];
            }
            self::storeCachedPveSession($serviceId, $sess);
            $pair = self::queryPvePair($sess, $tf, $cfClean);
            if (!$pair['ok']) {
                if (in_array((int) ($pair['http_code'] ?? 0), [401, 404, 500], true)) {
                    self::clearCachedPveSession($serviceId);
                }
                return [
                    'ok' => false,
                    'error' => $includeAdminMeta
                        ? ('Could not fetch telemetry from hypervisor (' . ($pair['error'] ?? 'unknown') . ')')
                        : 'Telemetry temporarily unavailable',
                ];
            }
        }

        $curRaw = $pair['current'];
        $rrdRaw = $pair['rrd'];

        // Normalize current snapshot
        $cpus = max(1, (int) ($curRaw['cpus'] ?? 1));
        $cpuPctNow = isset($curRaw['cpu']) && is_numeric($curRaw['cpu'])
            ? round(max(0.0, min(100.0, ((float) $curRaw['cpu']) * 100.0)), 2)
            : 0.0;
        $memBytes = isset($curRaw['mem']) && is_numeric($curRaw['mem']) ? max(0, (int) $curRaw['mem']) : 0;
        $maxMemBytes = isset($curRaw['maxmem']) && is_numeric($curRaw['maxmem']) ? max(0, (int) $curRaw['maxmem']) : 0;
        $memPctNow = ($maxMemBytes > 0) ? round(min(100.0, ($memBytes / $maxMemBytes) * 100.0), 2) : 0.0;
        $diskBytes = isset($curRaw['disk']) && is_numeric($curRaw['disk']) ? max(0, (int) $curRaw['disk']) : 0;
        $maxDiskBytes = isset($curRaw['maxdisk']) && is_numeric($curRaw['maxdisk']) ? max(0, (int) $curRaw['maxdisk']) : 0;
        $uptimeSec = isset($curRaw['uptime']) && is_numeric($curRaw['uptime']) ? max(0, (int) $curRaw['uptime']) : 0;
        $vmStatus = strtolower(trim((string) ($curRaw['status'] ?? 'unknown')));

        // Normalize RRD series points
        $series = [];
        $cpuSum = 0.0; $cpuCnt = 0; $cpuPeak = 0.0;
        $memPctSum = 0.0; $memCnt = 0; $memPctPeak = 0.0; $memPeakBytes = 0.0;
        $netInPeak = 0.0; $netOutPeak = 0.0; $netInLast = 0.0; $netOutLast = 0.0;
        $diskReadPeak = 0.0; $diskWritePeak = 0.0; $diskReadLast = 0.0; $diskWriteLast = 0.0;

        foreach ($rrdRaw as $pt) {
            if (!is_array($pt) || empty($pt['time'])) {
                continue;
            }
            $ts = (int) $pt['time'];

            $pCpu = (isset($pt['cpu']) && is_numeric($pt['cpu']))
                ? round(max(0.0, min(100.0, ((float) $pt['cpu']) * 100.0)), 2)
                : null;
            $pMem = (isset($pt['mem']) && is_numeric($pt['mem'])) ? round(max(0.0, (float) $pt['mem']), 0) : null;
            $pMaxMem = (isset($pt['maxmem']) && is_numeric($pt['maxmem'])) ? round(max(0.0, (float) $pt['maxmem']), 0) : ($maxMemBytes > 0 ? (float) $maxMemBytes : null);
            $pNetIn = (isset($pt['netin']) && is_numeric($pt['netin'])) ? round(max(0.0, (float) $pt['netin']), 2) : null;
            $pNetOut = (isset($pt['netout']) && is_numeric($pt['netout'])) ? round(max(0.0, (float) $pt['netout']), 2) : null;
            $pDiskRead = (isset($pt['diskread']) && is_numeric($pt['diskread'])) ? round(max(0.0, (float) $pt['diskread']), 2) : null;
            $pDiskWrite = (isset($pt['diskwrite']) && is_numeric($pt['diskwrite'])) ? round(max(0.0, (float) $pt['diskwrite']), 2) : null;

            if ($pCpu !== null) {
                $cpuSum += $pCpu;
                $cpuCnt++;
                if ($pCpu > $cpuPeak) $cpuPeak = $pCpu;
            }
            if ($pMem !== null && $pMaxMem !== null && $pMaxMem > 0) {
                $mp = min(100.0, ($pMem / $pMaxMem) * 100.0);
                $memPctSum += $mp;
                $memCnt++;
                if ($mp > $memPctPeak) $memPctPeak = $mp;
                if ($pMem > $memPeakBytes) $memPeakBytes = $pMem;
            }
            if ($pNetIn !== null && $pNetIn > $netInPeak) {
                $netInPeak = $pNetIn;
            }
            if ($pNetOut !== null && $pNetOut > $netOutPeak) {
                $netOutPeak = $pNetOut;
            }
            if ($pDiskRead !== null && $pDiskRead > $diskReadPeak) {
                $diskReadPeak = $pDiskRead;
            }
            if ($pDiskWrite !== null && $pDiskWrite > $diskWritePeak) {
                $diskWritePeak = $pDiskWrite;
            }

            $series[] = [
                't' => $ts,
                'cpu' => $pCpu,
                'mem' => $pMem,
                'maxmem' => $pMaxMem,
                'netin' => $pNetIn,
                'netout' => $pNetOut,
                'diskread' => $pDiskRead,
                'diskwrite' => $pDiskWrite,
            ];
        }

        // Sort chronologically first, then derive latest rates from chronological tail
        usort($series, function ($a, $b) {
            return $a['t'] <=> $b['t'];
        });

        $netInLast = 0.0; $netOutLast = 0.0; $diskReadLast = 0.0; $diskWriteLast = 0.0;
        if ($vmStatus === 'running') {
            foreach ($series as $spItem) {
                if ($spItem['netin'] !== null) $netInLast = (float) $spItem['netin'];
                if ($spItem['netout'] !== null) $netOutLast = (float) $spItem['netout'];
                if ($spItem['diskread'] !== null) $diskReadLast = (float) $spItem['diskread'];
                if ($spItem['diskwrite'] !== null) $diskWriteLast = (float) $spItem['diskwrite'];
            }
        }

        $result = [
            'ok' => true,
            'timeframe' => $tf,
            'cf' => $cfClean,
            'fetched_at' => time(),
            'current' => [
                'status' => $vmStatus,
                'cpu_pct' => $cpuPctNow,
                'cpus' => $cpus,
                'mem_bytes' => $memBytes,
                'maxmem_bytes' => $maxMemBytes,
                'mem_pct' => $memPctNow,
                'disk_bytes' => $diskBytes,
                'maxdisk_bytes' => $maxDiskBytes,
                'netin_total' => isset($curRaw['netin']) && is_numeric($curRaw['netin']) ? max(0, (int) $curRaw['netin']) : 0,
                'netout_total' => isset($curRaw['netout']) && is_numeric($curRaw['netout']) ? max(0, (int) $curRaw['netout']) : 0,
                'diskread_total' => isset($curRaw['diskread']) && is_numeric($curRaw['diskread']) ? max(0, (int) $curRaw['diskread']) : 0,
                'diskwrite_total' => isset($curRaw['diskwrite']) && is_numeric($curRaw['diskwrite']) ? max(0, (int) $curRaw['diskwrite']) : 0,
                'netin_rate' => round($netInLast, 2),
                'netout_rate' => round($netOutLast, 2),
                'diskread_rate' => round($diskReadLast, 2),
                'diskwrite_rate' => round($diskWriteLast, 2),
                'uptime' => $uptimeSec,
            ],
            'summary' => [
                'points' => count($series),
                'cpu_avg' => $cpuCnt > 0 ? round($cpuSum / $cpuCnt, 2) : 0.0,
                'cpu_peak' => round($cpuPeak, 2),
                'mem_avg_pct' => $memCnt > 0 ? round($memPctSum / $memCnt, 2) : 0.0,
                'mem_peak_pct' => round($memPctPeak, 2),
                'mem_peak_bytes' => round($memPeakBytes, 0),
                'netin_peak' => round($netInPeak, 2),
                'netout_peak' => round($netOutPeak, 2),
                'diskread_peak' => round($diskReadPeak, 2),
                'diskwrite_peak' => round($diskWritePeak, 2),
            ],
            'series' => $series,
        ];

        if ($includeAdminMeta) {
            $result['admin_meta'] = [
                'cluster_id' => (string) ($sess['cluster_id'] ?? ''),
                'node' => (string) ($sess['node'] ?? ''),
                'vm_type' => (string) ($sess['vm_type'] ?? 'qemu'),
                'vmid' => (int) ($sess['vmid'] ?? 0),
            ];
        }

        return $result;
    }
}
