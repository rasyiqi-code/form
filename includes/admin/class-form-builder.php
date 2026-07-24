<?php
/**
 * Pembangun Formulir (Form Builder) Admin & API Penyimpanan
 */

if (!defined('ABSPATH')) {
    exit;
}

class Smart_Forms_Form_Builder {

    public function __construct() {
        add_action('wp_ajax_smart_forms_save_form', array($this, 'ajax_save_form'));
        add_action('wp_ajax_smart_forms_test_webhook', array($this, 'ajax_test_webhook'));
        add_action('wp_ajax_smart_forms_test_wa', array($this, 'ajax_test_wa'));
    }

    /**
     * Render Halaman Utama Builder Form
     */
    public static function render_page() {
        $form_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
        $form = $form_id > 0 ? Smart_Forms_DB::get_form($form_id) : null;

        $title       = $form ? $form->title : '';
        $description = $form ? $form->description : '';
        $fields      = $form ? $form->fields_schema : array();
        $settings    = $form ? $form->settings : array(
            'submit_button_text' => 'Kirim Jawaban',
            'success_message'    => 'Terima kasih! Tanggapan Anda telah berhasil terkirim.',
            'webhook_url'        => '',
            'redirect_url'       => ''
        );

        ?>
        <div class="wrap smart-forms-admin-wrap">
            <h1><?php echo $form_id > 0 ? 'Edit Form: ' . esc_html($title) : 'Buat Form Baru'; ?></h1>

            <form id="smart-forms-builder-form" method="post">
                <input type="hidden" name="form_id" id="form_id" value="<?php echo $form_id; ?>">
                <?php wp_nonce_field('smart_forms_builder_save', 'builder_nonce'); ?>

                <div class="builder-layout">
                    <!-- Kolom Kiri: Pengaturan Form & Fields -->
                    <div class="builder-main">
                        <div class="card builder-card">
                            <h2>Informasi Dasar Formulir</h2>
                            <div class="form-group">
                                <label for="form_title">Judul Form <span class="required">*</span></label>
                                <input type="text" name="form_title" id="form_title" class="regular-text widefat" value="<?php echo esc_attr($title); ?>" required placeholder="Contoh: Formulir Pendaftaran Event 2026">
                            </div>

                            <div class="form-group">
                                <label for="form_description">Deskripsi / Petunjuk Pengisian</label>
                                <textarea name="form_description" id="form_description" class="widefat" rows="3" placeholder="Jelaskan tujuan formulir ini kepada responden..."><?php echo esc_textarea($description); ?></textarea>
                            </div>
                        </div>

                        <!-- Area Field Canvas -->
                        <div class="card builder-card">
                            <div class="builder-header-flex">
                                <h2>Struktur Field Formulir</h2>
                                <span class="description">Kelola dan susun pertanyaan formulir di bawah ini</span>
                            </div>

                            <div id="smart-forms-fields-container" class="fields-container">
                                <!-- Fields & Palette akan di-render secara dinamis oleh JavaScript -->
                            </div>
                        </div>
                    </div>

                    <!-- Kolom Kanan: Pengaturan Accordion Compact -->
                    <div class="builder-sidebar">
                        <!-- Sticky Action Bar -->
                        <div class="card sidebar-save-card">
                            <div class="publish-actions">
                                <button type="submit" class="button button-primary button-large widefat" id="btn-save-form" style="background:#4f46e5; border-color:#4338ca; color:#ffffff; font-weight:700; font-size:14px; height:42px; line-height:40px;">
                                    <?php echo $form_id > 0 ? '💾 Simpan Perubahan' : '🚀 Terbitkan Form'; ?>
                                </button>
                                <div style="display:flex; gap:6px; margin-top:8px;">
                                    <button type="button" class="button button-secondary widefat" id="btn-preview-form" style="font-size:12px;">👁️ Pratinjau Form</button>
                                </div>
                                <div style="display:flex; gap:6px; margin-top:6px;">
                                    <button type="button" class="button button-secondary widefat" id="btn-export-json" style="font-size:11px;">📤 Ekspor JSON</button>
                                    <button type="button" class="button button-secondary widefat" id="btn-import-json" style="font-size:11px;">📥 Impor JSON</button>
                                </div>
                                <span class="spinner" id="save-spinner"></span>
                                <div id="builder-notice" style="margin-top: 8px;"></div>
                            </div>
                        </div>

                        <!-- Accordion 1: Google Sheets Sync -->
                        <div class="sidebar-accordion-item open">
                            <div class="sidebar-accordion-header">
                                <span>📊 Google Sheets Sync</span>
                                <span class="sidebar-accordion-icon">▼</span>
                            </div>
                            <div class="sidebar-accordion-content">
                                <div class="form-group">
                                    <label for="webhook_url">Apps Script Webhook URL</label>
                                    <input type="url" name="settings[webhook_url]" id="webhook_url" class="widefat" value="<?php echo esc_attr($settings['webhook_url'] ?? ''); ?>" placeholder="https://script.google.com/macros/s/.../exec">
                                    <p class="description">Paste Webhook URL Apps Script di sini. <a href="<?php echo esc_url(admin_url('admin.php?page=smart-forms-guide')); ?>" target="_blank">Lihat Panduan</a>.</p>
                                </div>
                                <button type="button" class="button button-secondary widefat" id="btn-test-webhook" style="font-size:12px;">🧪 Uji Webhook</button>
                                <div id="webhook-test-result" style="margin-top: 6px; font-size: 11px;"></div>
                            </div>
                        </div>

                        <!-- Accordion Notifikasi WhatsApp Agnostik Gateway -->
                        <div class="sidebar-accordion-item">
                            <div class="sidebar-accordion-header">
                                <span>💬 Notifikasi WhatsApp (Agnostik Gateway)</span>
                                <span class="sidebar-accordion-icon">▼</span>
                            </div>
                            <div class="sidebar-accordion-content">
                                <div class="form-group">
                                    <label class="sf-switch">
                                        <input type="checkbox" name="settings[enable_wa_notify]" id="enable_wa_notify" value="1" <?php checked(!empty($settings['enable_wa_notify'])); ?>>
                                        <span class="sf-slider"></span>
                                        <span>Aktifkan Notifikasi WhatsApp</span>
                                    </label>
                                </div>
                                <div class="form-group">
                                    <label for="wa_endpoint_url">Endpoint URL WA Gateway</label>
                                    <input type="url" name="settings[wa_endpoint_url]" id="wa_endpoint_url" class="widefat" value="<?php echo esc_attr($settings['wa_endpoint_url'] ?? ''); ?>" placeholder="https://api.fonnte.com/send">
                                    <p class="description">URL API Vendor WA / microservice / n8n / Make.</p>
                                </div>
                                <div class="form-group">
                                    <label for="wa_http_method">Format / Method Request</label>
                                    <select name="settings[wa_http_method]" id="wa_http_method" class="widefat">
                                        <option value="POST_JSON" <?php selected(($settings['wa_http_method'] ?? 'POST_JSON'), 'POST_JSON'); ?>>POST (Application/JSON)</option>
                                        <option value="POST_FORM" <?php selected(($settings['wa_http_method'] ?? ''), 'POST_FORM'); ?>>POST (Form Data / URL Encoded)</option>
                                        <option value="GET" <?php selected(($settings['wa_http_method'] ?? ''), 'GET'); ?>>GET (URL Parameters)</option>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label for="wa_auth_header">Header Otentikasi Custom (Opsional)</label>
                                    <input type="text" name="settings[wa_auth_header]" id="wa_auth_header" class="widefat" value="<?php echo esc_attr($settings['wa_auth_header'] ?? ''); ?>" placeholder="Authorization: Bearer YOUR_API_TOKEN">
                                    <p class="description">Format: <code>Header-Name: Value</code></p>
                                </div>
                                <div class="form-group">
                                    <label for="wa_phone_target">Nomor Tujuan Notifikasi</label>
                                    <input type="text" name="settings[wa_phone_target]" id="wa_phone_target" class="widefat" value="<?php echo esc_attr($settings['wa_phone_target'] ?? ''); ?>" placeholder="08123456789">
                                </div>
                                <div class="form-group">
                                    <label for="wa_message_template">Template Pesan WhatsApp</label>
                                    <textarea name="settings[wa_message_template]" id="wa_message_template" class="widefat" rows="5" placeholder="🔔 Tanggapan Form Baru: {form_title}..."><?php echo esc_textarea($settings['wa_message_template'] ?? Smart_Forms_WhatsApp_Notifier::get_default_template()); ?></textarea>
                                    <p class="description">Variabel: <code>{form_title}</code>, <code>{submission_date}</code>, <code>{all_fields}</code></p>
                                </div>
                                <button type="button" class="button button-secondary widefat" id="btn-test-wa" style="font-size:12px;">🧪 Uji Kirim WA</button>
                                <div id="wa-test-result" style="margin-top: 6px; font-size: 11px;"></div>
                            </div>
                        </div>

                        <!-- Accordion 2: Tampilan & Warna -->
                        <div class="sidebar-accordion-item">
                            <div class="sidebar-accordion-header">
                                <span>🎨 Warna Tombol Utama</span>
                                <span class="sidebar-accordion-icon">▼</span>
                            </div>
                            <div class="sidebar-accordion-content">
                                <div class="form-group">
                                    <label for="primary_color">Warna Tombol Kirim</label>
                                    <input type="color" name="settings[primary_color]" id="primary_color" value="<?php echo esc_attr($settings['primary_color'] ?? '#4f46e5'); ?>" style="height: 34px; width: 100%; cursor: pointer;">
                                </div>
                            </div>
                        </div>

                        <!-- Accordion 3: Notifikasi Email -->
                        <div class="sidebar-accordion-item">
                            <div class="sidebar-accordion-header">
                                <span>📧 Notifikasi Email</span>
                                <span class="sidebar-accordion-icon">▼</span>
                            </div>
                            <div class="sidebar-accordion-content">
                                <div class="form-group">
                                    <label class="sf-switch">
                                        <input type="checkbox" name="settings[enable_admin_email]" id="enable_admin_email" value="1" <?php checked(!empty($settings['enable_admin_email'])); ?>>
                                        <span class="sf-slider"></span>
                                        <span>Notifikasi Admin</span>
                                    </label>
                                </div>
                                <div class="form-group">
                                    <label for="admin_email_recipients">Penerima Admin</label>
                                    <input type="text" name="settings[admin_email_recipients]" id="admin_email_recipients" class="widefat" value="<?php echo esc_attr($settings['admin_email_recipients'] ?? get_option('admin_email')); ?>" placeholder="admin@domain.com">
                                    <p class="description">Pisahkan email dengan koma.</p>
                                </div>
                                <hr style="margin: 10px 0; border: none; border-top: 1px dashed #e2e8f0;">
                                <div class="form-group">
                                    <label class="sf-switch">
                                        <input type="checkbox" name="settings[enable_user_email]" id="enable_user_email" value="1" <?php checked(!empty($settings['enable_user_email'])); ?>>
                                        <span class="sf-slider"></span>
                                        <span>Balasan ke Responden</span>
                                    </label>
                                </div>
                                <div class="form-group">
                                    <label for="user_email_message">Pesan Balasan</label>
                                    <textarea name="settings[user_email_message]" id="user_email_message" class="widefat" rows="2" placeholder="Terima kasih telah mengisi..."><?php echo esc_textarea($settings['user_email_message'] ?? ''); ?></textarea>
                                </div>
                            </div>
                        </div>

                        <!-- Accordion 4: Batas & Penutupan -->
                        <div class="sidebar-accordion-item">
                            <div class="sidebar-accordion-header">
                                <span>⏳ Batas & Jadwal Penutupan</span>
                                <span class="sidebar-accordion-icon">▼</span>
                            </div>
                            <div class="sidebar-accordion-content">
                                <div class="form-group">
                                    <label for="response_limit">Batas Maksimal Jawaban</label>
                                    <input type="number" name="settings[response_limit]" id="response_limit" class="widefat" value="<?php echo esc_attr($settings['response_limit'] ?? ''); ?>" placeholder="Contoh: 100">
                                </div>
                                <div class="form-group">
                                    <label for="expiration_date">Tanggal Penutupan</label>
                                    <input type="datetime-local" name="settings[expiration_date]" id="expiration_date" class="widefat" value="<?php echo esc_attr($settings['expiration_date'] ?? ''); ?>">
                                </div>
                                <div class="form-group">
                                    <label for="closed_message">Pesan Penutupan Form</label>
                                    <textarea name="settings[closed_message]" id="closed_message" class="widefat" rows="2" placeholder="Formulir sudah ditutup."><?php echo esc_textarea($settings['closed_message'] ?? 'Maaf, formulir ini sudah ditutup.'); ?></textarea>
                                </div>
                            </div>
                        </div>

                        <!-- Accordion 5: Pengaturan Pengiriman -->
                        <div class="sidebar-accordion-item">
                            <div class="sidebar-accordion-header">
                                <span>⚙️ Pengaturan Pengiriman</span>
                                <span class="sidebar-accordion-icon">▼</span>
                            </div>
                            <div class="sidebar-accordion-content">
                                <div class="form-group">
                                    <label for="submit_button_text">Teks Tombol Kirim</label>
                                    <input type="text" name="settings[submit_button_text]" id="submit_button_text" class="widefat" value="<?php echo esc_attr($settings['submit_button_text'] ?? 'Kirim Jawaban'); ?>">
                                </div>
                                <div class="form-group">
                                    <label for="step_label_text">Teks Label Step (Multi-Step)</label>
                                    <input type="text" name="settings[step_label_text]" id="step_label_text" class="widefat" value="<?php echo esc_attr($settings['step_label_text'] ?? 'Langkah'); ?>" placeholder="Langkah / Step / Tahap">
                                </div>
                                <div class="form-group">
                                    <label for="success_message">Pesan Sukses</label>
                                    <textarea name="settings[success_message]" id="success_message" class="widefat" rows="2"><?php echo esc_textarea($settings['success_message'] ?? 'Terima kasih! Tanggapan Anda telah berhasil terkirim.'); ?></textarea>
                                </div>
                                <div class="form-group">
                                    <label for="redirect_url">Redirect URL (Opsional)</label>
                                    <input type="url" name="settings[redirect_url]" id="redirect_url" class="widefat" value="<?php echo esc_attr($settings['redirect_url'] ?? ''); ?>" placeholder="https://domain.com/terima-kasih">
                                </div>
                            </div>
                        </div>

                        <?php Smart_Forms_Admin_Menu::render_promo_banner(true); ?>
                    </div>
                </div>
            </form>
        </div>

        <!-- Modal Live Preview Form -->
        <div id="sf-preview-modal" class="sf-admin-modal" style="display:none;">
            <div class="sf-modal-overlay"></div>
            <div class="sf-modal-content" style="max-width:680px;">
                <div class="sf-modal-header">
                    <h3>👁️ Pratinjau Tampilan Form (Live Preview)</h3>
                    <button type="button" class="sf-modal-close">&times;</button>
                </div>
                <div class="sf-modal-body" id="sf-preview-body" style="padding:20px; background:#fafafa; min-height:200px;">
                    <!-- Content di-render dinamis oleh JS -->
                </div>
            </div>
        </div>

        <!-- Modal Import JSON Schema -->
        <div id="sf-import-modal" class="sf-admin-modal" style="display:none;">
            <div class="sf-modal-overlay"></div>
            <div class="sf-modal-content" style="max-width:540px;">
                <div class="sf-modal-header">
                    <h3>📥 Impor Skema Form (JSON)</h3>
                    <button type="button" class="sf-modal-close">&times;</button>
                </div>
                <div class="sf-modal-body" style="padding:20px;">
                    <p style="margin-top:0;">Pilih berkas <code>.json</code> skema formulir yang ingin Anda impor:</p>
                    <input type="file" id="sf-import-file-input" accept=".json" class="widefat" style="margin-bottom:14px;">
                    <button type="button" class="button button-primary widefat" id="btn-process-import">📥 Jalankan Impor Schema</button>
                </div>
            </div>
        </div>

        <!-- Data Awal Schema Field untuk JavaScript -->
        <script>
            var initialFieldsSchema = <?php echo wp_json_encode($fields); ?>;
        </script>
        <?php
    }

