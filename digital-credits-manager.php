<?php
/**
 * Plugin Name: Digital Credits Manager
 * Description: Closed-loop customer credits, service catalogue, cart, checkout and order tracking.
 * Version: 0.3.1
 * Requires at least: 6.2
 * Requires PHP: 7.4
 * Author: Digital Credits Manager
 * Text Domain: digital-credits-manager
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

define( 'DCM_VERSION', '0.3.1' );
define( 'DCM_FILE', __FILE__ );
define( 'DCM_PATH', plugin_dir_path( __FILE__ ) );
define( 'DCM_URL', plugin_dir_url( __FILE__ ) );

require_once DCM_PATH . 'includes/class-dcm-database.php';
require_once DCM_PATH . 'includes/class-dcm-security.php';
require_once DCM_PATH . 'includes/class-dcm-credits.php';
require_once DCM_PATH . 'includes/class-dcm-services.php';
require_once DCM_PATH . 'includes/class-dcm-packages.php';
require_once DCM_PATH . 'includes/class-dcm-cart.php';
require_once DCM_PATH . 'includes/class-dcm-orders.php';
require_once DCM_PATH . 'includes/class-dcm-tracking.php';
require_once DCM_PATH . 'includes/class-dcm-shortcodes.php';
require_once DCM_PATH . 'admin/class-dcm-admin.php';

register_activation_hook( __FILE__, array( 'DCM_Database', 'install' ) );

final class Digital_Credits_Manager {
    public static function init() {
        DCM_Services::init();
        DCM_Cart::init();
        DCM_Orders::init();
        DCM_Shortcodes::init();
        if ( is_admin() ) {
            DCM_Admin::init();
        }
        add_action( 'wp_enqueue_scripts', array( __CLASS__, 'assets' ) );
    }

    public static function assets() {
        wp_enqueue_style( 'dcm-frontend', DCM_URL . 'public/css/frontend.css', array(), DCM_VERSION );
        wp_enqueue_script( 'dcm-frontend', DCM_URL . 'public/js/frontend.js', array(), DCM_VERSION, true );
    }
}
add_action( 'plugins_loaded', array( 'Digital_Credits_Manager', 'init' ) );
