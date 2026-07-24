<?php
/**
 * Pengelola Notifikasi Email (Admin & Responden)
 */

if (!defined('ABSPATH')) {
    exit;
}

class Smart_Forms_Email_Notifier {

    /**
     * Kirim email pemberitahuan ke Admin & Responden
     */
    public static function send_notifications($form, $submission_id, $submission_data) {
        $settings = $form->settings;

        // 1. Kirim Email Notifikasi ke Admin
        if (!empty($settings['enable_admin_email'])) {
            $recipients = !empty($settings['admin_email_recipients']) 
                ? array_map('trim', explode(',', $settings['admin_email_recipients']))
                : array(get_option('admin_email'));

            $subject = sprintf('[Form Baru] Tanggapan Masuk: %s (#%d)', $form->title, $submission_id);

            $message  = "Halo Admin,\n\nTerdapat masukan jawaban baru pada formulir \"" . $form->title . "\":\n\n";
            $message .= "--------------------------------------------------\n";

            foreach ($submission_data as $label => $val) {
                if (is_array($val)) {
                    $val = implode(', ', $val);
                }
                $message .= sprintf("%s: %s\n", $label, $val);
            }

            $message .= "--------------------------------------------------\n";
            $message .= "Waktu: " . current_time('mysql') . "\n";
            $message .= "Lihat di Dashboard: " . admin_url('admin.php?page=smart-forms-submissions&form_id=' . $form->id) . "\n\n";
            $message .= "Pesan otomatis oleh Plugin Smart Forms WordPress.";

            $headers = array('Content-Type: text/plain; charset=UTF-8');

            foreach ($recipients as $recipient) {
                if (is_email($recipient)) {
                    wp_mail($recipient, $subject, $message, $headers);
                }
            }
        }

        // 2. Kirim Email Konfirmasi ke Responden (Autoreply)
        if (!empty($settings['enable_user_email'])) {
            $user_email = self::extract_user_email($form->fields_schema, $submission_data);

            if (!empty($user_email) && is_email($user_email)) {
                $user_subject = sprintf('Konfirmasi Penerimaan: %s', $form->title);
                $user_message = !empty($settings['user_email_message']) 
                    ? $settings['user_email_message'] 
                    : "Terima kasih! Tanggapan Anda untuk formulir \"" . $form->title . "\" telah kami terima dengan baik.";

                $user_message .= "\n\nRincian Jawaban Anda:\n--------------------------------------------------\n";
                foreach ($submission_data as $label => $val) {
                    if (is_array($val)) {
                        $val = implode(', ', $val);
                    }
                    $user_message .= sprintf("%s: %s\n", $label, $val);
                }
                $user_message .= "--------------------------------------------------\n";
                $user_message .= "Salam hangat,\n" . get_bloginfo('name');

                $user_headers = array('Content-Type: text/plain; charset=UTF-8');

                wp_mail($user_email, $user_subject, $user_message, $user_headers);
            }
        }
    }

    /**
     * Cari nilai email dari data submission berdasarkan label/type field email
     */
    private static function extract_user_email($fields_schema, $submission_data) {
        foreach ($fields_schema as $field) {
            if ($field['type'] === 'email') {
                $label = $field['label'];
                if (!empty($submission_data[$label]) && is_email($submission_data[$label])) {
                    return $submission_data[$label];
                }
            }
        }
        return '';
    }
}
