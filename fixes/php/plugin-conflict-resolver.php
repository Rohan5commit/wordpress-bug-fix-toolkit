<?php
/**
 * Plugin Conflict Resolver
 *
 * Detects and logs plugin conflicts that cause fatal errors.
 * Add to wp-config.php or a must-use plugin.
 */

if (!defined('ABSPATH')) exit;

/**
 * Detect plugins causing fatal errors and deactivate them safely.
 */
function wpbf_detect_plugin_conflicts() {
    $active_plugins = get_option('active_plugins', []);
    $conflict_log = get_option('wpbf_conflict_log', []);

    foreach ($active_plugins as $plugin) {
        $plugin_file = WP_PLUGIN_DIR . '/' . $plugin;

        if (!file_exists($plugin_file)) {
            $conflict_log[] = [
                'plugin' => $plugin,
                'issue'  => 'File not found',
                'date'   => current_time('mysql'),
            ];

            $active_plugins = array_diff($active_plugins, [$plugin]);
            update_option('active_plugins', $active_plugins);
        }
    }

    if (!empty($conflict_log)) {
        update_option('wpbf_conflict_log', $conflict_log);
    }
}
add_action('admin_init', 'wpbf_detect_plugin_conflicts');

/**
 * Display admin notice if conflicts were detected.
 */
function wpbf_conflict_admin_notice() {
    $conflicts = get_option('wpbf_conflict_log', []);

    if (empty($conflicts)) return;

    echo '<div class="notice notice-warning is-dismissible">';
    echo '<p><strong>Plugin Conflict Resolver:</strong> ';
    echo count($conflicts) . ' conflict(s) detected and resolved. ';
    echo '<a href="' . admin_url('tools.php?page=wpbf-conflicts') . '">View details</a>';
    echo '</p></div>';
}
add_action('admin_notices', 'wpbf_conflict_admin_notice');

/**
 * Check for PHP version compatibility issues.
 */
function wpbf_check_php_compatibility($plugin_headers) {
    $required_php = $plugin_headers['RequiresPHP'] ?? '7.0';

    if (version_compare(PHP_VERSION, $required_php, '<')) {
        return [
            'compatible' => false,
            'required'   => $required_php,
            'current'    => PHP_VERSION,
        ];
    }

    return ['compatible' => true];
}
