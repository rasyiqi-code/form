<?php
/**
 * Pengelola Pengiriman Formulir AJAX Frontend
 */

if (!defined('ABSPATH')) {
    exit;
}

class Smart_Forms_Ajax_Handler {

    public function __construct() {
        add_action('wp_ajax_smart_forms_submit', array($this, 'handle_submission'));
        add_action('wp_ajax_nopriv_smart_forms_submit', array($this, 'handle_submission'));
    }

    /**
     * Handler submit form via AJAX
     */
    public function handle_submission() {
        // 1. Verifikasi Nonce Keamanan
        check_ajax_referer('smart_forms_public_nonce', 'security');

        // 2. Proteksi Anti-Spam (Honeypot)
        if (!empty($_POST['sf_hp_field'])) {
            // Bot terdeteksi -> kirim respon seolah berhasil tanpa menyimpan data
            wp_send_json_success(array('message' => 'Terima kasih atas tanggapan Anda.'));
        }

        // 3. Ambil & Validasi Form ID
        $form_id = isset($_POST['form_id']) ? intval($_POST['form_id']) : 0;
        if ($form_id <= 0) {
            wp_send_json_error(array('message' => 'ID Formulir tidak valid.'));
        }

        $form = Smart_Forms_DB::get_form($form_id);
        if (!$form || $form->status !== 'publish') {
            wp_send_json_error(array('message' => 'Formulir tidak ditemukan atau sudah tidak aktif.'));
        }

        $fields_schema = $form->fields_schema;
        $settings      = $form->settings;
        $submitted_raw = isset($_POST['sf_field']) ? (array)$_POST['sf_field'] : array();

        // 4. Validasi & Sanitasi Data Jawaban
        $sanitized_answers = array();
        $errors = array();

        foreach ($fields_schema as $field) {
            $label    = $field['label'];
            $field_id = $field['id'];
            $required = !empty($field['required']);
            $type     = $field['type'];

            // Skip non-input layout elements (heading, page_break)
            if ($type === 'heading' || $type === 'page_break') {
                continue;
            }

            // Penanganan Khusus Berkas (File Upload)
            if ($type === 'file') {
                if (!empty($_FILES['sf_file']['name'][$field_id])) {
                    if (!function_exists('wp_handle_upload')) {
                        require_once(ABSPATH . 'wp-admin/includes/file.php');
                    }

                    $file_array = array(
                        'name'     => $_FILES['sf_file']['name'][$field_id],
                        'type'     => $_FILES['sf_file']['type'][$field_id],
                        'tmp_name' => $_FILES['sf_file']['tmp_name'][$field_id],
                        'error'    => $_FILES['sf_file']['error'][$field_id],
                        'size'     => $_FILES['sf_file']['size'][$field_id]
                    );

                    $upload_overrides = array('test_form' => false);
                    $movefile = wp_handle_upload($file_array, $upload_overrides);

                    if ($movefile && !isset($movefile['error'])) {
                        $sanitized_answers[$label] = esc_url_raw($movefile['url']);
                    } else {
                        $errors[] = sprintf('Gagal mengunggah berkas pada "%s": %s', esc_html($label), esc_html($movefile['error'] ?? 'Ukuran/tipe file tidak diizinkan.'));
                    }
                } elseif ($required) {
                    $errors[] = sprintf('Berkas pada "%s" wajib diunggah.', esc_html($label));
                }
                continue;
            }

            $raw_val = isset($submitted_raw[$label]) ? $submitted_raw[$label] : null;

            // Cek required
            if ($required) {
                if (is_null($raw_val) || $raw_val === '' || (is_array($raw_val) && empty($raw_val))) {
                    $errors[] = sprintf('Field "%s" wajib diisi.', esc_html($label));
                    continue;
                }
            }

            if (!is_null($raw_val)) {
                if ($type === 'email') {
                    $clean_email = sanitize_email($raw_val);
                    if (!empty($raw_val) && !is_email($clean_email)) {
                        $errors[] = sprintf('Format email pada "%s" tidak valid.', esc_html($label));
                    }
                    $sanitized_answers[$label] = $clean_email;
                } elseif ($type === 'signature') {
                    if (strpos($raw_val, 'data:image/') === 0) {
                        $sanitized_answers[$label] = $raw_val;
                    } else {
                        $sanitized_answers[$label] = sanitize_text_field($raw_val);
                    }
                } elseif ($type === 'textarea') {
                    $sanitized_answers[$label] = sanitize_textarea_field($raw_val);
                } elseif (is_array($raw_val)) {
                    // Untuk checkbox
                    $clean_array = array();
                    foreach ($raw_val as $v) {
                        $clean_array[] = sanitize_text_field($v);
                    }
                    $sanitized_answers[$label] = $clean_array;
                } else {
                    $sanitized_answers[$label] = sanitize_text_field($raw_val);
                }
            }
        }

        if (!empty($errors)) {
            wp_send_json_error(array('message' => implode('<br>', $errors)));
        }

        // 5. Tangkap IP Pengguna
        $user_ip = $this->get_client_ip();

        // 6. Simpan ke Database WP (Dashboard)
        $submission_id = Smart_Forms_DB::save_submission($form_id, $sanitized_answers, $user_ip);

        if (!$submission_id) {
            wp_send_json_error(array('message' => 'Gagal menyimpan jawaban ke basis data. Silakan coba lagi.'));
        }

        // 7. Kirim Notifikasi Email
        Smart_Forms_Email_Notifier::send_notifications($form, $submission_id, $sanitized_answers);

        // 7b. Kirim Notifikasi WhatsApp (Agnostik Gateway)
        Smart_Forms_WhatsApp_Notifier::send_notification($form, $sanitized_answers, $settings);

        // 8. Kirim data ke Google Sheets Webhook (jika webhook URL diatur)
        $sheets_result = null;
        if (!empty($settings['webhook_url'])) {
            $sheets_result = Smart_Forms_Google_Sheets::send($submission_id);
        }

        // 9. Kirim Respon Berhasil
        $success_msg = !empty($settings['success_message']) 
            ? $settings['success_message'] 
            : 'Terima kasih! Tanggapan Anda telah berhasil terkirim.';

        wp_send_json_success(array(
            'message'       => esc_html($success_msg),
            'submission_id' => $submission_id,
            'redirect'      => !empty($settings['redirect_url']) ? esc_url($settings['redirect_url']) : ''
        ));
    }

    /**
     * Dapatkan IP address pengunjung
     */
    private function get_client_ip() {
        $ip = '';
        if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
            $ip = $_SERVER['HTTP_CLIENT_IP'];
        } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            $ip = $_SERVER['HTTP_X_FORWARDED_FOR'];
        } elseif (!empty($_SERVER['REMOTE_ADDR'])) {
            $ip = $_SERVER['REMOTE_ADDR'];
        }
        return sanitize_text_field($ip);
    }
}
