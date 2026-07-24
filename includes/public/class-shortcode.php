<?php
/**
 * Pengelola Shortcode Rendering Formulir di Frontend ([smart_form id="X"])
 */

if (!defined('ABSPATH')) {
    exit;
}

class Smart_Forms_Shortcode {

    public function __construct() {
        add_shortcode('smart_form', array($this, 'render_shortcode'));
    }

    /**
     * Callback shortcode [smart_form id="X"]
     */
    public function render_shortcode($atts) {
        $atts = shortcode_atts(array(
            'id' => 0
        ), $atts, 'smart_form');

        $form_id = intval($atts['id']);
        if ($form_id <= 0) {
            return '<div class="smart-form-error">Error: ID formulir tidak valid.</div>';
        }

        $form = Smart_Forms_DB::get_form($form_id);
        if (!$form || $form->status !== 'publish') {
            return '<div class="smart-form-error">Error: Formulir tidak ditemukan atau belum diterbitkan.</div>';
        }

        $fields   = $form->fields_schema;
        $settings = $form->settings;

        // 1. Catat Hit View Analytics
        Smart_Forms_Analytics::track_view($form_id);

        // 2. Cek Batas Response Limit & Expiration Date
        $response_limit = !empty($settings['response_limit']) ? intval($settings['response_limit']) : 0;
        $expiration_date = !empty($settings['expiration_date']) ? strtotime($settings['expiration_date']) : 0;
        $closed_message = !empty($settings['closed_message']) ? $settings['closed_message'] : 'Maaf, formulir ini sudah ditutup.';

        if ($response_limit > 0) {
            $total_submitted = Smart_Forms_DB::count_submissions($form_id);
            if ($total_submitted >= $response_limit) {
                return '<div class="smart-form-container"><div class="smart-form-closed-box">🔒 ' . esc_html($closed_message) . '</div></div>';
            }
        }

        if ($expiration_date > 0 && time() >= $expiration_date) {
            return '<div class="smart-form-container"><div class="smart-form-closed-box">🔒 ' . esc_html($closed_message) . '</div></div>';
        }

        $submit_btn_text = !empty($settings['submit_button_text']) ? $settings['submit_button_text'] : 'Kirim Jawaban';
        $redirect_url    = !empty($settings['redirect_url']) ? esc_url($settings['redirect_url']) : '';
        $primary_color   = !empty($settings['primary_color']) ? esc_attr($settings['primary_color']) : '#4f46e5';

        // Hitung apakah ini multi-step form
        $has_multi_step = false;
        if (is_array($fields)) {
            foreach ($fields as $f) {
                if (($f['type'] ?? '') === 'page_break') {
                    $has_multi_step = true;
                    break;
                }
            }
        }

        ob_start();
        ?>
        <div class="smart-form-container" id="smart-form-wrapper-<?php echo $form_id; ?>" style="--sf-primary-color: <?php echo $primary_color; ?>;">
            <form class="smart-form-element <?php echo $has_multi_step ? 'sf-is-multi-step' : ''; ?>" id="smart-form-<?php echo $form_id; ?>" method="post" enctype="multipart/form-data" data-form-id="<?php echo $form_id; ?>" data-redirect="<?php echo $redirect_url; ?>">
                
                <?php wp_nonce_field('smart_forms_public_nonce', 'security'); ?>
                <input type="hidden" name="action" value="smart_forms_submit">
                <input type="hidden" name="form_id" value="<?php echo $form_id; ?>">

                <!-- Field Honeypot (Anti-Spam Bot) -->
                <div style="display:none !important;" aria-hidden="true">
                    <label for="sf_hp_field_<?php echo $form_id; ?>">Leave this field blank</label>
                    <input type="text" name="sf_hp_field" id="sf_hp_field_<?php echo $form_id; ?>" value="" tabindex="-1" autocomplete="off">
                </div>

                <?php if ($has_multi_step) : 
                    $step_label = !empty($settings['step_label_text']) ? esc_html($settings['step_label_text']) : 'Langkah';
                ?>
                    <div class="sf-progress-bar-wrapper">
                        <div class="sf-progress-bar-fill" style="width: 0%;"></div>
                        <span class="sf-progress-text"><span class="sf-step-label-custom"><?php echo $step_label; ?></span> <span class="sf-current-step-num">1</span></span>
                    </div>
                <?php endif; ?>

                <div class="smart-form-fields-wrapper">
                    <?php if (!empty($fields) && is_array($fields)) : ?>
                        <?php foreach ($fields as $field) : 
                            $field_id    = esc_attr($field['id']);
                            $type        = esc_attr($field['type']);
                            $label       = esc_html($field['label']);
                            $placeholder = esc_attr($field['placeholder'] ?? '');
                            $required    = !empty($field['required']);
                            $help_text   = esc_html($field['help_text'] ?? '');
                            $options     = $field['options'] ?? array();
                            $req_attr    = $required ? 'required' : '';
                            $req_mark    = $required ? ' <span class="sf-required">*</span>' : '';
                            $cond        = $field['conditional_logic'] ?? null;
                            $cond_attr   = '';
                            if (!empty($cond['enabled'])) {
                                $cond_attr = sprintf(
                                    'data-cond-enabled="1" data-cond-action="%s" data-cond-target="%s" data-cond-operator="%s" data-cond-value="%s"',
                                    esc_attr($cond['action'] ?? 'show'),
                                    esc_attr($cond['field_id'] ?? ''),
                                    esc_attr($cond['operator'] ?? 'equals'),
                                    esc_attr($cond['value'] ?? '')
                                );
                            }
                        ?>
                            <div class="sf-field-group sf-field-type-<?php echo $type; ?>" data-field-id="<?php echo $field_id; ?>" data-field-label="<?php echo esc_attr($field['label']); ?>" <?php echo $cond_attr; ?>>
                                
                                <?php if ($type === 'heading') : ?>
                                    <div class="sf-heading-block">
                                        <h3 class="sf-heading-title"><?php echo $label; ?></h3>
                                        <?php if (!empty($help_text)) : ?>
                                            <p class="sf-heading-subtitle"><?php echo $help_text; ?></p>
                                        <?php endif; ?>
                                    </div>
                                <?php elseif ($type !== 'page_break') : ?>
                                    <label class="sf-field-label" for="sf_input_<?php echo $field_id; ?>">
                                        <?php echo $label . $req_mark; ?>
                                    </label>
                                <?php endif; ?>

                                <?php if ($type === 'text') : ?>
                                    <div class="sf-input-wrapper">
                                        <input type="text" name="sf_field[<?php echo $label; ?>]" id="sf_input_<?php echo $field_id; ?>" class="sf-input-text" placeholder="<?php echo $placeholder; ?>" <?php echo $req_attr; ?>>
                                        <span class="sf-valid-badge">✓</span>
                                    </div>

                                <?php elseif ($type === 'textarea') : ?>
                                    <div class="sf-input-wrapper">
                                        <textarea name="sf_field[<?php echo $label; ?>]" id="sf_input_<?php echo $field_id; ?>" class="sf-input-textarea" rows="4" placeholder="<?php echo $placeholder; ?>" <?php echo $req_attr; ?>></textarea>
                                        <span class="sf-valid-badge">✓</span>
                                    </div>

                                <?php elseif ($type === 'email') : ?>
                                    <div class="sf-input-wrapper">
                                        <input type="email" name="sf_field[<?php echo $label; ?>]" id="sf_input_<?php echo $field_id; ?>" class="sf-input-email" placeholder="<?php echo $placeholder; ?>" <?php echo $req_attr; ?>>
                                        <span class="sf-valid-badge">✓</span>
                                    </div>

                                <?php elseif ($type === 'number') : ?>
                                    <div class="sf-input-wrapper">
                                        <input type="number" name="sf_field[<?php echo $label; ?>]" id="sf_input_<?php echo $field_id; ?>" class="sf-input-number" placeholder="<?php echo $placeholder; ?>" <?php echo $req_attr; ?>>
                                        <span class="sf-valid-badge">✓</span>
                                    </div>

                                <?php elseif ($type === 'url') : ?>
                                    <div class="sf-input-wrapper">
                                        <input type="url" name="sf_field[<?php echo $label; ?>]" id="sf_input_<?php echo $field_id; ?>" class="sf-input-url" placeholder="<?php echo $placeholder ?: 'https://domain.com'; ?>" <?php echo $req_attr; ?>>
                                        <span class="sf-valid-badge">✓</span>
                                    </div>

                                <?php elseif ($type === 'date') : ?>
                                    <input type="date" name="sf_field[<?php echo $label; ?>]" id="sf_input_<?php echo $field_id; ?>" class="sf-input-date" <?php echo $req_attr; ?>>

                                <?php elseif ($type === 'time') : ?>
                                    <input type="time" name="sf_field[<?php echo $label; ?>]" id="sf_input_<?php echo $field_id; ?>" class="sf-input-time" <?php echo $req_attr; ?>>

                                <?php elseif ($type === 'rating') : ?>
                                    <div class="sf-rating-wrapper" data-field-id="<?php echo $field_id; ?>">
                                        <input type="hidden" name="sf_field[<?php echo $label; ?>]" id="sf_input_<?php echo $field_id; ?>" value="" <?php echo $req_attr; ?>>
                                        <div class="sf-stars">
                                            <span class="sf-star" data-value="1">★</span>
                                            <span class="sf-star" data-value="2">★</span>
                                            <span class="sf-star" data-value="3">★</span>
                                            <span class="sf-star" data-value="4">★</span>
                                            <span class="sf-star" data-value="5">★</span>
                                        </div>
                                    </div>

                                <?php elseif ($type === 'hidden') : 
                                    $hidden_val = $placeholder;
                                    if ($hidden_val === '[utm_source]') $hidden_val = sanitize_text_field($_GET['utm_source'] ?? '');
                                    elseif ($hidden_val === '[utm_medium]') $hidden_val = sanitize_text_field($_GET['utm_medium'] ?? '');
                                    elseif ($hidden_val === '[utm_campaign]') $hidden_val = sanitize_text_field($_GET['utm_campaign'] ?? '');
                                    elseif ($hidden_val === '[url_referer]') $hidden_val = sanitize_text_field($_SERVER['HTTP_REFERER'] ?? '');
                                    elseif ($hidden_val === '[current_url]') $hidden_val = esc_url((is_ssl() ? 'https://' : 'http://') . ($_SERVER['HTTP_HOST'] ?? '') . ($_SERVER['REQUEST_URI'] ?? ''));
                                ?>
                                    <input type="hidden" name="sf_field[<?php echo $label; ?>]" id="sf_input_<?php echo $field_id; ?>" value="<?php echo esc_attr($hidden_val); ?>">

                                <?php elseif ($type === 'signature') : ?>
                                    <div class="sf-signature-wrapper" data-field-id="<?php echo $field_id; ?>">
                                        <canvas id="sf_canvas_<?php echo $field_id; ?>" class="sf-signature-canvas" width="450" height="160"></canvas>
                                        <input type="hidden" name="sf_field[<?php echo $label; ?>]" id="sf_input_<?php echo $field_id; ?>" class="sf-signature-input" <?php echo $req_attr; ?>>
                                        <button type="button" class="sf-signature-clear-btn" data-field-id="<?php echo $field_id; ?>">🔄 Hapus Tanda Tangan</button>
                                    </div>

                                <?php elseif ($type === 'file') : ?>
                                    <input type="file" name="sf_file[<?php echo $field_id; ?>]" id="sf_input_<?php echo $field_id; ?>" class="sf-input-file" <?php echo $req_attr; ?>>

                                <?php elseif ($type === 'select') : ?>
                                    <select name="sf_field[<?php echo $label; ?>]" id="sf_input_<?php echo $field_id; ?>" class="sf-input-select" <?php echo $req_attr; ?>>
                                        <option value="">-- Pilih --</option>
                                        <?php foreach ($options as $opt) : ?>
                                            <option value="<?php echo esc_attr($opt); ?>"><?php echo esc_html($opt); ?></option>
                                        <?php endforeach; ?>
                                    </select>

                                <?php elseif ($type === 'radio') : ?>
                                    <div class="sf-radio-options">
                                        <?php foreach ($options as $idx => $opt) : ?>
                                            <label class="sf-radio-label">
                                                <input type="radio" name="sf_field[<?php echo $label; ?>]" value="<?php echo esc_attr($opt); ?>" <?php echo $req_attr; ?>>
                                                <span><?php echo esc_html($opt); ?></span>
                                            </label>
                                        <?php endforeach; ?>
                                    </div>

                                <?php elseif ($type === 'checkbox') : ?>
                                    <div class="sf-checkbox-options">
                                        <?php foreach ($options as $idx => $opt) : ?>
                                            <label class="sf-checkbox-label">
                                                <input type="checkbox" name="sf_field[<?php echo $label; ?>][]" value="<?php echo esc_attr($opt); ?>">
                                                <span><?php echo esc_html($opt); ?></span>
                                            </label>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>

                                <?php if (!empty($help_text) && $type !== 'heading') : ?>
                                    <span class="sf-help-text"><?php echo $help_text; ?></span>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

                <div class="sf-submit-wrapper">
                    <button type="submit" class="sf-submit-btn">
                        <span class="sf-btn-text"><?php echo esc_html($submit_btn_text); ?></span>
                        <span class="sf-spinner" style="display:none;">⏳</span>
                    </button>
                </div>

                <div class="sf-response-message" style="display:none;"></div>
            </form>
        </div>
        <?php
        return ob_get_clean();
    }
}
