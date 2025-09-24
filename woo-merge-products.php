<?php
/*
Plugin Name: WooCommerce Merge Products
Plugin URI: https://stefanopresti.net/
Description: Create variable products from existing products (by SKU) and convert them into variants. Includes admin interface and WP-CLI.
Version: 1.0
Author: Muza | Stefano Presti
Author URI: https://stefanopresti.net/
License: GPL2
*/
define('WMP_VERSION', '5.3.2');
define('WMP_REQUIRED_WP_VERSION', '5.4');
define('WMP_REQUIRED_WC_VERSION', '5.0');
define('WMP_PLUGIN_PATH', plugin_dir_path(__FILE__));

// Exit if accessed directly
if (!defined('ABSPATH')) {
  exit;
}


require_once(ABSPATH . "wp-includes/pluggable.php");

register_activation_hook(__FILE__, array('\WMP\Woo_Merge_Products', 'plugin_activation'));
register_deactivation_hook(__FILE__, array('\WMP\Woo_Merge_Products', 'plugin_deactivation'));
register_uninstall_hook(__FILE__, array('\WMP\Woo_Merge_Products', 'plugin_uninstall'));

include_once plugin_dir_path(__FILE__) . 'class.woo-merge-products.php';
include_once plugin_dir_path(__FILE__) . 'class.woo-merge-products-options.php';

add_action('init', array('\WMP\Woo_Merge_Products', 'init'));
add_action('init', array('\WMP\Woo_Merge_Products_Options', 'init'));