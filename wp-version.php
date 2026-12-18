<?php

// Include your Nagios server IP below
// It is safe to keep 127.0.0.1
$allowed_ips = array(
    '127.0.0.1',
);

// FQDN to do IP match against. Leave array empty if not needed.
$allowed_fqdn = array(
    'some.example.com',
);

// If your Wordpress installation is behind a Proxy like Nginx use 'HTTP_X_FORWARDED_FOR'
if (isset($_SERVER['HTTP_X_FORWARDED_FOR']) && !empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
    $remote_ip = $_SERVER['HTTP_X_FORWARDED_FOR'];
} else {
    $remote_ip = $_SERVER['REMOTE_ADDR'];
}
$checkStatus = FALSE;	// Will be set to TRUE if IP or FQDN matching succeeds

// Check if the requesting server is allowed
if ( in_array($remote_ip, $allowed_ips) ) {
    $checkStatus = TRUE;
}

# Perform search based on FQDN using DNS lookup. Currently limited to A records...
foreach ( $allowed_fqdn as $fqdn ) {

    $results = dns_get_record($fqdn, DNS_A);

    // Loop over arrays returned by dns lookup and search the ipv4
    foreach ( $results as $result) {

        if ( !empty($result['ip'] ))  {
            if ( $remote_ip == $result['ip'] ) {
                $checkStatus = TRUE;
            }
        }
    }
}

// Exit script if the client is not approved...
if ( ! $checkStatus ) {
   echo "CRITICAL #IP $remote_ip not allowed.";
   exit;
}

require_once('wp-load.php');

global $wp_version;
$core_updates = false;
$plugin_updates = false;

wp_version_check();
wp_update_plugins();
wp_update_themes();

if (function_exists('get_transient')) {
    $core = get_transient('update_core');
    $plugins = get_transient('update_plugins');
    $themes = get_transient('update_themes');

    if ($core == false) {
        $core = get_site_transient('update_core');
        $plugins = get_site_transient('update_plugins');
        $themes = get_site_transient('update_themes');
    }
} else {
    $core = get_site_transient('update_core');
    $plugins = get_site_transient('update_plugins');
    $themes = get_site_transient('update_themes');
}

$core_available = false;
$plugin_available = false;
$theme_available = false;

foreach ($core->updates as $core_update) {
    if ($core_update->current != $wp_version) {
        $core_available = true;
    }
}

$plugin_available = count($plugins->response);
$theme_available = count($themes->response);

// Get version of latest Wordpress
$latest_version = $core_update->current;

// Get version of current Wordpress
$current_version = $wp_version;

$text = array();

if ($core_available) {
    $text[] = 'Current version is (' . $current_version  . '). Update to Wordpress ' . $latest_version  . ' available.';
}
if ($plugin_available > 0) {
    $text[] = $plugin_available . ' Plugin(s) updates available.';
}

if ($theme_available > 0) {
    $text[] = $theme_available. ' Theme(s) updates available.';
}

$status = 'Current version is (' . $current_version  .  '). No core, plugin or theme updates available.';

if ($core_available) {
    $status = 'CRITICAL';
} elseif ($theme_available or $plugin_available) {
    $status = 'WARNING';
}

echo $status . '# ' . implode(';', $text);
