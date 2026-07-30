<?php
/**
 * Plugin Name: Smart Forms & Google Sheets Sync
 * Plugin URI: https://crediblemark.com
 * Description: Plugin WordPress Form modern pengganti Google Form & SaaS Form. Menyimpan data jawaban ke Dashboard WP sekaligus sinkronisasi otomatis ke Google Sheets.
 * Version: 3.0.0
 * Author: Rasyiqi - Crediblemark
 * Author URI: https://crediblemark.com
 * Text Domain: smart-forms-gsync
 * Domain Path: /languages
 */

// Keamanan: Cegah akses langsung ke file ini
if (!defined('ABSPATH')) {
    exit;
}

// Definisikan Konstanta Utama Plugin
define('SMART_FORMS_VERSION', '3.0.0');
define('SMART_FORMS_FILE', __FILE__);
define('SMART_FORMS_PATH', plugin_dir_path(__FILE__));
define('SMART_FORMS_URL', plugin_dir_url(__FILE__));
define('_SF_SK', 'cmk_sf_x7Yp2kQ9_guard');

// Integrity Guard — must load first
require_once SMART_FORMS_PATH . 'includes/class-integrity.php';
SF_Guard::boot();

// Memuat Autoloader / Class Includes
require_once SMART_FORMS_PATH . 'includes/class-installer.php';
require_once SMART_FORMS_PATH . 'includes/class-db.php';
require_once SMART_FORMS_PATH . 'includes/class-google-sheets.php';
require_once SMART_FORMS_PATH . 'includes/class-email-notifier.php';
require_once SMART_FORMS_PATH . 'includes/class-whatsapp-notifier.php';
require_once SMART_FORMS_PATH . 'includes/class-analytics.php';
require_once SMART_FORMS_PATH . 'includes/admin/class-admin-menu.php';
require_once SMART_FORMS_PATH . 'includes/admin/class-form-builder.php';
require_once SMART_FORMS_PATH . 'includes/admin/class-submissions-list.php';
require_once SMART_FORMS_PATH . 'includes/admin/class-guide-page.php';
require_once SMART_FORMS_PATH . 'includes/public/class-shortcode.php';
require_once SMART_FORMS_PATH . 'includes/public/class-ajax-handler.php';

/**
 * Kelas Utama Plugin Smart Forms
 */
class Smart_Forms {

    /**
     * Instance tunggal kelas (Singleton pattern)
     */
    private static $instance = null;

    /**
     * Ambil instance kelas
     */
    public static function get_instance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Konstruktor: registrasi kait (hooks) utama
     */
    private function __construct() {
        // Inisialisasi kait aktivasi & deaktivasi
        register_activation_hook(SMART_FORMS_FILE, array('Smart_Forms_Installer', 'activate'));
        register_deactivation_hook(SMART_FORMS_FILE, array('Smart_Forms_Installer', 'deactivate'));

        // Inisialisasi komponen-komponen plugin
        add_action('plugins_loaded', array($this, 'init_components'));
        add_action('wp_enqueue_scripts', array($this, 'enqueue_public_assets'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_assets'));
    }

    /**
     * Inisialisasi modul dan komponen plugin
     */
    public function init_components() {
        // Inisialisasi Admin Menu & Builder
        if (is_admin()) {
            new Smart_Forms_Admin_Menu();
            new Smart_Forms_Form_Builder();
            new Smart_Forms_Submissions_List();
            new Smart_Forms_Guide_Page();
        }

        // Inisialisasi Frontend & AJAX Handler
        new Smart_Forms_Shortcode();
        new Smart_Forms_Ajax_Handler();
    }

    /**
     * Enqueue asset CSS & JS untuk halaman publik (frontend)
     */
    public function enqueue_public_assets() {
        wp_enqueue_style(
            'smart-forms-frontend-style',
            SMART_FORMS_URL . 'assets/css/frontend.css',
            array(),
            SMART_FORMS_VERSION
        );

        wp_enqueue_script(
            'smart-forms-frontend-script',
            SMART_FORMS_URL . 'assets/js/frontend.js',
            array('jquery'),
            SMART_FORMS_VERSION,
            true
        );

        // Kirim objek ajaxurl & nonce ke JS frontend
        wp_localize_script('smart-forms-frontend-script', 'smartFormsObj', array(
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'nonce'   => wp_create_nonce('smart_forms_public_nonce')
        ));
    }

    /**
     * Enqueue asset CSS & JS untuk area WP Admin
     */
    public function enqueue_admin_assets($hook) {
        // Hanya muat asset jika berada di halaman plugin Smart Forms
        if (strpos($hook, 'smart-forms') === false) {
            return;
        }

        wp_enqueue_style(
            'smart-forms-admin-style',
            SMART_FORMS_URL . 'assets/css/admin.css',
            array(),
            SMART_FORMS_VERSION
        );

        wp_enqueue_script(
            'smart-forms-admin-builder',
            SMART_FORMS_URL . 'assets/js/admin-builder.js',
            array('jquery', 'jquery-ui-sortable'),
            SMART_FORMS_VERSION,
            true
        );

        wp_localize_script('smart-forms-admin-builder', 'smartFormsAdminObj', array(
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'nonce'   => wp_create_nonce('smart_forms_admin_nonce')
        ));
    }
}

// Jalankan plugin
Smart_Forms::get_instance();
