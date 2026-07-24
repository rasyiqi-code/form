<?php
/**
 * Installer dan Migrasi Database Plugin
 */

if (!defined('ABSPATH')) {
    exit;
}

class Smart_Forms_Installer {

    /**
     * Prosedur aktivasi plugin: buat/perbarui tabel database
     */
    public static function activate() {
        global $wpdb;

        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');

        $charset_collate = $wpdb->get_charset_collate();

        // 1. Tabel Definisi Formulir
        $table_forms = $wpdb->prefix . 'smart_forms';
        $sql_forms = "CREATE TABLE IF NOT EXISTS {$table_forms} (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            title varchar(255) NOT NULL,
            description text NULL,
            fields_schema longtext NOT NULL,
            settings longtext NULL,
            status varchar(20) DEFAULT 'publish',
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id)
        ) {$charset_collate};";

        dbDelta($sql_forms);

        // 2. Tabel Entri Jawaban (Submissions)
        $table_submissions = $wpdb->prefix . 'smart_form_submissions';
        $sql_submissions = "CREATE TABLE IF NOT EXISTS {$table_submissions} (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            form_id bigint(20) NOT NULL,
            submission_data longtext NOT NULL,
            user_ip varchar(45) DEFAULT '',
            google_sheets_status varchar(20) DEFAULT 'pending',
            google_sheets_error text NULL,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY form_id (form_id)
        ) {$charset_collate};";

        dbDelta($sql_submissions);

        // Simpan versi opsi plugin
        add_option('smart_forms_db_version', SMART_FORMS_VERSION);
    }

    /**
     * Prosedur deaktivasi plugin
     */
    public static function deactivate() {
        // Opsional: bersihkan fungsi terjadwal jika ada
    }
}
