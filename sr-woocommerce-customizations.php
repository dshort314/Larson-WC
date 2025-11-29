<?php
/**
 * Plugin Name: SR WooCommerce Customizations
 * Plugin URI: https://shortresults.com
 * Description: Custom fields for WooCommerce product variants
 * Version: 1.0.0
 * Author: Short Results
 * Author URI: https://shortresults.com
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */

if (!defined('ABSPATH')) {
    exit;
}

define('SR_WC_CUSTOM_VERSION', '1.0.0');
define('SR_WC_CUSTOM_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('SR_WC_CUSTOM_PLUGIN_URL', plugin_dir_url(__FILE__));

class SR_WooCommerce_Customizations {
    
    private static $instance = null;
    
    public static function instance() {
        if (is_null(self::$instance)) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    public function __construct() {
        add_action('plugins_loaded', array($this, 'init'));
    }
    
    public function init() {
        if (!$this->is_woocommerce_active()) {
            add_action('admin_notices', array($this, 'woocommerce_missing_notice'));
            return;
        }
        
        $this->init_modules();
        add_action('admin_enqueue_scripts', array($this, 'admin_scripts'));
    }
    
    private function init_modules() {
        require_once SR_WC_CUSTOM_PLUGIN_DIR . 'includes/class-variant-custom-fields.php';
        SR_Variant_Custom_Fields::instance();
    }
    
    private function is_woocommerce_active() {
        return class_exists('WooCommerce');
    }
    
    public function woocommerce_missing_notice() {
        ?>
        <div class="notice notice-error">
            <p><strong>SR WooCommerce Customizations</strong> requires WooCommerce to be installed and activated.</p>
        </div>
        <?php
    }
    
    public function admin_scripts($hook) {
        if ('post.php' !== $hook && 'post-new.php' !== $hook) {
            return;
        }
        
        $screen = get_current_screen();
        if ($screen && $screen->post_type !== 'product') {
            return;
        }
        
        wp_enqueue_style(
            'sr-wc-custom-admin',
            SR_WC_CUSTOM_PLUGIN_URL . 'assets/admin.css',
            array(),
            SR_WC_CUSTOM_VERSION
        );
    }
}

function sr_woocommerce_customizations() {
    return SR_WooCommerce_Customizations::instance();
}

sr_woocommerce_customizations();
