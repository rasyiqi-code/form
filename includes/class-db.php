<?php
/**
 * Kelas Helper Basis Data (CRUD Operations)
 */

if (!defined('ABSPATH')) {
    exit;
}

class Smart_Forms_DB {

    /**
     * Nama tabel formulir
     */
    public static function get_table_forms() {
        global $wpdb;
        return $wpdb->prefix . 'smart_forms';
    }

    /**
     * Nama tabel jawaban (submissions)
     */
    public static function get_table_submissions() {
        global $wpdb;
        return $wpdb->prefix . 'smart_form_submissions';
    }

    /**
     * Ambil daftar semua formulir
     */
    public static function get_forms($status = 'publish') {
        global $wpdb;
        $table = self::get_table_forms();

        if ($status === 'all') {
            return $wpdb->get_results("SELECT * FROM {$table} ORDER BY id DESC");
        }

        return $wpdb->get_results(
            $wpdb->prepare("SELECT * FROM {$table} WHERE status = %s ORDER BY id DESC", $status)
        );
    }

    /**
     * Ambil detail formulir berdasarkan ID
     */
    public static function get_form($id) {
        global $wpdb;
        $table = self::get_table_forms();

        $form = $wpdb->get_row(
            $wpdb->prepare("SELECT * FROM {$table} WHERE id = %d", intval($id))
        );

        if ($form) {
            $form->fields_schema = json_decode($form->fields_schema, true) ?: array();
            $form->settings = json_decode($form->settings, true) ?: array();
        }

        return $form;
    }

    /**
     * Simpan atau perbarui formulir
     */
    public static function save_form($data, $id = 0) {
        global $wpdb;
        $table = self::get_table_forms();

        $title         = sanitize_text_field($data['title']);
        $description   = isset($data['description']) ? wp_kses_post($data['description']) : '';
        $fields_schema = is_array($data['fields_schema']) ? wp_json_encode($data['fields_schema']) : $data['fields_schema'];
        $settings      = is_array($data['settings']) ? wp_json_encode($data['settings']) : $data['settings'];
        $status        = isset($data['status']) ? sanitize_text_field($data['status']) : 'publish';

        $db_data = array(
            'title'         => $title,
            'description'   => $description,
            'fields_schema' => $fields_schema,
            'settings'      => $settings,
            'status'        => $status,
        );

        $formats = array('%s', '%s', '%s', '%s', '%s');

        if ($id > 0) {
            $updated = $wpdb->update($table, $db_data, array('id' => intval($id)), $formats, array('%d'));
            return $updated !== false ? $id : false;
        } else {
            $inserted = $wpdb->insert($table, $db_data, $formats);
            return $inserted ? $wpdb->insert_id : false;
        }
    }

    /**
     * Hapus formulir beserta seluruh entri jawabannya
     */
    public static function delete_form($id) {
        global $wpdb;
        $table_forms       = self::get_table_forms();
        $table_submissions = self::get_table_submissions();
        $id = intval($id);

        $wpdb->delete($table_submissions, array('form_id' => $id), array('%d'));
        return $wpdb->delete($table_forms, array('id' => $id), array('%d'));
    }

    /**
     * Simpan entri jawaban (submission) baru
     */
    public static function save_submission($form_id, $submission_data, $user_ip = '') {
        global $wpdb;
        $table = self::get_table_submissions();

        $json_data = is_array($submission_data) ? wp_json_encode($submission_data) : $submission_data;

        $inserted = $wpdb->insert(
            $table,
            array(
                'form_id'              => intval($form_id),
                'submission_data'      => $json_data,
                'user_ip'              => sanitize_text_field($user_ip),
                'google_sheets_status' => 'pending'
            ),
            array('%d', '%s', '%s', '%s')
        );

        return $inserted ? $wpdb->insert_id : false;
    }

    /**
     * Ambil daftar entri jawaban dengan filter & paginasi
     */
    public static function get_submissions($args = array()) {
        global $wpdb;
        $table = self::get_table_submissions();

        $form_id = isset($args['form_id']) ? intval($args['form_id']) : 0;
        $search  = isset($args['search']) ? trim(sanitize_text_field($args['search'])) : '';
        $limit   = isset($args['limit']) ? intval($args['limit']) : 20;
        $offset  = isset($args['offset']) ? intval($args['offset']) : 0;

        $where = array('1=1');
        $params = array();

        if ($form_id > 0) {
            $where[] = 'form_id = %d';
            $params[] = $form_id;
        }

        if (!empty($search)) {
            $where[] = 'submission_data LIKE %s';
            $params[] = '%' . $wpdb->esc_like($search) . '%';
        }

        $where_sql = implode(' AND ', $where);
        $sql = "SELECT * FROM {$table} WHERE {$where_sql} ORDER BY id DESC LIMIT %d OFFSET %d";
        $params[] = $limit;
        $params[] = $offset;

        $results = $wpdb->get_results($wpdb->prepare($sql, $params));

        if ($results) {
            foreach ($results as $r) {
                $r->submission_data = json_decode($r->submission_data, true) ?: array();
            }
        }

        return $results ?: array();
    }

    /**
     * Hitung total entri jawaban
     */
    public static function count_submissions($form_id = 0, $search = '') {
        global $wpdb;
        $table = self::get_table_submissions();

        $where = array('1=1');
        $params = array();

        if ($form_id > 0) {
            $where[] = 'form_id = %d';
            $params[] = intval($form_id);
        }

        if (!empty($search)) {
            $where[] = 'submission_data LIKE %s';
            $params[] = '%' . $wpdb->esc_like($search) . '%';
        }

        $where_sql = implode(' AND ', $where);
        $sql = "SELECT COUNT(*) FROM {$table} WHERE {$where_sql}";

        if (!empty($params)) {
            return intval($wpdb->get_var($wpdb->prepare($sql, $params)));
        }

        return intval($wpdb->get_var($sql));
    }

    /**
     * Ambil detail entri jawaban tunggal berdasarkan ID
     */
    public static function get_submission($id) {
        global $wpdb;
        $table = self::get_table_submissions();

        $submission = $wpdb->get_row(
            $wpdb->prepare("SELECT * FROM {$table} WHERE id = %d", intval($id))
        );

        if ($submission) {
            $submission->submission_data = json_decode($submission->submission_data, true) ?: array();
        }

        return $submission;
    }

    /**
     * Hapus entri jawaban
     */
    public static function delete_submission($id) {
        global $wpdb;
        $table = self::get_table_submissions();
        return $wpdb->delete($table, array('id' => intval($id)), array('%d'));
    }

    /**
     * Perbarui status pengiriman Google Sheets
     */
    public static function update_submission_sheets_status($id, $status, $error_msg = '') {
        global $wpdb;
        $table = self::get_table_submissions();

        return $wpdb->update(
            $table,
            array(
                'google_sheets_status' => sanitize_text_field($status),
                'google_sheets_error'  => sanitize_text_field($error_msg)
            ),
            array('id' => intval($id)),
            array('%s', '%s'),
            array('%d')
        );
    }
}