    /**
     * Handler AJAX untuk Menyimpan Form
     */
    public function ajax_save_form() {
        check_ajax_referer('smart_forms_admin_nonce', 'security');

        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => 'Anda tidak memiliki hak akses.'));
        }

        $form_id       = isset($_POST['form_id']) ? intval($_POST['form_id']) : 0;
        $title         = isset($_POST['form_title']) ? sanitize_text_field($_POST['form_title']) : '';
        $description   = isset($_POST['form_description']) ? wp_kses_post($_POST['form_description']) : '';
        $fields_raw    = isset($_POST['fields_schema']) ? wp_unslash($_POST['fields_schema']) : '[]';
        $settings_post = isset($_POST['settings']) ? (array)$_POST['settings'] : array();

        if (empty($title)) {
            wp_send_json_error(array('message' => 'Judul formulir wajib diisi.'));
        }

        $fields_schema = json_decode($fields_raw, true);
        if (!is_array($fields_schema)) {
            $fields_schema = array();
        }

        // Sanitasi fields_schema
        $sanitized_fields = array();
        foreach ($fields_schema as $field) {
            $options = array();
            if (isset($field['options']) && is_array($field['options'])) {
                foreach ($field['options'] as $opt) {
                    $options[] = sanitize_text_field($opt);
                }
            }

            $sanitized_fields[] = array(
                'id'          => sanitize_title($field['id'] ?? 'field_' . uniqid()),
                'type'        => sanitize_text_field($field['type'] ?? 'text'),
                'label'       => sanitize_text_field($field['label'] ?? 'Field Tanpa Judul'),
                'placeholder' => sanitize_text_field($field['placeholder'] ?? ''),
                'required'    => !empty($field['required']) ? 1 : 0,
                'options'     => $options,
                'help_text'   => sanitize_text_field($field['help_text'] ?? '')
            );
        }

        // Sanitasi settings
        $settings = array(
            'form_theme'             => sanitize_text_field($settings_post['form_theme'] ?? 'modern'),
            'primary_color'          => sanitize_text_field($settings_post['primary_color'] ?? '#4f46e5'),
            'submit_button_text'     => sanitize_text_field($settings_post['submit_button_text'] ?? 'Kirim Jawaban'),
            'step_label_text'        => sanitize_text_field($settings_post['step_label_text'] ?? 'Langkah'),
            'success_message'        => sanitize_textarea_field($settings_post['success_message'] ?? 'Terima kasih! Tanggapan Anda telah berhasil terkirim.'),
            'webhook_url'            => esc_url_raw($settings_post['webhook_url'] ?? ''),
            'redirect_url'           => esc_url_raw($settings_post['redirect_url'] ?? ''),
            'enable_admin_email'     => !empty($settings_post['enable_admin_email']) ? 1 : 0,
            'admin_email_recipients' => sanitize_text_field($settings_post['admin_email_recipients'] ?? ''),
            'enable_user_email'      => !empty($settings_post['enable_user_email']) ? 1 : 0,
            'user_email_message'     => sanitize_textarea_field($settings_post['user_email_message'] ?? ''),
            'response_limit'         => !empty($settings_post['response_limit']) ? intval($settings_post['response_limit']) : '',
            'expiration_date'        => sanitize_text_field($settings_post['expiration_date'] ?? ''),
            'closed_message'         => sanitize_textarea_field($settings_post['closed_message'] ?? 'Maaf, formulir ini sudah ditutup.'),
            'enable_wa_notify'       => !empty($settings_post['enable_wa_notify']) ? 1 : 0,
            'wa_endpoint_url'        => esc_url_raw($settings_post['wa_endpoint_url'] ?? ''),
            'wa_http_method'         => sanitize_text_field($settings_post['wa_http_method'] ?? 'POST_JSON'),
            'wa_auth_header'         => sanitize_text_field($settings_post['wa_auth_header'] ?? ''),
            'wa_phone_target'        => sanitize_text_field($settings_post['wa_phone_target'] ?? ''),
            'wa_message_template'    => wp_kses_post($settings_post['wa_message_template'] ?? '')
        );

        $data = array(
            'title'         => $title,
            'description'   => $description,
            'fields_schema' => $sanitized_fields,
            'settings'      => $settings,
            'status'        => 'publish'
        );

        $saved_id = Smart_Forms_DB::save_form($data, $form_id);

        if ($saved_id) {
            wp_send_json_success(array(
                'message'  => 'Formulir berhasil disimpan!',
                'form_id'  => $saved_id,
                'redirect' => admin_url('admin.php?page=smart-forms-builder&id=' . $saved_id)
            ));
        } else {
            wp_send_json_error(array('message' => 'Gagal menyimpan data formulir ke database.'));
        }
    }

    /**
     * AJAX Handler Uji Webhook Google Sheets
     */
    public function ajax_test_webhook() {
        check_ajax_referer('smart_forms_admin_nonce', 'security');

        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => 'Anda tidak memiliki hak akses.'));
        }

        $webhook_url = isset($_POST['webhook_url']) ? esc_url_raw($_POST['webhook_url']) : '';

        if (empty($webhook_url)) {
            wp_send_json_error(array('message' => 'Webhook URL tidak boleh kosong.'));
        }

        $payload = array(
            'submission_id' => 'TEST-' . time(),
            'submitted_at'  => date('Y-m-d H:i:s'),
            'data'          => array(
                'Status Uji' => 'Berhasil Terhubung!',
                'Pesan'      => 'Koneksi Webhook Google Apps Script Smart Forms Bekerja!'
            )
        );

        $res = Smart_Forms_Google_Sheets::post_payload($webhook_url, $payload);

        if ($res['success']) {
            wp_send_json_success(array('message' => '✅ Webhook Berhasil Terhubung! Data pengujian telah dikirim ke Google Sheets.'));
        } else {
            wp_send_json_error(array('message' => $res['message']));
        }
    }

    /**
     * AJAX Handler Uji Kirim WhatsApp Agnostik Gateway
     */
    public function ajax_test_wa() {
        check_ajax_referer('smart_forms_admin_nonce', 'security');

        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => 'Anda tidak memiliki hak akses.'));
        }

        $settings = array(
            'enable_wa_notify'    => 1,
            'wa_endpoint_url'     => esc_url_raw($_POST['wa_endpoint_url'] ?? ''),
            'wa_http_method'      => sanitize_text_field($_POST['wa_http_method'] ?? 'POST_JSON'),
            'wa_auth_header'      => sanitize_text_field($_POST['wa_auth_header'] ?? ''),
            'wa_phone_target'     => sanitize_text_field($_POST['wa_phone_target'] ?? ''),
            'wa_message_template' => wp_kses_post($_POST['wa_message_template'] ?? '')
        );

        if (empty($settings['wa_endpoint_url'])) {
            wp_send_json_error(array('message' => 'Endpoint URL WA Gateway wajib diisi.'));
        }

        $test_form = (object)array('title' => 'Formulir Uji Coba WA');
        $test_submission = array(
            'Nama Lengkap'  => 'Responden Uji Coba',
            'Alamat Email'  => 'test@domain.com',
            'Nomor Telepon' => $settings['wa_phone_target'] ?: '08123456789'
        );

        $res = Smart_Forms_WhatsApp_Notifier::send_notification($test_form, $test_submission, $settings);

        if ($res['success']) {
            wp_send_json_success(array('message' => '✅ ' . $res['message']));
        } else {
            wp_send_json_error(array('message' => '❌ Gagal: ' . $res['message']));
        }
    }
}
