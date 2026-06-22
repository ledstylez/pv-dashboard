<?php
/**
 * Plugin Name: PV Dashboard
 * Plugin URI:  https://github.com/ledstylez/pv-dashboard
 * Description: Displays energy and power data from a PV system as an animated energy flow dashboard or individual tiles.
 * Version:     1.0.0
 * Author:      Timo Klein
 * License:     BSD-3-Clause
 * Text Domain: pv-dashboard
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'PV_DASHBOARD_VERSION', '1.0.0' );
define( 'PV_DASHBOARD_PATH',    plugin_dir_path( __FILE__ ) );
define( 'PV_DASHBOARD_URL',     plugin_dir_url(  __FILE__ ) );

require_once PV_DASHBOARD_PATH . 'includes/class-db.php';
require_once PV_DASHBOARD_PATH . 'includes/class-api.php';
require_once PV_DASHBOARD_PATH . 'includes/class-shortcode.php';
require_once PV_DASHBOARD_PATH . 'admin/class-admin.php';

register_activation_hook(   __FILE__, [ 'PV_DB', 'install'   ] );
register_deactivation_hook( __FILE__, [ 'PV_DB', 'uninstall' ] );

add_action( 'init', function () {
    PV_Shortcode::register();
} );

add_action( 'rest_api_init', function () {
    PV_API::register_routes();
} );

add_action( 'admin_menu', function () {
    PV_Admin::register();
} );
