/* ==========================================================================
   WhiteLabelServices — Luxury HiDPI Interactive Telemetry Chart Engine (v1.0)
   Self-hosted, zero CDN dependencies, ES5-safe, Retina Canvas + Glass Tooltips
   ========================================================================== */
(function (root) {
    'use strict';

    function esc(val) {
        if (val === null || val === undefined) return '';
        return String(val)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function formatPercent(v) {
        var n = Number(v);
        if (!isFinite(n) || n < 0) n = 0;
        return (n >= 10 ? n.toFixed(1) : n.toFixed(2)) + '%';
    }

    function formatBytes(bytes, dec) {
        var b = Number(bytes);
        if (!isFinite(b) || b <= 0) return '0 B';
        var d = typeof dec === 'number' ? dec : 2;
        var units = ['B', 'KB', 'MB', 'GB', 'TB', 'PB'];
        var i = Math.floor(Math.log(b) / Math.log(1024));
        if (i < 0) i = 0;
        if (i >= units.length) i = units.length - 1;
        var val = b / Math.pow(1024, i);
        return (val >= 100 ? val.toFixed(0) : (val >= 10 ? val.toFixed(1) : val.toFixed(d))) + ' ' + units[i];
    }

    function formatBytesPerSec(bps) {
        var b = Number(bps);
        if (!isFinite(b) || b <= 0) return '0 B/s';
        return formatBytes(b, 1) + '/s';
    }

    function formatBitsPerSec(bytesPerSec) {
        var bits = Number(bytesPerSec) * 8;
        if (!isFinite(bits) || bits <= 0) return '0 bps';
        var units = ['bps', 'Kbps', 'Mbps', 'Gbps', 'Tbps'];
        var i = Math.floor(Math.log(bits) / Math.log(1000));
        if (i < 0) i = 0;
        if (i >= units.length) i = units.length - 1;
        var val = bits / Math.pow(1000, i);
        return (val >= 100 ? val.toFixed(0) : (val >= 10 ? val.toFixed(1) : val.toFixed(2))) + ' ' + units[i];
    }

    function formatUptime(sec, labels) {
        var s = Math.max(0, parseInt(sec, 10) || 0);
        var l = labels || {};
        var dLbl = l.d || 'd';
        var hLbl = l.h || 'h';
        var mLbl = l.m || 'm';
        if (s < 60) return '< 1' + mLbl;
        var days = Math.floor(s / 86400);
        var hours = Math.floor((s % 86400) / 3600);
        var mins = Math.floor((s % 3600) / 60);
        var parts = [];
        if (days > 0) parts.push(days + dLbl);
        if (hours > 0 || days > 0) parts.push(hours + hLbl);
        parts.push(mins + mLbl);
        return parts.join(' ');
    }

    function pad2(n) { return n < 10 ? '0' + n : String(n); }

    function getShortMonth(d, locale) {
        var fallback = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
        try {
            if (typeof Intl !== 'undefined' && Intl.DateTimeFormat) {
                return new Intl.DateTimeFormat(locale || (document.documentElement && document.documentElement.lang) || undefined, { month: 'short' }).format(d);
            }
        } catch (e) {}
        return fallback[d.getMonth()] || '';
    }

    function formatAxisTime(ts, timeframe, locale) {
        var d = new Date(ts * 1000);
        if (isNaN(d.getTime())) return '';
        if (timeframe === 'hour' || timeframe === 'day') {
            return pad2(d.getHours()) + ':' + pad2(d.getMinutes());
        }
        var mon = getShortMonth(d, locale);
        if (timeframe === 'week' || timeframe === 'month') {
            return pad2(d.getDate()) + ' ' + mon;
        }
        return mon + ' ' + String(d.getFullYear()).slice(-2);
    }

    function formatTooltipTime(ts, timeframe, locale) {
        var d = new Date(ts * 1000);
        if (isNaN(d.getTime())) return '';
        var base = pad2(d.getDate()) + ' ' + getShortMonth(d, locale) + ' ' + d.getFullYear();
        if (timeframe === 'year') return base;
        return base + ' • ' + pad2(d.getHours()) + ':' + pad2(d.getMinutes());
    }

    function hexToRgba(hex, alpha) {
        var c = String(hex || '#6366f1').replace('#', '');
        if (c.length === 3) c = c[0] + c[0] + c[1] + c[1] + c[2] + c[2];
        var num = parseInt(c, 16);
        var r = (num >> 16) & 255;
        var g = (num >> 8) & 255;
        var b = num & 255;
        return 'rgba(' + r + ',' + g + ',' + b + ',' + alpha + ')';
    }

    function resolvePalette(themeMode) {
        var isDark = false;
        if (themeMode === 'dark') {
            isDark = true;
        } else if (themeMode === 'light') {
            isDark = false;
        } else {
            var caRoot = document.getElementById('wls-ca-root');
            var caTheme = caRoot ? caRoot.getAttribute('data-wls-resolved-theme') : '';
            if (caTheme === 'dark') {
                isDark = true;
            } else if (caTheme === 'light') {
                isDark = false;
            } else {
                var htmlTheme = document.documentElement.getAttribute('data-wls-theme');
                if (htmlTheme === 'pearl') isDark = false;
                else if (document.querySelector('.wls-sidebar')) isDark = true;
            }
        }
        if (isDark) {
            return {
                dark: true,
                grid: 'rgba(255, 255, 255, 0.065)',
                axisText: '#7c8aa5',
                crosshair: 'rgba(165, 180, 252, 0.45)',
                dotRing: '#111520',
                tooltipBg: 'rgba(15, 20, 34, 0.94)',
                tooltipBorder: 'rgba(255, 255, 255, 0.14)',
                tooltipText: '#f4f6fb',
                tooltipMuted: '#98a2b8',
                refLine: 'rgba(148, 163, 184, 0.30)'
            };
        }
        return {
            dark: false,
            grid: 'rgba(15, 23, 42, 0.075)',
            axisText: '#64748b',
            crosshair: 'rgba(79, 70, 229, 0.38)',
            dotRing: '#ffffff',
            tooltipBg: 'rgba(15, 23, 42, 0.94)',
            tooltipBorder: 'rgba(255, 255, 255, 0.12)',
            tooltipText: '#f8fafc',
            tooltipMuted: '#cbd5e1',
            refLine: 'rgba(100, 116, 139, 0.30)'
        };
    }

    // Smooth non-overshooting cubic path helper
    function traceSmoothPath(ctx, pts) {
        if (!pts.length) return;
        ctx.moveTo(pts[0].x, pts[0].y);
        if (pts.length === 1) return;
        for (var i = 0; i < pts.length - 1; i++) {
            var p0 = pts[i];
            var p1 = pts[i + 1];
            var midX = (p0.x + p1.x) / 2;
            ctx.bezierCurveTo(midX, p0.y, midX, p1.y, p1.x, p1.y);
        }
    }

    function renderChart(canvas, cfg) {
        if (!canvas || !canvas.getContext) return;
        var wrap = canvas.parentNode;
        var rect = wrap.getBoundingClientRect();
        var width = Math.max(260, Math.floor(rect.width || 420));
        var height = cfg.height || 195;
        var dpr = Math.min(window.devicePixelRatio || 1, 2);

        canvas.width = width * dpr;
        canvas.height = height * dpr;
        canvas.style.width = width + 'px';
        canvas.style.height = height + 'px';

        var palette = resolvePalette(cfg.theme || 'auto');
        var times = cfg.times || [];
        var seriesList = cfg.series || [];
        var fmtY = cfg.formatY || function (v) { return String(v); };
        var timeframe = cfg.timeframe || 'hour';

        var padL = 62;
        var padR = 14;
        var padT = 14;
        var padB = 28;
        var plotW = Math.max(40, width - padL - padR);
        var plotH = Math.max(40, height - padT - padB);

        // Compute Y max
        var yMax = 0;
        var i, j;
        for (i = 0; i < seriesList.length; i++) {
            var vals = seriesList[i].values || [];
            for (j = 0; j < vals.length; j++) {
                if (vals[j] !== null && vals[j] !== undefined && isFinite(vals[j]) && vals[j] > yMax) {
                    yMax = vals[j];
                }
            }
        }
        if (typeof cfg.fixedMax === 'number' && cfg.fixedMax > 0) {
            yMax = Math.max(yMax, cfg.fixedMax);
        } else {
            yMax = yMax > 0 ? yMax * 1.18 : (cfg.minMax || 10);
        }
        if (typeof cfg.capMax === 'number' && yMax > cfg.capMax) {
            yMax = cfg.capMax;
        }
        if (typeof cfg.minMax === 'number' && yMax < cfg.minMax) {
            yMax = cfg.minMax;
        }

        var minT = times.length ? Number(times[0]) : 0;
        var maxT = times.length ? Number(times[times.length - 1]) : 0;
        var spanT = maxT - minT;

        function xForIndex(idx) {
            if (times.length <= 1) return padL + plotW / 2;
            if (spanT > 0 && isFinite(times[idx])) {
                return padL + ((Number(times[idx]) - minT) / spanT) * plotW;
            }
            return padL + (idx / (times.length - 1)) * plotW;
        }

        function yForValue(v) {
            var clamped = Math.max(0, Math.min(yMax, v));
            return padT + plotH - (clamped / yMax) * plotH;
        }

        function draw(hoverIdx) {
            var ctx = canvas.getContext('2d');
            ctx.save();
            ctx.scale(dpr, dpr);
            ctx.clearRect(0, 0, width, height);

            // Horizontal dashed grid + Y labels (4 ticks)
            var ticks = 4;
            ctx.font = '500 11px Inter, -apple-system, BlinkMacSystemFont, sans-serif';
            ctx.textAlign = 'right';
            ctx.textBaseline = 'middle';
            for (var t = 0; t <= ticks; t++) {
                var val = (yMax / ticks) * (ticks - t);
                var y = padT + (plotH / ticks) * t;
                ctx.beginPath();
                ctx.strokeStyle = palette.grid;
                ctx.lineWidth = 1;
                ctx.setLineDash(t === ticks ? [] : [3, 4]);
                ctx.moveTo(padL, Math.round(y) + 0.5);
                ctx.lineTo(width - padR, Math.round(y) + 0.5);
                ctx.stroke();

                ctx.fillStyle = palette.axisText;
                ctx.fillText(fmtY(val), padL - 8, y);
            }
            ctx.setLineDash([]);

            // X-axis labels (5 evenly spaced)
            if (times.length > 0) {
                var xCount = Math.min(5, times.length);
                ctx.textAlign = 'center';
                ctx.textBaseline = 'top';
                ctx.fillStyle = palette.axisText;
                for (var xi = 0; xi < xCount; xi++) {
                    var idx = xCount === 1 ? 0 : Math.round((xi / (xCount - 1)) * (times.length - 1));
                    var xPos = xForIndex(idx);
                    if (xi === 0) ctx.textAlign = 'left';
                    else if (xi === xCount - 1) ctx.textAlign = 'right';
                    else ctx.textAlign = 'center';
                    ctx.fillText(formatAxisTime(times[idx], timeframe, cfg.locale), xPos, padT + plotH + 8);
                }
            }

            if (!times.length) {
                ctx.textAlign = 'center';
                ctx.textBaseline = 'middle';
                ctx.fillStyle = palette.axisText;
                ctx.font = '500 12px Inter, sans-serif';
                ctx.fillText(cfg.noDataText || 'No telemetry data', padL + plotW / 2, padT + plotH / 2);
                ctx.restore();
                return;
            }

            // Optional ceiling reference line (e.g. Allocated RAM)
            if (typeof cfg.refLineValue === 'number' && cfg.refLineValue > 0 && cfg.refLineValue <= yMax) {
                var ry = yForValue(cfg.refLineValue);
                ctx.beginPath();
                ctx.strokeStyle = palette.refLine;
                ctx.lineWidth = 1;
                ctx.setLineDash([5, 4]);
                ctx.moveTo(padL, ry);
                ctx.lineTo(width - padR, ry);
                ctx.stroke();
                ctx.setLineDash([]);
            }

            // Draw each series (fill gradient + crisp stroke)
            for (var sIdx = 0; sIdx < seriesList.length; sIdx++) {
                var s = seriesList[sIdx];
                var sVals = s.values || [];
                var color = s.color || '#6366f1';

                // Split into contiguous non-null segments
                var segs = [];
                var curSeg = [];
                for (var p = 0; p < sVals.length; p++) {
                    var v = sVals[p];
                    if (v !== null && v !== undefined && isFinite(v)) {
                        curSeg.push({ x: xForIndex(p), y: yForValue(v), v: v, idx: p });
                    } else if (curSeg.length) {
                        segs.push(curSeg);
                        curSeg = [];
                    }
                }
                if (curSeg.length) segs.push(curSeg);

                for (var g = 0; g < segs.length; g++) {
                    var pts = segs[g];
                    if (pts.length > 1) {
                        var grad = ctx.createLinearGradient(0, padT, 0, padT + plotH);
                        grad.addColorStop(0, hexToRgba(color, palette.dark ? 0.34 : 0.24));
                        grad.addColorStop(1, hexToRgba(color, 0.01));

                        ctx.beginPath();
                        traceSmoothPath(ctx, pts);
                        ctx.lineTo(pts[pts.length - 1].x, padT + plotH);
                        ctx.lineTo(pts[0].x, padT + plotH);
                        ctx.closePath();
                        ctx.fillStyle = grad;
                        ctx.fill();

                        ctx.beginPath();
                        traceSmoothPath(ctx, pts);
                        ctx.strokeStyle = color;
                        ctx.lineWidth = 2.1;
                        ctx.lineJoin = 'round';
                        ctx.lineCap = 'round';
                        ctx.stroke();
                    } else if (pts.length === 1) {
                        ctx.beginPath();
                        ctx.arc(pts[0].x, pts[0].y, 3.5, 0, Math.PI * 2);
                        ctx.fillStyle = color;
                        ctx.fill();
                    }
                }
            }

            // Hover Crosshair + Active Dots
            if (typeof hoverIdx === 'number' && hoverIdx >= 0 && hoverIdx < times.length) {
                var hx = xForIndex(hoverIdx);
                ctx.beginPath();
                ctx.strokeStyle = palette.crosshair;
                ctx.lineWidth = 1.2;
                ctx.setLineDash([3, 3]);
                ctx.moveTo(Math.round(hx) + 0.5, padT);
                ctx.lineTo(Math.round(hx) + 0.5, padT + plotH);
                ctx.stroke();
                ctx.setLineDash([]);

                for (var hi = 0; hi < seriesList.length; hi++) {
                    var hs = seriesList[hi];
                    var hv = hs.values ? hs.values[hoverIdx] : null;
                    if (hv === null || hv === undefined || !isFinite(hv)) continue;
                    var hy = yForValue(hv);
                    ctx.beginPath();
                    ctx.arc(hx, hy, 5.2, 0, Math.PI * 2);
                    ctx.fillStyle = palette.dotRing;
                    ctx.fill();
                    ctx.beginPath();
                    ctx.arc(hx, hy, 3.6, 0, Math.PI * 2);
                    ctx.fillStyle = hs.color || '#6366f1';
                    ctx.fill();
                }
            }

            ctx.restore();
        }

        draw(-1);

        // Tooltip DOM element inside chart wrap
        var tip = wrap.querySelector('.wls-chart-tooltip');
        if (!tip) {
            tip = document.createElement('div');
            tip.className = 'wls-chart-tooltip';
            wrap.appendChild(tip);
        }
        tip.style.display = 'none';
        tip.style.background = palette.tooltipBg;
        tip.style.borderColor = palette.tooltipBorder;
        tip.style.color = palette.tooltipText;

        function handlePointer(clientX) {
            if (!times.length) return;
            var box = canvas.getBoundingClientRect();
            var relX = clientX - box.left;
            if (relX < padL - 10 || relX > width - padR + 10) {
                draw(-1);
                tip.style.display = 'none';
                return;
            }
            var ratio = Math.max(0, Math.min(1, (relX - padL) / plotW));
            var idx = Math.round(ratio * (times.length - 1));
            if (spanT > 0) {
                var targetT = minT + ratio * spanT;
                var bestIdx = 0;
                var bestDiff = Math.abs(Number(times[0]) - targetT);
                for (var ti = 1; ti < times.length; ti++) {
                    var diff = Math.abs(Number(times[ti]) - targetT);
                    if (diff < bestDiff) { bestDiff = diff; bestIdx = ti; }
                }
                idx = bestIdx;
            }
            draw(idx);

            var rowsHtml = '<div style="font-size:11px;color:' + palette.tooltipMuted + ';margin-bottom:5px;font-weight:600;">'
                + esc(formatTooltipTime(times[idx], timeframe, cfg.locale)) + '</div>';
            for (var si = 0; si < seriesList.length; si++) {
                var sObj = seriesList[si];
                var sv = sObj.values ? sObj.values[idx] : null;
                var valStr = (sv === null || sv === undefined || !isFinite(sv)) ? '—' : fmtY(sv);
                rowsHtml += '<div style="display:flex;align-items:center;justify-content:space-between;gap:14px;font-size:12px;line-height:1.55;">'
                    + '<span style="display:inline-flex;align-items:center;gap:6px;"><span style="width:8px;height:8px;border-radius:50%;background:' + esc(sObj.color) + ';display:inline-block;"></span>'
                    + '<span style="color:' + palette.tooltipMuted + ';">' + esc(sObj.label) + '</span></span>'
                    + '<strong style="font-variant-numeric:tabular-nums;color:' + palette.tooltipText + ';">' + esc(valStr) + '</strong></div>';
            }
            tip.innerHTML = rowsHtml;
            tip.style.display = 'block';

            var tipW = tip.offsetWidth || 160;
            var anchorX = xForIndex(idx);
            var leftPos = anchorX + 12;
            if (leftPos + tipW > width - 6) {
                leftPos = Math.max(6, anchorX - tipW - 12);
            }
            tip.style.left = leftPos + 'px';
            tip.style.top = '10px';
        }

        // Replace handlers safely without stacking
        canvas.onmousemove = function (e) { handlePointer(e.clientX); };
        canvas.ontouchmove = function (e) {
            if (e.touches && e.touches.length) handlePointer(e.touches[0].clientX);
        };
        canvas.onmouseleave = function () { draw(-1); tip.style.display = 'none'; };
        canvas.ontouchend = function () { draw(-1); tip.style.display = 'none'; };
        canvas._wlsRedraw = function () { renderChart(canvas, cfg); };
    }

    function renderDashboard(container, data, options) {
        if (!container || !data) return;
        var opts = options || {};
        var labels = opts.labels || {};
        var theme = opts.theme || 'auto';
        var cur = data.current || {};
        var sum = data.summary || {};
        var series = data.series || [];
        var tf = data.timeframe || 'hour';

        var L = {
            cpu: labels.cpu || 'CPU Usage',
            memory: labels.memory || 'Memory Usage',
            network: labels.network || 'Network Traffic',
            diskio: labels.diskio || 'Disk I/O',
            uptime: labels.uptime || 'Uptime',
            current: labels.current || 'Current',
            avg: labels.avg || 'Avg',
            peak: labels.peak || 'Peak',
            inbound: labels.inbound || 'Inbound',
            outbound: labels.outbound || 'Outbound',
            read: labels.read || 'Read',
            write: labels.write || 'Write',
            total: labels.total || 'Total',
            vcpu: labels.vcpu || 'vCPU',
            noData: labels.noData || 'No telemetry data for this timeframe',
            d: labels.d || 'd',
            h: labels.h || 'h',
            m: labels.m || 'm'
        };

        var times = [];
        var cpuVals = [];
        var memVals = [];
        var netInVals = [];
        var netOutVals = [];
        var diskReadVals = [];
        var diskWriteVals = [];

        for (var i = 0; i < series.length; i++) {
            var pt = series[i];
            times.push(pt.t);
            cpuVals.push(pt.cpu);
            memVals.push(pt.mem);
            netInVals.push(pt.netin);
            netOutVals.push(pt.netout);
            diskReadVals.push(pt.diskread);
            diskWriteVals.push(pt.diskwrite);
        }

        var palette = resolvePalette(theme);
        var netInColor = palette.dark ? '#38bdf8' : '#0284c7';
        var netOutColor = palette.dark ? '#f59e0b' : '#d97706';
        var cpuBaseColor = palette.dark ? '#6366f1' : '#4f46e5';
        var memBaseColor = palette.dark ? '#10b981' : '#059669';
        var diskReadColor = palette.dark ? '#8b5cf6' : '#7c3aed';
        var diskWriteColor = palette.dark ? '#f43f5e' : '#e11d48';
        var readShort = labels.readShort || (L.read ? L.read.charAt(0).toUpperCase() : 'R');
        var writeShort = labels.writeShort || (L.write ? L.write.charAt(0).toUpperCase() : 'W');
        var netModeLabel = (String(data.cf || 'AVERAGE').toUpperCase() === 'MAX') ? L.peak : L.current;

        var cpuPct = Number(cur.cpu_pct || 0);
        var memPct = Number(cur.mem_pct || 0);
        var cpuColor = cpuPct >= 85 ? diskWriteColor : (cpuPct >= 65 ? netOutColor : cpuBaseColor);
        var memColor = memPct >= 90 ? diskWriteColor : (memPct >= 75 ? netOutColor : memBaseColor);

        var html = ''
            + '<div class="wls-metrics-kpis">'
            + '  <div class="wls-mkpi-card">'
            + '    <div class="wls-mkpi-head"><span class="wls-mkpi-label"><i class="fas fa-microchip" style="color:' + cpuBaseColor + ';"></i> ' + esc(L.cpu) + '</span><span class="wls-mkpi-pill">' + esc(cur.cpus || 1) + ' ' + esc(L.vcpu) + '</span></div>'
            + '    <div class="wls-mkpi-val">' + esc(formatPercent(cpuPct)) + '</div>'
            + '    <div class="wls-mkpi-bar"><div class="wls-mkpi-bar-fill" style="width:' + Math.min(100, Math.max(2, cpuPct)) + '%;background:' + cpuColor + ';"></div></div>'
            + '    <div class="wls-mkpi-sub">' + esc(L.avg) + ': <strong>' + esc(formatPercent(sum.cpu_avg || 0)) + '</strong> &bull; ' + esc(L.peak) + ': <strong>' + esc(formatPercent(sum.cpu_peak || 0)) + '</strong></div>'
            + '  </div>'
            + '  <div class="wls-mkpi-card">'
            + '    <div class="wls-mkpi-head"><span class="wls-mkpi-label"><i class="fas fa-memory" style="color:' + memBaseColor + ';"></i> ' + esc(L.memory) + '</span><span class="wls-mkpi-pill">' + esc(formatPercent(memPct)) + '</span></div>'
            + '    <div class="wls-mkpi-val">' + esc(formatBytes(cur.mem_bytes || 0, 1)) + ' <span class="wls-mkpi-unit">/ ' + esc(formatBytes(cur.maxmem_bytes || 0, 1)) + '</span></div>'
            + '    <div class="wls-mkpi-bar"><div class="wls-mkpi-bar-fill" style="width:' + Math.min(100, Math.max(2, memPct)) + '%;background:' + memColor + ';"></div></div>'
            + '    <div class="wls-mkpi-sub">' + esc(L.avg) + ': <strong>' + esc(formatPercent(sum.mem_avg_pct || 0)) + '</strong> &bull; ' + esc(L.peak) + ': <strong>' + esc(formatPercent(sum.mem_peak_pct || 0)) + '</strong></div>'
            + '  </div>'
            + '  <div class="wls-mkpi-card">'
            + '    <div class="wls-mkpi-head"><span class="wls-mkpi-label"><i class="fas fa-network-wired" style="color:' + netInColor + ';"></i> ' + esc(L.network) + '</span><span class="wls-mkpi-pill">' + esc(netModeLabel) + '</span></div>'
            + '    <div class="wls-mkpi-val" style="font-size:1.08rem;">'
            + '      <span style="color:' + netInColor + ';">&darr; ' + esc(formatBitsPerSec(cur.netin_rate || 0)) + '</span>'
            + '      <span style="opacity:0.35;margin:0 5px;">/</span>'
            + '      <span style="color:' + netOutColor + ';">&uarr; ' + esc(formatBitsPerSec(cur.netout_rate || 0)) + '</span>'
            + '    </div>'
            + '    <div class="wls-mkpi-sub" style="margin-top:10px;">' + esc(L.total) + ': <strong>&darr; ' + esc(formatBytes(cur.netin_total || 0, 1)) + '</strong> &bull; <strong>&uarr; ' + esc(formatBytes(cur.netout_total || 0, 1)) + '</strong></div>'
            + '  </div>'
            + '  <div class="wls-mkpi-card">'
            + '    <div class="wls-mkpi-head"><span class="wls-mkpi-label"><i class="fas fa-hdd" style="color:' + diskReadColor + ';"></i> ' + esc(L.diskio) + '</span><span class="wls-mkpi-pill"><i class="fas fa-clock" style="margin-right:3px;"></i>' + esc(formatUptime(cur.uptime || 0, L)) + '</span></div>'
            + '    <div class="wls-mkpi-val" style="font-size:1.08rem;">'
            + '      <span style="color:' + diskReadColor + ';">' + esc(readShort) + ' ' + esc(formatBytesPerSec(cur.diskread_rate || 0)) + '</span>'
            + '      <span style="opacity:0.35;margin:0 5px;">/</span>'
            + '      <span style="color:' + diskWriteColor + ';">' + esc(writeShort) + ' ' + esc(formatBytesPerSec(cur.diskwrite_rate || 0)) + '</span>'
            + '    </div>'
            + '    <div class="wls-mkpi-sub" style="margin-top:10px;">' + esc(L.peak) + ': <strong>' + esc(readShort) + ' ' + esc(formatBytesPerSec(sum.diskread_peak || 0)) + '</strong> &bull; <strong>' + esc(writeShort) + ' ' + esc(formatBytesPerSec(sum.diskwrite_peak || 0)) + '</strong></div>'
            + '  </div>'
            + '</div>'
            + '<div class="wls-metrics-grid">'
            + '  <div class="wls-chart-card">'
            + '    <div class="wls-chart-card-head">'
            + '      <div class="wls-chart-title"><span class="wls-chart-dot" style="background:' + cpuBaseColor + ';"></span> ' + esc(L.cpu) + ' (%)</div>'
            + '      <div class="wls-chart-legend"><span>' + esc(L.avg) + ': <strong>' + esc(formatPercent(sum.cpu_avg || 0)) + '</strong></span><span>' + esc(L.peak) + ': <strong>' + esc(formatPercent(sum.cpu_peak || 0)) + '</strong></span></div>'
            + '    </div>'
            + '    <div class="wls-chart-canvas-wrap"><canvas data-wls-chart="cpu"></canvas></div>'
            + '  </div>'
            + '  <div class="wls-chart-card">'
            + '    <div class="wls-chart-card-head">'
            + '      <div class="wls-chart-title"><span class="wls-chart-dot" style="background:' + memBaseColor + ';"></span> ' + esc(L.memory) + '</div>'
            + '      <div class="wls-chart-legend"><span>' + esc(L.peak) + ': <strong>' + esc(formatBytes(sum.mem_peak_bytes || 0, 1)) + '</strong></span><span>' + esc(L.total) + ': <strong>' + esc(formatBytes(cur.maxmem_bytes || 0, 1)) + '</strong></span></div>'
            + '    </div>'
            + '    <div class="wls-chart-canvas-wrap"><canvas data-wls-chart="mem"></canvas></div>'
            + '  </div>'
            + '  <div class="wls-chart-card">'
            + '    <div class="wls-chart-card-head">'
            + '      <div class="wls-chart-title"><span class="wls-chart-dot" style="background:' + netInColor + ';"></span> ' + esc(L.network) + '</div>'
            + '      <div class="wls-chart-legend"><span style="color:' + netInColor + ';">&bull; ' + esc(L.inbound) + ' (' + esc(formatBitsPerSec(sum.netin_peak || 0)) + ')</span><span style="color:' + netOutColor + ';">&bull; ' + esc(L.outbound) + ' (' + esc(formatBitsPerSec(sum.netout_peak || 0)) + ')</span></div>'
            + '    </div>'
            + '    <div class="wls-chart-canvas-wrap"><canvas data-wls-chart="net"></canvas></div>'
            + '  </div>'
            + '  <div class="wls-chart-card">'
            + '    <div class="wls-chart-card-head">'
            + '      <div class="wls-chart-title"><span class="wls-chart-dot" style="background:' + diskReadColor + ';"></span> ' + esc(L.diskio) + '</div>'
            + '      <div class="wls-chart-legend"><span style="color:' + diskReadColor + ';">&bull; ' + esc(L.read) + ' (' + esc(formatBytesPerSec(sum.diskread_peak || 0)) + ')</span><span style="color:' + diskWriteColor + ';">&bull; ' + esc(L.write) + ' (' + esc(formatBytesPerSec(sum.diskwrite_peak || 0)) + ')</span></div>'
            + '    </div>'
            + '    <div class="wls-chart-canvas-wrap"><canvas data-wls-chart="disk"></canvas></div>'
            + '  </div>'
            + '</div>';

        container.innerHTML = html;

        var cCpu = container.querySelector('canvas[data-wls-chart="cpu"]');
        var cMem = container.querySelector('canvas[data-wls-chart="mem"]');
        var cNet = container.querySelector('canvas[data-wls-chart="net"]');
        var cDisk = container.querySelector('canvas[data-wls-chart="disk"]');

        renderChart(cCpu, {
            theme: theme,
            locale: opts.locale,
            timeframe: tf,
            times: times,
            minMax: 20,
            capMax: 100,
            noDataText: L.noData,
            formatY: function (v) { return formatPercent(v); },
            series: [{ label: L.cpu, color: cpuBaseColor, values: cpuVals }]
        });

        renderChart(cMem, {
            theme: theme,
            locale: opts.locale,
            timeframe: tf,
            times: times,
            fixedMax: Number(cur.maxmem_bytes || 0) > 0 ? Number(cur.maxmem_bytes) : undefined,
            refLineValue: Number(cur.maxmem_bytes || 0) > 0 ? Number(cur.maxmem_bytes) : undefined,
            minMax: 1048576,
            noDataText: L.noData,
            formatY: function (v) { return formatBytes(v, 1); },
            series: [{ label: L.memory, color: memBaseColor, values: memVals }]
        });

        renderChart(cNet, {
            theme: theme,
            locale: opts.locale,
            timeframe: tf,
            times: times,
            minMax: 1250,
            noDataText: L.noData,
            formatY: function (v) { return formatBitsPerSec(v); },
            series: [
                { label: L.inbound, color: netInColor, values: netInVals },
                { label: L.outbound, color: netOutColor, values: netOutVals }
            ]
        });

        renderChart(cDisk, {
            theme: theme,
            locale: opts.locale,
            timeframe: tf,
            times: times,
            minMax: 1024,
            noDataText: L.noData,
            formatY: function (v) { return formatBytesPerSec(v); },
            series: [
                { label: L.read, color: diskReadColor, values: diskReadVals },
                { label: L.write, color: diskWriteColor, values: diskWriteVals }
            ]
        });
    }

    var resizeTimer = null;
    if (typeof window !== 'undefined') {
        window.addEventListener('resize', function () {
            if (resizeTimer) clearTimeout(resizeTimer);
            resizeTimer = setTimeout(function () {
                var nodes = document.querySelectorAll('canvas[data-wls-chart]');
                for (var i = 0; i < nodes.length; i++) {
                    if (typeof nodes[i]._wlsRedraw === 'function') {
                        nodes[i]._wlsRedraw();
                    }
                }
            }, 140);
        });
    }

    root.WlsMetricsCharts = {
        renderChart: renderChart,
        renderDashboard: renderDashboard,
        formatPercent: formatPercent,
        formatBytes: formatBytes,
        formatBytesPerSec: formatBytesPerSec,
        formatBitsPerSec: formatBitsPerSec,
        formatUptime: formatUptime
    };
})(window);
