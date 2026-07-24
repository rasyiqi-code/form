<?php
/**
 * Class Helper Notifikasi WhatsApp Agnostik Gateway
 */

if (!defined('ABSPATH')) {
    exit;
}

class Smart_Forms_WhatsApp_Notifier {

    /**
     * Kirim Notifikasi WhatsApp Agnostik
     *
     * @param array $form_data Object/Array Form
     * @param array $submission_data Array Jawaban Responden
     * @param array $settings Array Settings Form
     * @return array Array Status Result
     */
    public static function send_notification($form_data, $submission_data, $settings) {
        $enabled = !empty($settings['enable_wa_notify']);
        if (!$enabled) {
            return array('success' => false, 'message' => 'Notifikasi WhatsApp tidak diaktifkan.');
        }

        $endpoint_url = !empty($settings['wa_endpoint_url']) ? trim($settings['wa_endpoint_url']) : '';
        if (empty($endpoint_url)) {
            return array('success' => false, 'message' => 'Endpoint URL WhatsApp Gateway belum diisi.');
        }

        $http_method   = !empty($settings['wa_http_method']) ? strtoupper(trim($settings['wa_http_method'])) : 'POST_JSON';
        $auth_header   = !empty($settings['wa_auth_header']) ? trim($settings['wa_auth_header']) : '';
        $phone_target  = !empty($settings['wa_phone_target']) ? trim($settings['wa_phone_target']) : '';
        $template      = !empty($settings['wa_message_template']) ? $settings['wa_message_template'] : self::get_default_template();

        // Subtitusi variabel dalam template pesan
        $message = self::parse_template($template, $form_data, $submission_data);
        $target  = self::parse_template($phone_target, $form_data, $submission_data);

        // Siapkan Headers HTTP
        $headers = array();
        if (!empty($auth_header)) {
            $parts = explode(':', $auth_header, 2);
            if (count($parts) === 2) {
                $headers[trim($parts[0])] = trim($parts[1]);
            } else {
                $headers['Authorization'] = $auth_header;
            }
        }

        // Siapkan Body Payload
        $body_data = array(
            'target'       => $target,
            'receiver'     => $target,
            'phone'        => $target,
            'to'           => $target,
            'message'      => $message,
            'text'         => $message,
            'content'      => $message,
            'form_title'   => is_object($form_data) ? $form_data->title : ($form_data['title'] ?? ''),
            'submitted_at' => current_time('mysql')
        );

        $request_args = array(
            'timeout'   => 15,
            'sslverify' => false
        );

        if ($http_method === 'POST_JSON') {
            $headers['Content-Type'] = 'application/json';
            $request_args['method']  = 'POST';
            $request_args['headers'] = $headers;
            $request_args['body']    = wp_json_encode($body_data);
        } elseif ($http_method === 'POST_FORM') {
            $headers['Content-Type'] = 'application/x-www-form-urlencoded';
            $request_args['method']  = 'POST';
            $request_args['headers'] = $headers;
            $request_args['body']    = http_build_query($body_data);
        } else {
            // GET Method
            $request_args['method']  = 'GET';
            $request_args['headers'] = $headers;
            $endpoint_url = add_query_arg($body_data, $endpoint_url);
        }

        $response = wp_remote_request($endpoint_url, $request_args);

        if (is_wp_error($response)) {
            return array('success' => false, 'message' => $response->get_error_message());
        }

        $code = wp_remote_retrieve_response_code($response);
        $body = wp_remote_retrieve_body($response);

        if ($code >= 200 && $code < 300) {
            return array('success' => true, 'message' => 'Berhasil dikirim ke WhatsApp Gateway.', 'response' => $body);
        }

        return array('success' => false, 'message' => 'HTTP Error ' . $code . ': ' . $body);
    }

    /**
     * Subtitusi Tag Variabel Pesan
     */
    public static function parse_template($template, $form_data, $submission_data) {
        $form_title = is_object($form_data) ? $form_data->title : ($form_data['title'] ?? 'Formulir');
        
        $template = str_replace('{form_title}', $form_title, $template);
        $template = str_replace('{submission_date}', current_time('d M Y H:i'), $template);

        $all_fields_str = "";
        if (is_array($submission_data)) {
            foreach ($submission_data as $key => $val) {
                if (is_array($val)) {
                    $val_str = implode(', ', $val);
                } else {
                    $val_str = (string)$val;
                }
                $template = str_replace('{' . $key . '}', $val_str, $template);
                $all_fields_str .= "• *" . esc_html($key) . "*: " . $val_str . "\n";
            }
        }

        $template = str_replace('{all_fields}', trim($all_fields_str), $template);

        return $template;
    }

    /**
     * Template Pesan Default WA
     */
    public static function get_default_template() {
        return "🔔 *TANGGAPAN FORMULIR BARU*\n\n" .
               "Formulir: *{form_title}*\n" .
               "Waktu: {submission_date}\n\n" .
               "📋 *Rincian Jawaban:*\n" .
               "{all_fields}\n\n" .
               "_Pesan ini dikirim otomatis oleh Smart Forms WP._";
    }
}
