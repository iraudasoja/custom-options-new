<?php
/**
 * Plugin Name: Custom Options New
 * Description: Simple key-value options manager. Drop-in replacement for Custom Options Plus.
 * Version: 1.0.2
 * Author: Ilkka Raudasoja
 * Author URI: mailto:ilkka@tuntura.fi
 * License: GPL-2.0-or-later
 * Text Domain: custom-options-new
 * Domain Path: /languages
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Load plugin text domain.
 */
function con_load_textdomain() {
    load_plugin_textdomain( 'custom-options-new', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );
}
add_action( 'init', 'con_load_textdomain' );

/**
 * Create the database table on activation.
 */
function con_activate() {
    global $wpdb;
    $table_name      = $wpdb->prefix . 'custom_options_plus';
    $charset_collate = $wpdb->get_charset_collate();

    $sql = "CREATE TABLE $table_name (
        id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
        label varchar(255) NOT NULL DEFAULT '',
        name varchar(255) NOT NULL DEFAULT '',
        value text NOT NULL,
        PRIMARY KEY  (id),
        UNIQUE KEY name (name)
    ) $charset_collate;";

    require_once ABSPATH . 'wp-admin/includes/upgrade.php';
    dbDelta( $sql );
}
register_activation_hook( __FILE__, 'con_activate' );

/**
 * Retrieve a custom option value by name.
 *
 * @param string $name The option name.
 * @return string|null The option value or null if not found.
 */
function get_custom( $name ) {
    global $wpdb;
    $table_name = $wpdb->prefix . 'custom_options_plus';

    $value = $wpdb->get_var(
        $wpdb->prepare(
            "SELECT value FROM $table_name WHERE name = %s LIMIT 1",
            $name
        )
    );

    return $value;
}

/**
 * Register admin menu page under Settings.
 */
function con_admin_menu() {
    add_options_page(
        __( 'Custom Options', 'custom-options-new' ),
        __( 'Custom Options', 'custom-options-new' ),
        'manage_options',
        'custom-options-new',
        'con_admin_page'
    );
}
add_action( 'admin_menu', 'con_admin_menu' );

/**
 * Render the admin page.
 */
function con_admin_page() {
    require_once plugin_dir_path( __FILE__ ) . 'admin-page.php';
}
