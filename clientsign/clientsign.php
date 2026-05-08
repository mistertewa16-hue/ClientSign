<?php
/**
 * Plugin Name: ClientSign
 * Plugin URI: https://example.com/clientsign
 * Description: Send pages and posts to clients for approval with secure magic links.
 * Version: 1.0.0
 * Author: ClientSign
 * Text Domain: clientsign
 * Domain Path: /languages
 * Requires at least: 6.0
 * Requires PHP: 7.4
 */

if (!defined('ABSPATH')) {
    exit;
}

define('CSIGN_VERSION', '1.0.0');
define('CSIGN_PLUGIN_FILE', __FILE__);
define('CSIGN_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('CSIGN_PLUGIN_URL', plugin_dir_url(__FILE__));

require_once CSIGN_PLUGIN_DIR . 'includes/class-clientsign-activator.php';
require_once CSIGN_PLUGIN_DIR . 'includes/class-clientsign-db.php';
require_once CSIGN_PLUGIN_DIR . 'includes/class-clientsign-token.php';
require_once CSIGN_PLUGIN_DIR . 'includes/class-clientsign-mailer.php';
require_once CSIGN_PLUGIN_DIR . 'includes/class-clientsign-settings.php';
require_once CSIGN_PLUGIN_DIR . 'includes/class-clientsign-ajax.php';
require_once CSIGN_PLUGIN_DIR . 'admin/class-clientsign-admin.php';
require_once CSIGN_PLUGIN_DIR . 'public/class-clientsign-public.php';

register_activation_hook(__FILE__, array('ClientSign_Activator', 'activate'));

function csign_load_textdomain()
{
    load_plugin_textdomain('clientsign', false, dirname(plugin_basename(__FILE__)) . '/languages');
}
add_action('plugins_loaded', 'csign_load_textdomain');

function csign_init_plugin()
{
    ClientSign_Settings::init();

    if (is_admin()) {
        new ClientSign_Admin();
    }

    new ClientSign_Ajax();
    new ClientSign_Public();
}
add_action('plugins_loaded', 'csign_init_plugin', 20);
