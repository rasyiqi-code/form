(function ($) {
    'use strict';

    var SmartFormsBuilder = {
        fieldsContainer: null,
        fieldsSchema: [],

        init: function () {
            this.fieldsContainer = $('#smart-forms-fields-container');
            this.fieldsSchema = window.initialFieldsSchema || [];

            this.renderAllFields();
            this.bindEvents();
            this.initSortable();
        },

        initSortable: function () {
            if (this.fieldsContainer.length && $.fn.sortable) {
                this.fieldsContainer.sortable({
                    handle: '.field-item-header',
                    placeholder: 'ui-state-highlight',
                    update: function () {
                        // Reorder triggered
                    }
                });
            }
        },

        bindEvents: function () {
            var self = this;

            // Sidebar Accordion Handler
            $(document).on('click', '.sidebar-accordion-header', function () {
                var $item = $(this).closest('.sidebar-accordion-item');
                $item.toggleClass('open');
            });

            // Tambah field baru saat tombol jenis field diklik
            $(document).on('click', '.btn-add-field', function (e) {
                e.preventDefault();
                var type = $(this).data('type');
                self.addField(type);
            });

            // Hapus field
            this.fieldsContainer.on('click', '.btn-delete-field', function () {
                if (confirm('Hapus field ini?')) {
                    $(this).closest('.field-item').remove();
                }
            });

            // Toggle Conditional Logic Box
            this.fieldsContainer.on('change', '.field-cond-enable', function () {
                var condBox = $(this).closest('.cond-logic-wrapper').find('.cond-logic-settings');
                if ($(this).is(':checked')) {
                    condBox.slideDown(200);
                } else {
                    condBox.slideUp(200);
                }
            });

            // Refresh Opsi Target Conditional Logic saat dropdown diklik/fokus
            this.fieldsContainer.on('focus mousedown', '.field-cond-target', function () {
                var $targetSelect = $(this);
                var currentVal = $targetSelect.val();
                var currentItem = $targetSelect.closest('.field-item');

                $targetSelect.empty().append('<option value="">-- Pilih Field Acuan --</option>');

                self.fieldsContainer.find('.field-item').each(function () {
                    if (this === currentItem[0]) return;
                    var fLabel = $(this).find('.field-label-input').val() || $(this).find('.field-item-label-preview').text();
                    var fId = $(this).attr('data-id');
                    var valToUse = fLabel || fId;
                    if (valToUse) {
                        var isSel = (currentVal === valToUse || currentVal === fId || currentVal === fLabel) ? 'selected' : '';
                        $targetSelect.append('<option value="' + self.escapeAttr(valToUse) + '" ' + isSel + '>' + self.escapeAttr(valToUse) + '</option>');
                    }
                });
            });

            // Toggle inline palette popup
            this.fieldsContainer.on('click', '.btn-toggle-inline-palette', function () {
                var $popup = $(this).siblings('.inline-palette-popup');
                $('.inline-palette-popup').not($popup).slideUp(150);
                $popup.slideToggle(150);
            });

            // Click inline add button
            this.fieldsContainer.on('click', '.btn-inline-add', function () {
                var type = $(this).data('type');
                var $fieldItem = $(this).closest('.field-item');
                $(this).closest('.inline-palette-popup').slideUp(150);
                self.addField(type, $fieldItem);
            });

            // Tambah opsi pilihan (Select/Radio/Checkbox)
            this.fieldsContainer.on('click', '.btn-add-option', function () {
                var optionsList = $(this).siblings('.options-list');
                var optCount = optionsList.children().length + 1;
                var newOptHtml = '<div class="option-row" style="display:flex; gap:6px; margin-bottom:4px;">' +
                    '<input type="text" class="field-option-input widefat" value="Pilihan ' + optCount + '">' +
                    '<button type="button" class="button button-small btn-remove-option" style="color:#d63638;">✕</button>' +
                    '</div>';
                optionsList.append(newOptHtml);
            });

            // Hapus opsi pilihan
            this.fieldsContainer.on('click', '.btn-remove-option', function () {
                $(this).closest('.option-row').remove();
            });

            // Uji Webhook Google Sheets
            $('#btn-test-webhook').on('click', function () {
                var webhookUrl = $('#webhook_url').val();
                var $resultDiv = $('#webhook-test-result');
                var $btn = $(this);

                if (!webhookUrl) {
                    alert('Masukkan Webhook URL Google Apps Script terlebih dahulu!');
                    $('#webhook_url').focus();
                    return;
                }

                $btn.prop('disabled', true).text('⏳ Menguji...');
                $resultDiv.html('<span style="color:#64748b;">Mengirim payload...</span>');

                $.post(smartFormsAdminObj.ajaxUrl, {
                    action: 'smart_forms_test_webhook',
                    security: smartFormsAdminObj.nonce,
                    webhook_url: webhookUrl
                }, function (res) {
                    $btn.prop('disabled', false).text('🧪 Uji Webhook');
                    if (res.success) {
                        $resultDiv.html('<span style="color:#16a34a; font-weight:600;">' + res.data.message + '</span>');
                    } else {
                        $resultDiv.html('<span style="color:#dc2626; font-weight:600;">' + res.data.message + '</span>');
                    }
                }).fail(function () {
                    $btn.prop('disabled', false).text('🧪 Uji Webhook');
                    $resultDiv.html('<span style="color:#dc2626; font-weight:600;">Gagal melakukan request AJAX.</span>');
                });
            });

            // Uji Kirim WhatsApp Agnostik Gateway
            $('#btn-test-wa').on('click', function () {
                var $btn = $(this);
                var $resultDiv = $('#wa-test-result');
                var epUrl = $('#wa_endpoint_url').val();

                if (!epUrl) {
                    alert('Masukkan Endpoint URL WhatsApp Gateway terlebih dahulu!');
                    $('#wa_endpoint_url').focus();
                    return;
                }

                $btn.prop('disabled', true).text('⏳ Menguji WA...');
                $resultDiv.html('<span style="color:#64748b;">Mengirim request WA...</span>');

                $.post(smartFormsAdminObj.ajaxUrl, {
                    action: 'smart_forms_test_wa',
                    security: smartFormsAdminObj.nonce,
                    wa_endpoint_url: epUrl,
                    wa_http_method: $('#wa_http_method').val(),
                    wa_auth_header: $('#wa_auth_header').val(),
                    wa_phone_target: $('#wa_phone_target').val(),
                    wa_message_template: $('#wa_message_template').val()
                }, function (res) {
                    $btn.prop('disabled', false).text('🧪 Uji Kirim WA');
                    if (res.success) {
                        $resultDiv.html('<span style="color:#16a34a; font-weight:600;">' + res.data.message + '</span>');
                    } else {
                        $resultDiv.html('<span style="color:#dc2626; font-weight:600;">' + res.data.message + '</span>');
                    }
                }).fail(function () {
                    $btn.prop('disabled', false).text('🧪 Uji Kirim WA');
                    $resultDiv.html('<span style="color:#dc2626; font-weight:600;">Gagal melakukan request AJAX.</span>');
                });
            });

            // Live Preview Modal Handler
            $('#btn-preview-form').on('click', function () {
                var previewHtml = self.generateLivePreviewHtml();
                $('#sf-preview-body').html(previewHtml);
                $('#sf-preview-modal').fadeIn(150);
            });

            $('.sf-modal-close, .sf-modal-overlay').on('click', function () {
                $('.sf-admin-modal').fadeOut(150);
            });

            // Ekspor Schema (JSON)
            $('#btn-export-json').on('click', function () {
                var schema = self.collectCurrentSchema();
                var dataStr = "data:text/json;charset=utf-8," + encodeURIComponent(JSON.stringify(schema, null, 2));
                var dlAnchor = document.createElement('a');
                dlAnchor.setAttribute("href", dataStr);
                dlAnchor.setAttribute("download", "smart-form-schema-" + ($('#form_id').val() || 'new') + ".json");
                document.body.appendChild(dlAnchor);
                dlAnchor.click();
                dlAnchor.remove();
            });

            // Impor Schema (JSON) Modal
            $('#btn-import-json').on('click', function () {
                $('#sf-import-modal').fadeIn(150);
            });

            $('#btn-process-import').on('click', function () {
                var fileInput = document.getElementById('sf-import-file-input');
                if (!fileInput.files || !fileInput.files[0]) {
                    alert('Pilih berkas .json skema terlebih dahulu!');
                    return;
                }
                var reader = new FileReader();
                reader.onload = function (e) {
                    try {
                        var importedSchema = JSON.parse(e.target.result);
                        if (Array.isArray(importedSchema)) {
                            self.fieldsSchema = importedSchema;
                            self.renderAllFields();
                            $('#sf-import-modal').fadeOut(150);
                            alert('✅ Skema form berhasil diimpor!');
                        } else {
                            alert('Format berkas JSON tidak valid.');
                        }
                    } catch (err) {
                        alert('Gagal membaca berkas JSON: ' + err.message);
                    }
                };
                reader.readAsText(fileInput.files[0]);
            });

            // Submit Form Builder via AJAX
            $('#smart-forms-builder-form').on('submit', function (e) {
                e.preventDefault();
                self.saveForm();
            });
        },

        renderAllFields: function () {
            this.fieldsContainer.empty();
            var schema = this.fieldsSchema;
            if (typeof schema === 'string') {
                try { schema = JSON.parse(schema); } catch (e) { schema = []; }
            }
            if (Array.isArray(schema) && schema.length > 0) {
                for (var i = 0; i < schema.length; i++) {
                    this.renderFieldItem(schema[i]);
                }
            } else {
                // Default 2 field standar jika kosong
                this.renderFieldItem({ id: 'field_name', type: 'text', label: 'Nama Lengkap', placeholder: 'Masukkan nama lengkap...', required: 1 });
                this.renderFieldItem({ id: 'field_email', type: 'email', label: 'Alamat Email', placeholder: 'nama@domain.com', required: 1 });
            }
        },

        addField: function (type, $targetItem) {
            var label = 'Judul Field';
            if (type === 'text') label = 'Teks Singkat';
            if (type === 'textarea') label = 'Pesan / Catatan';
            if (type === 'email') label = 'Email';
            if (type === 'number') label = 'Nomor Telepon / HP';
            if (type === 'select') label = 'Pilih Kategori';
            if (type === 'radio') label = 'Pilihan Tunggal';
            if (type === 'checkbox') label = 'Pilihan Ganda';
            if (type === 'date') label = 'Tanggal';
            if (type === 'time') label = 'Jam / Waktu';
            if (type === 'rating') label = 'Penilaian / Rating';
            if (type === 'url') label = 'Link Website (URL)';
            if (type === 'signature') label = 'Tanda Tangan Digital';
            if (type === 'heading') label = 'Judul Bagian Form';
            if (type === 'file') label = 'Unggah Berkas / Dokumen';
            if (type === 'page_break') label = '--- Pemisah Halaman ---';

            var newField = {
                id: 'field_' + Math.random().toString(36).substr(2, 9),
                type: type,
                label: label,
                placeholder: '',
                required: 0,
                options: (type === 'select' || type === 'radio' || type === 'checkbox') ? ['Pilihan 1', 'Pilihan 2'] : [],
                help_text: '',
                conditional_logic: null
            };

            this.renderFieldItem(newField, $targetItem);
        },

        renderFieldItem: function (data, $targetItem) {
            var self = this;
            var fieldId = data.id || ('field_' + Math.random().toString(36).substr(2, 9));
            var type = data.type || 'text';
            var label = data.label || '';
            var placeholder = data.placeholder || '';
            var required = data.required ? 'checked' : '';
            var helpText = data.help_text || '';
            var options = data.options || [];
            var cond = data.conditional_logic || {};

            var hasOptions = (type === 'select' || type === 'radio' || type === 'checkbox');

            var html = '<div class="field-item" data-id="' + fieldId + '" data-type="' + type + '">';
            
            // Header
            html += '<div class="field-item-header">';
            html += '<span><span style="color:#94a3b8; margin-right:6px;">⋮⋮</span> <span class="field-type-badge">' + this.getFieldTypeBadge(type) + '</span> <strong class="field-item-label-preview">' + (label || 'Tanpa Judul') + '</strong></span>';
            html += '<div class="field-item-actions"><button type="button" class="button button-small btn-delete-field" style="color:#dc2626; border-color:#fca5a5; background:#fff5f5;">🗑 Hapus</button></div>';
            html += '</div>';

            // Body
            html += '<div class="field-item-body">';

            if (type === 'page_break') {
                html += '<p style="margin:0; color:#64748b; font-size:13px; font-style:italic;">📑 Pemisah Halaman: Formulir di bawah baris ini akan berpindah ke halaman/step berikutnya di frontend.</p>';
            } else {
                html += '<div class="field-grid-2">';
                
                // Label Input
                html += '<div class="form-group">';
                html += '<label>' + (type === 'heading' ? 'Teks Judul Bagian:' : 'Label / Pertanyaan:') + '</label>';
                html += '<input type="text" class="field-label-input widefat" value="' + this.escapeAttr(label) + '" oninput="$(this).closest(\'.field-item\').find(\'.field-item-label-preview\').text(this.value);">';
                html += '</div>';

                // Placeholder Input
                if (type === 'text' || type === 'textarea' || type === 'email' || type === 'number' || type === 'url') {
                    html += '<div class="form-group">';
                    html += '<label>Placeholder:</label>';
                    html += '<input type="text" class="field-placeholder-input widefat" value="' + this.escapeAttr(placeholder) + '">';
                    html += '</div>';
                } else if (type !== 'heading') {
                    html += '<div class="form-group" style="display:flex; align-items:flex-end; padding-bottom:4px;">';
                    html += '<label class="sf-switch"><input type="checkbox" class="field-required-input" ' + required + '><span class="sf-slider"></span><span>Wajib diisi (Required)</span></label>';
                    html += '</div>';
                }

                html += '</div>'; // End grid

                if (type === 'text' || type === 'textarea' || type === 'email' || type === 'number' || type === 'url') {
                    html += '<div class="form-group">';
                    html += '<label class="sf-switch"><input type="checkbox" class="field-required-input" ' + required + '><span class="sf-slider"></span><span>Wajib diisi (Required)</span></label>';
                    html += '</div>';
                }

                // Options untuk select/radio/checkbox
                if (hasOptions) {
                    html += '<div class="form-group" style="background:#f8fafc; padding:10px; border-radius:6px;">';
                    html += '<label>Daftar Pilihan (Options):</label>';
                    html += '<div class="options-list">';
                    for (var j = 0; j < options.length; j++) {
                        html += '<div class="option-row" style="display:flex; gap:6px; margin-bottom:4px;">';
                        html += '<input type="text" class="field-option-input widefat" value="' + this.escapeAttr(options[j]) + '">';
                        html += '<button type="button" class="button button-small btn-remove-option" style="color:#d63638;">✕</button>';
                        html += '</div>';
                    }
                    html += '</div>';
                    html += '<button type="button" class="button button-small btn-add-option" style="margin-top:6px;">+ Tambah Opsi</button>';
                    html += '</div>';
                }

                // Help Text
                html += '<div class="form-group">';
                html += '<label>' + (type === 'heading' ? 'Sub-judul / Petunjuk Tambahan:' : 'Petunjuk / Teks Bantuan (Help Text):') + '</label>';
                html += '<input type="text" class="field-help-input widefat" value="' + this.escapeAttr(helpText) + '" placeholder="Keterangan tambahan...">';
                html += '</div>';

                // Conditional Logic Section (skip for heading)
                if (type !== 'heading') {
                    var condEnabled = cond.enabled ? 'checked' : '';
                    var condDisplay = cond.enabled ? 'display:block;' : 'display:none;';
                    var condAction = cond.action || 'show';
                    var condFieldId = cond.field_id || '';
                    var condOp = cond.operator || 'equals';
                    var condVal = cond.value || '';

                    html += '<div class="cond-logic-wrapper">';
                    html += '<label class="sf-switch"><input type="checkbox" class="field-cond-enable" ' + condEnabled + '><span class="sf-slider"></span><span>🔀 Aktifkan Logika Kondisional (Conditional Logic)</span></label>';
                    html += '<div class="cond-logic-settings" style="' + condDisplay + '">';
                    html += '<div style="display:flex; gap:8px; align-items:center; flex-wrap:wrap;">';
                    
                    html += '<select class="field-cond-action" style="max-width:130px;">';
                    html += '<option value="show" ' + (condAction === 'show' ? 'selected' : '') + '>Tampilkan jika</option>';
                    html += '<option value="hide" ' + (condAction === 'hide' ? 'selected' : '') + '>Sembunyikan jika</option>';
                    html += '</select>';

                    html += '<span style="font-weight:600;">Field Acuan:</span>';
                    html += '<select class="field-cond-target widefat" style="max-width:180px;">';
                    html += '<option value="">-- Pilih Field Acuan --</option>';
                    
                    // Isi opsi dari field lain di form
                    this.fieldsContainer.find('.field-item').each(function () {
                        var fLabel = $(this).find('.field-label-input').val() || $(this).find('.field-item-label-preview').text();
                        var fId = $(this).attr('data-id');
                        var valToUse = fLabel || fId;
                        if (valToUse && valToUse !== label) {
                            var isSel = (condFieldId === valToUse || condFieldId === fId || condFieldId === fLabel) ? 'selected' : '';
                            html += '<option value="' + self.escapeAttr(valToUse) + '" ' + isSel + '>' + self.escapeAttr(valToUse) + '</option>';
                        }
                    });
                    if (condFieldId && html.indexOf('value="' + self.escapeAttr(condFieldId) + '"') === -1) {
                        html += '<option value="' + self.escapeAttr(condFieldId) + '" selected>' + self.escapeAttr(condFieldId) + '</option>';
                    }
                    html += '</select>';

                    html += '<select class="field-cond-operator" style="max-width:130px;">';
                    html += '<option value="equals" ' + (condOp === 'equals' ? 'selected' : '') + '>Sama dengan (=)</option>';
                    html += '<option value="not_equals" ' + (condOp === 'not_equals' ? 'selected' : '') + '>Tidak sama (!=)</option>';
                    html += '<option value="contains" ' + (condOp === 'contains' ? 'selected' : '') + '>Berisi kata</option>';
                    html += '</select>';

                    html += '<input type="text" class="field-cond-value widefat" value="' + this.escapeAttr(condVal) + '" placeholder="Nilai acuan" style="max-width:150px;">';

                    html += '</div>'; // End flex
                    html += '</div>'; // End cond-logic-settings
                    html += '</div>'; // End cond-logic-wrapper
                }
            }

            // Inline add button under each field card
            html += '<div class="inline-add-field-bar">';
            html += '<button type="button" class="btn-toggle-inline-palette">➕ Tambah Field di Bawah Ini</button>';
            html += '<div class="inline-palette-popup" style="display:none;">';
            html += '<div class="inline-palette-title">Pilih jenis field yang ingin ditambahkan:</div>';
            html += '<div class="inline-palette-grid">';
            html += '<button type="button" class="btn-inline-add" data-type="text">📝 Teks Singkat</button>';
            html += '<button type="button" class="btn-inline-add" data-type="textarea">📄 Teks Panjang</button>';
            html += '<button type="button" class="btn-inline-add" data-type="email">✉️ Email</button>';
            html += '<button type="button" class="btn-inline-add" data-type="number">🔢 Angka / HP</button>';
            html += '<button type="button" class="btn-inline-add" data-type="select">🔽 Dropdown</button>';
            html += '<button type="button" class="btn-inline-add" data-type="radio">🔘 Radio</button>';
            html += '<button type="button" class="btn-inline-add" data-type="checkbox">☑️ Checkbox</button>';
            html += '<button type="button" class="btn-inline-add" data-type="date">📅 Tanggal</button>';
            html += '<button type="button" class="btn-inline-add" data-type="time">🕒 Waktu</button>';
            html += '<button type="button" class="btn-inline-add" data-type="rating">⭐ Rating</button>';
            html += '<button type="button" class="btn-inline-add" data-type="url">🔗 URL</button>';
            html += '<button type="button" class="btn-inline-add" data-type="signature">✍️ Tanda Tangan</button>';
            html += '<button type="button" class="btn-inline-add" data-type="hidden">🔒 Hidden Field</button>';
            html += '<button type="button" class="btn-inline-add" data-type="heading">📌 Judul Bagian</button>';
            html += '<button type="button" class="btn-inline-add" data-type="file">📁 Upload File</button>';
            html += '<button type="button" class="btn-inline-add" data-type="page_break">📑 Pemisah</button>';
            html += '</div>';
            html += '</div>';
            html += '</div>';

            html += '</div>'; // End body
            html += '</div>'; // End field-item

            var $item = $(html);
            if ($targetItem && $targetItem.length) {
                $targetItem.after($item);
                $('html, body').animate({ scrollTop: $item.offset().top - 80 }, 200);
            } else {
                this.fieldsContainer.append($item);
            }
        },

        getFieldTypeBadge: function (type) {
            var badges = {
                'text': '📝 Text',
                'textarea': '📄 Textarea',
                'email': '✉️ Email',
                'number': '🔢 Angka',
                'select': '🔽 Dropdown',
                'radio': '🔘 Radio',
                'checkbox': '☑️ Checkbox',
                'date': '📅 Tanggal',
                'time': '🕒 Waktu',
                'rating': '⭐ Rating',
                'url': '🔗 URL',
                'signature': '✍️ Tanda Tangan',
                'hidden': '🔒 Hidden Field',
                'heading': '📌 Judul Bagian',
                'file': '📁 File Upload',
                'page_break': '📑 Pemisah Halaman'
            };
            return badges[type] || type;
        },

        escapeAttr: function (str) {
            return String(str || '').replace(/"/g, '&quot;');
        },

        collectCurrentSchema: function () {
            var schema = [];
            $('.field-item').each(function () {
                var $item = $(this);
                var id = $item.data('id');
                var type = $item.data('type');
                var label = $item.find('.field-label-input').val();
                var placeholder = $item.find('.field-placeholder-input').val() || '';
                var required = $item.find('.field-required-input').is(':checked') ? 1 : 0;
                var helpText = $item.find('.field-help-input').val() || '';

                var options = [];
                $item.find('.field-option-input').each(function () {
                    var val = $(this).val();
                    if (val) options.push(val);
                });

                var condEnabled = $item.find('.field-cond-enable').is(':checked');
                var condLogic = null;
                if (condEnabled) {
                    condLogic = {
                        enabled: 1,
                        action: $item.find('.field-cond-action').val(),
                        field_id: $item.find('.field-cond-target').val(),
                        operator: $item.find('.field-cond-operator').val(),
                        value: $item.find('.field-cond-value').val()
                    };
                }

                schema.push({
                    id: id,
                    type: type,
                    label: label,
                    placeholder: placeholder,
                    required: required,
                    options: options,
                    help_text: helpText,
                    conditional_logic: condLogic
                });
            });
            return schema;
        },

        generateLivePreviewHtml: function () {
            var schema = this.collectCurrentSchema();
            var submitText = $('#submit_button_text').val() || 'Kirim Jawaban';
            var primaryColor = $('#primary_color').val() || '#4f46e5';

            var html = '<div class="smart-forms-container" style="background:#ffffff; border-radius:12px; padding:20px; box-shadow:0 2px 12px rgba(0,0,0,0.06);">';
            if (schema.length === 0) {
                html += '<p style="text-align:center; color:#64748b;">Belum ada field di dalam formulir.</p>';
            } else {
                for (var i = 0; i < schema.length; i++) {
                    var f = schema[i];
                    html += '<div style="margin-bottom:16px;">';
                    if (f.type !== 'heading' && f.type !== 'page_break' && f.type !== 'hidden') {
                        html += '<label style="display:block; font-weight:600; margin-bottom:6px; color:#1e293b;">' + this.escapeAttr(f.label) + (f.required ? ' <span style="color:#ef4444;">*</span>' : '') + '</label>';
                    }

                    if (f.type === 'text' || f.type === 'email' || f.type === 'number' || f.type === 'url' || f.type === 'date' || f.type === 'time') {
                        html += '<input type="' + f.type + '" placeholder="' + this.escapeAttr(f.placeholder) + '" style="width:100%; padding:10px; border:2px solid #1e1b18; border-radius:12px; font-size:14px;" disabled>';
                    } else if (f.type === 'textarea') {
                        html += '<textarea placeholder="' + this.escapeAttr(f.placeholder) + '" rows="3" style="width:100%; padding:10px; border:2px solid #1e1b18; border-radius:12px; font-size:14px;" disabled></textarea>';
                    } else if (f.type === 'select') {
                        html += '<select style="width:100%; padding:10px; border:2px solid #1e1b18; border-radius:12px; font-size:14px;" disabled>';
                        for (var o = 0; o < f.options.length; o++) {
                            html += '<option>' + this.escapeAttr(f.options[o]) + '</option>';
                        }
                        html += '</select>';
                    } else if (f.type === 'radio' || f.type === 'checkbox') {
                        for (var o = 0; o < f.options.length; o++) {
                            html += '<label style="display:inline-flex; align-items:center; gap:6px; margin-right:12px; font-size:14px;"><input type="' + f.type + '" disabled> ' + this.escapeAttr(f.options[o]) + '</label>';
                        }
                    } else if (f.type === 'heading') {
                        html += '<h3 style="margin:12px 0 4px 0; border-bottom:2px solid #1e1b18; padding-bottom:6px; color:#1e293b;">' + this.escapeAttr(f.label) + '</h3>';
                    } else if (f.type === 'page_break') {
                        html += '<div style="margin:16px 0; text-align:center; border-top:2px dashed #cbd5e1; padding-top:8px; color:#64748b; font-size:12px; font-weight:700;">--- PEMISAH HALAMAN ---</div>';
                    } else if (f.type === 'rating') {
                        html += '<div style="font-size:20px; color:#f59e0b;">⭐ ⭐ ⭐ ⭐ ⭐</div>';
                    } else if (f.type === 'signature') {
                        html += '<div style="border:2px dashed #cbd5e1; border-radius:8px; height:80px; text-align:center; line-height:80px; color:#94a3b8; font-size:12px;">[ Area Tanda Tangan ]</div>';
                    } else if (f.type === 'file') {
                        html += '<input type="file" style="font-size:13px;" disabled>';
                    }

                    if (f.help_text) {
                        html += '<span style="font-size:12px; color:#64748b; margin-top:4px; display:block;">' + this.escapeAttr(f.help_text) + '</span>';
                    }
                    html += '</div>';
                }
                html += '<div style="margin-top:20px;"><button type="button" style="background:' + primaryColor + '; color:#ffffff; font-weight:700; border:none; padding:12px 24px; border-radius:12px; font-size:14px; cursor:pointer;" disabled>' + this.escapeAttr(submitText) + '</button></div>';
            }
            html += '</div>';
            return html;
        },

        saveForm: function () {
            var self = this;
            var formTitle = $('#form_title').val();
            if (!formTitle) {
                alert('Judul formulir wajib diisi!');
                $('#form_title').focus();
                return;
            }

            var schema = this.collectCurrentSchema();

            var postData = {
                action: 'smart_forms_save_form',
                security: smartFormsAdminObj.nonce,
                form_id: $('#form_id').val(),
                form_title: formTitle,
                form_description: $('#form_description').val(),
                fields_schema: JSON.stringify(schema),
                settings: {
                    submit_button_text: $('#submit_button_text').val(),
                    step_label_text: $('#step_label_text').val(),
                    success_message: $('#success_message').val(),
                    webhook_url: $('#webhook_url').val(),
                    redirect_url: $('#redirect_url').val(),
                    enable_admin_email: $('#enable_admin_email').is(':checked') ? 1 : 0,
                    admin_email_recipients: $('#admin_email_recipients').val(),
                    enable_user_email: $('#enable_user_email').is(':checked') ? 1 : 0,
                    user_email_message: $('#user_email_message').val(),
                    response_limit: $('#response_limit').val(),
                    expiration_date: $('#expiration_date').val(),
                    closed_message: $('#closed_message').val(),
                    form_theme: $('#form_theme').val(),
                    primary_color: $('#primary_color').val(),
                    enable_wa_notify: $('#enable_wa_notify').is(':checked') ? 1 : 0,
                    wa_endpoint_url: $('#wa_endpoint_url').val(),
                    wa_http_method: $('#wa_http_method').val(),
                    wa_auth_header: $('#wa_auth_header').val(),
                    wa_phone_target: $('#wa_phone_target').val(),
                    wa_message_template: $('#wa_message_template').val()
                }
            };

            var $btn = $('#btn-save-form');
            var originalBtnHtml = $btn.data('orig-html') || $btn.html();
            if (!$btn.data('orig-html')) { $btn.data('orig-html', originalBtnHtml); }
            var $notice = $('#builder-notice');

            $btn.prop('disabled', true).html('<span class="sf-btn-spinner"></span> ⏳ Menyimpan...');
            $notice.empty();

            $.post(smartFormsAdminObj.ajaxUrl, postData, function (response) {
                if (response.success) {
                    $btn.html('✓ Berhasil Disimpan!').css('background', '#16a34a');
                    $notice.html('<div class="notice notice-success inline" style="margin-top:10px;"><p>' + response.data.message + '</p></div>');
                    setTimeout(function () {
                        if (response.data.redirect && window.location.href !== response.data.redirect) {
                            window.location.href = response.data.redirect;
                        } else {
                            $btn.prop('disabled', false).html(originalBtnHtml).css('background', '');
                        }
                    }, 800);
                } else {
                    $btn.prop('disabled', false).html(originalBtnHtml).css('background', '');
                    $notice.html('<div class="notice notice-error inline" style="margin-top:10px;"><p>' + response.data.message + '</p></div>');
                }
            }).fail(function () {
                $btn.prop('disabled', false).html(originalBtnHtml).css('background', '');
                $notice.html('<div class="notice notice-error inline" style="margin-top:10px;"><p>Gagal menyimpan formulir. Terjadi kesalahan server.</p></div>');
            });
        }
    };

    $(document).ready(function () {
        if ($('#smart-forms-builder-form').length) {
            SmartFormsBuilder.init();
        }
    });

})(jQuery);
