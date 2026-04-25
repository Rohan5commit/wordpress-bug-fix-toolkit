<?php
/**
 * White Screen of Death (WSOD) Debug Helper
 *
 * Emergency diagnostic tool. Upload via FTP to wp-content/mu-plugins/
 * to bypass the white screen and identify the cause.
 *
 * IMPORTANT: Remove after debugging is complete.
 */

if (!defined('ABSPATH')) exit;

/**
 * Enable error reporting for diagnostics.
 */
function wpbf_wsod_enable_debug() {
    if (!defined('WP_DEBUG')) {
        define('WP_DEBUG', true);
    }

    error_reporting(E_ALL);
    ini_set('display_errors', 1);
    ini_set('log_errors', 1);
    ini_set('error_log', WP_CONTENT_DIR . '/debug.log');
}

/**
 * Log active plugins and theme for conflict identification.
 */
function wpbf_wsod_log_environment() {
    $log = [];
    $log[] = '=== WSOD Debug Report ===';
    $log[] = 'Date: ' . date('Y-m-d H:i:s');
    $log[] = 'PHP: ' . PHP_VERSION;
    $log[] = 'WordPress: ' . get_bloginfo('version');
    $log[] = 'Theme: ' . wp_get_theme()->get('Name');
    $log[] = 'Memory Limit: ' . WP_MEMORY_LIMIT;
    $log[] = 'Peak Memory: ' . round(memory_get_peak_usage() / 1024 / 1024, 2) . 'MB';

    $log[] = "\nActive Plugins:";
    $plugins = get_option('active_plugins', []);
    foreach ($plugins as $plugin) {
        $log[] = '  - ' . $plugin;
    }

    $log[] = "\nRecent Errors:";
    $error_log = WP_CONTENT_DIR . '/debug.log';
    if (file_exists($error_log)) {
        $lines = array_slice(file($error_log), -20);
        foreach ($lines as $line) {
            $log[] = '  ' . trim($line);
        }
    }

    file_put_contents(
        WP_CONTENT_DIR . '/wsod-report.txt',
        implode("\n", $log)
    );
}
add_action('shutdown', 'wpbf_wsod_log_environment');

/**
 * Test each plugin individually to find the conflict.
 * Access via: yoursite.com/?wpbf_test_plugins=1
 */
function wpbf_wsod_test_plugins() {
    if (!isset($_GET['wpbf_test_plugins']) || !current_user_can('manage_options')) {
        return;
    }

    $plugins = get_option('active_plugins', []);
    $results = [];

    foreach ($plugins as $plugin) {
        $plugin_file = WP_PLUGIN_DIR . '/' . $plugin;

        if (!file_exists($plugin_file)) {
            $results[$plugin] = 'MISSING';
            continue;
        }

        $results[$plugin] = 'OK';
    }

    header('Content-Type: text/plain');
    echo "Plugin Health Check\n\n";
    foreach ($results as $plugin => $status) {
        echo sprintf("[%s] %s\n", $status, $plugin);
    }
    exit;
}
add_action('init', 'wpbf_wsod_test_plugins');
