<?php
/**
 * Kelas Integrasi Pengirim Webhook Google Sheets
 */

if (!defined('ABSPATH')) {
    exit;
}

class Smart_Forms_Google_Sheets {

    /**
     * Kirim data submission ke Google Sheets Webhook URL
     */
    public static function send($submission_id) {
        $submission = Smart_Forms_DB::get_submission($submission_id);

        if (!$submission) {
            return array('success' => false, 'message' => 'Submission tidak ditemukan.');
        }

        $form = Smart_Forms_DB::get_form($submission->form_id);
        if (!$form) {
            Smart_Forms_DB::update_submission_sheets_status($submission_id, 'failed', 'Formulir tidak ditemukan.');
            return array('success' => false, 'message' => 'Formulir tidak ditemukan.');
        }

        $webhook_url = isset($form->settings['webhook_url']) ? trim($form->settings['webhook_url']) : '';
        if (empty($webhook_url)) {
            Smart_Forms_DB::update_submission_sheets_status($submission_id, 'failed', 'Webhook URL Google Sheets belum diatur pada formulir ini.');
            return array('success' => false, 'message' => 'Webhook URL Google Sheets belum diatur.');
        }

        // Susun payload rapi yang dikirim ke Apps Script
        $payload = array(
            'submission_id' => $submission->id,
            'form_id'       => $form->id,
            'form_title'    => $form->title,
            'submitted_at'  => $submission->created_at,
            'user_ip'       => $submission->user_ip,
            'data'          => $submission->submission_data
        );

        // Kirim request HTTP POST
        $res = self::post_payload($webhook_url, $payload);

        if ($res['success']) {
            Smart_Forms_DB::update_submission_sheets_status($submission_id, 'synced', '');
            return array('success' => true, 'message' => 'Berhasil dikirim ke Google Sheets.');
        } else {
            Smart_Forms_DB::update_submission_sheets_status($submission_id, 'failed', $res['message']);
            return array('success' => false, 'message' => $res['message']);
        }
    }

    /**
     * Helper Pengiriman HTTP POST Khusus Webhook Google Apps Script
     */
    public static function post_payload($webhook_url, $payload) {
        $json_body = wp_json_encode($payload);

        // Jika cURL tersedia, gunakan cURL dengan CURLOPT_FOLLOWLOCATION & CURLOPT_POST
        if (function_exists('curl_init')) {
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $webhook_url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $json_body);
            curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: application/json; charset=utf-8'));
            curl_setopt($ch, CURLOPT_TIMEOUT, 15);

            $response_body = curl_exec($ch);
            $code          = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $curl_err      = curl_error($ch);
            curl_close($ch);

            if (!empty($curl_err)) {
                return array('success' => false, 'message' => 'cURL Error: ' . $curl_err);
            }

            if ($code >= 200 && $code < 400) {
                return array('success' => true, 'message' => 'Berhasil dikirim ke Webhook.', 'code' => $code, 'body' => $response_body);
            } else {
                return array('success' => false, 'message' => 'HTTP Status ' . $code . ': ' . substr(strip_tags($response_body), 0, 200), 'code' => $code);
            }
        }

        // Fallback ke wp_remote_post
        $response = wp_remote_post($webhook_url, array(
            'method'      => 'POST',
            'timeout'     => 15,
            'redirection' => 5,
            'httpversion' => '1.1',
            'blocking'    => true,
            'headers'     => array('Content-Type' => 'application/json; charset=utf-8'),
            'body'        => $json_body
        ));

        if (is_wp_error($response)) {
            return array('success' => false, 'message' => $response->get_error_message());
        }

        $code = wp_remote_retrieve_response_code($response);
        $body = wp_remote_retrieve_body($response);

        if ($code >= 200 && $code < 400) {
            return array('success' => true, 'message' => 'Berhasil dikirim ke Webhook.', 'code' => $code, 'body' => $body);
        } else {
            return array('success' => false, 'message' => 'HTTP Status ' . $code . ': ' . substr(strip_tags($body), 0, 200), 'code' => $code);
        }
    }
}
