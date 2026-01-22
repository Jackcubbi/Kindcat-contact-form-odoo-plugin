<?php

/**
 * Plugin Name: Odoo Contact Integration
 * Plugin URI: https://rostsin.com
 * Description: Provides Odoo 17 CRM API integration for WordPress. Allows themes to create leads and send notifications through Odoo.
 * Version: 1.0.0
 * Author: Rostsin
 * Author URI: https://rostsin.com
 * License: GPL v2 or later
 * Text Domain: odoo-contact
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

// Define plugin constants
define('ODOO_CONTACT_VERSION', '1.0.0');
define('ODOO_CONTACT_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('ODOO_CONTACT_PLUGIN_URL', plugin_dir_url(__FILE__));

/**
 * Main Plugin Class
 */
class Odoo_Contact_Integration
{

    private static $instance = null;

    public static function instance()
    {
        if (is_null(self::$instance)) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function __construct()
    {
        $this->load_dependencies();
        $this->init_hooks();
    }

    /**
     * Load required files
     */
    private function load_dependencies()
    {
        require_once ODOO_CONTACT_PLUGIN_DIR . 'includes/class-odoo-api.php';
        require_once ODOO_CONTACT_PLUGIN_DIR . 'admin/settings-page.php';
    }

    /**
     * Initialize hooks
     */
    private function init_hooks()
    {
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('admin_init', array($this, 'register_settings'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_styles'));
    }

    /**
     * Enqueue admin styles
     */
    public function enqueue_admin_styles($hook)
    {
        // Only load on our settings page
        if ($hook !== 'settings_page_odoo-contact-settings') {
            return;
        }

        wp_enqueue_style(
            'odoo-contact-admin',
            ODOO_CONTACT_PLUGIN_URL . 'assets/admin-settings.css',
            array(),
            ODOO_CONTACT_VERSION
        );
    }

    /**
     * Add admin menu
     */
    public function add_admin_menu()
    {
        add_options_page(
            __('Odoo Settings', 'odoo-contact'),
            __('Odoo Settings', 'odoo-contact'),
            'manage_options',
            'odoo-contact-settings',
            array($this, 'settings_page')
        );
    }

    /**
     * Register plugin settings
     */
    public function register_settings()
    {
        register_setting('odoo_contact_settings', 'odoo_url');
        register_setting('odoo_contact_settings', 'odoo_db');
        register_setting('odoo_contact_settings', 'odoo_username');
        register_setting('odoo_contact_settings', 'odoo_password');
        register_setting('odoo_contact_settings', 'odoo_api_key');
        register_setting('odoo_contact_settings', 'odoo_create_lead');
        register_setting('odoo_contact_settings', 'odoo_team_id');
        register_setting('odoo_contact_settings', 'odoo_enable_autoreply');
        register_setting('odoo_contact_settings', 'odoo_autoreply_subject');
        register_setting('odoo_contact_settings', 'odoo_autoreply_message');
    }

    /**
     * Display settings page
     */
    public function settings_page()
    {
        odoo_contact_render_settings_page();
    }
}

/**
 * Initialize the plugin
 */
function odoo_contact_integration()
{
    return Odoo_Contact_Integration::instance();
}

// Start the plugin
add_action('plugins_loaded', 'odoo_contact_integration');
