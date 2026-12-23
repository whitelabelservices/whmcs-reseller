<?php

if (!defined('WHMCS')) {
    die('This file cannot be accessed directly');
}

use WHMCS\Database\Capsule;

function wlsportal_config()
{
    return array(
        'name' => 'WLS Panel',
        'description' => 'Launcher shortcut and role-based access controller for the WhiteLabelServices Reseller Admin Portal.',
        'version' => '1.3.1',
        'author' => 'WhiteLabelServices',
        'language' => 'english',
        'fields' => array(),
    );
}

function wlsportal_activate()
{
    return array('status' => 'success', 'description' => 'WLS Panel shortcut is ready to use.');
}

function wlsportal_deactivate()
{
    return array('status' => 'success', 'description' => 'WLS Panel shortcut deactivated.');
}

function wlsportal_output($vars)
{
    if (empty($_SESSION['adminid'])) {
        echo '<p>Unauthorized.</p>';
        return;
    }

    $systemUrl = '';
    try {
        $systemUrl = (string) Capsule::table('tblconfiguration')
            ->where('setting', 'SystemURL')
            ->value('value');
    } catch (Throwable $e) {
        $systemUrl = '';
    }
    $systemUrl = rtrim($systemUrl, '/');
    if ($systemUrl === '') {
        echo '<p>SystemURL could not be read. Check tblconfiguration.</p>';
        return;
    }

    $lang = isset($_GET['lang']) ? preg_replace('/[^a-z]/', '', strtolower((string) $_GET['lang'])) : '';
    if ($lang !== 'tr' && $lang !== 'en') {
        $lang = isset($_COOKIE['wls_lang']) ? preg_replace('/[^a-z]/', '', strtolower((string) $_COOKIE['wls_lang'])) : 'en';
    }
    if ($lang !== 'tr') {
        $lang = 'en';
    }

    $panelUrl = $systemUrl . '/modules/servers/WhiteLabelServices/admin/index.php?lang=' . rawurlencode($lang);

    echo '<div class="wlsportal-addon-wrap" style="max-width:100%;">';
    echo '<p style="margin:0 0 12px;color:#64748b;font-size:13px;">';
    echo '<a href="' . htmlspecialchars($panelUrl, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '" target="_blank" rel="noopener noreferrer" class="btn btn-primary btn-sm"><i class="fas fa-external-link-alt"></i> ';
    echo ($lang === 'tr' ? 'WLS Panelini Aç (yeni sekme)' : 'Open WLS Panel (new tab)');
    echo '</a></p>';
    echo '</div>';
}
