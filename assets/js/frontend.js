(function ($) {
    'use strict';

    $(document).ready(function () {
        // Real-time Input Validation Checkmark Indicator
        $(document).on('input change blur', '.sf-input-wrapper input, .sf-input-wrapper select, .sf-input-wrapper textarea', function () {
            var $input = $(this);
            var $wrapper = $input.closest('.sf-input-wrapper');
            var val = $.trim($input.val());

            var isValid = false;
            if ($input.attr('type') === 'email') {
                isValid = /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(val);
            } else if ($input.attr('type') === 'url') {
                isValid = /^(https?:\/\/)?([\da-z\.-]+)\.([a-z\.]{2,6})([\/\w \.-]*)*\/?$/.test(val);
            } else {
                isValid = (val.length >= 2);
            }

            if (isValid) {
                $wrapper.addClass('is-valid');
            } else {
                $wrapper.removeClass('is-valid');
            }
        });

        // Phone Masking (08xx-xxxx-xxxx)
        $(document).on('input', 'input[type="tel"], input.sf-input-phone', function () {
            var val = $(this).val().replace(/\D/g, '');
            if (val.length > 13) val = val.substring(0, 13);
            var formatted = val;
            if (val.length > 4 && val.length <= 8) {
                formatted = val.substring(0, 4) + '-' + val.substring(4);
            } else if (val.length > 8) {
                formatted = val.substring(0, 4) + '-' + val.substring(4, 8) + '-' + val.substring(8);
            }
            $(this).val(formatted);
        });

        // Currency Formatting (Rp)
        $(document).on('input', 'input.sf-input-currency', function () {
            var val = $(this).val().replace(/\D/g, '');
            if (val) {
                $(this).val('Rp ' + parseInt(val, 10).toLocaleString('id-ID'));
            } else {
                $(this).val('');
            }
        });
        // Logika Kondisional Real-Time (Conditional Logic)
        $('.smart-form-element').each(function () {
            var $form = $(this);
            var $condFields = $form.find('[data-cond-enabled="1"]');

            if ($condFields.length === 0) return;

            var evaluateConditions = function () {
                $condFields.each(function () {
                    var $fieldGroup = $(this);
                    var action = $fieldGroup.data('cond-action') || 'show';
                    var targetIdOrLabel = String($fieldGroup.data('cond-target') || '').trim();
                    var operator = $fieldGroup.data('cond-operator') || 'equals';
                    var targetValue = String($fieldGroup.data('cond-value') || '').trim();

                    if (!targetIdOrLabel) return;

                    // Cari field pengontrol berdasarkan ID atau Label
                    var $targetInput = $form.find('[data-field-id="' + targetIdOrLabel + '"], [data-field-label="' + targetIdOrLabel + '"]').find('input, select, textarea');

                    if ($targetInput.length === 0) {
                        // Coba cari berdasar nama input
                        $targetInput = $form.find('[name="sf_field[' + targetIdOrLabel + ']"], [name="sf_field[' + targetIdOrLabel + '][]"]');
                    }

                    var actualValue = '';
                    if ($targetInput.is(':checkbox') || $targetInput.is(':radio')) {
                        var checkedVals = [];
                        $targetInput.filter(':checked').each(function () {
                            checkedVals.push($(this).val());
                        });
                        actualValue = checkedVals.join(', ');
                    } else {
                        actualValue = String($targetInput.val() || '');
                    }

                    var match = false;
                    if (operator === 'equals') {
                        match = (actualValue.toLowerCase() === targetValue.toLowerCase());
                    } else if (operator === 'not_equals') {
                        match = (actualValue.toLowerCase() !== targetValue.toLowerCase());
                    } else if (operator === 'contains') {
                        match = (actualValue.toLowerCase().indexOf(targetValue.toLowerCase()) !== -1);
                    }

                    var shouldShow = (action === 'show') ? match : !match;

                    if (shouldShow) {
                        $fieldGroup.slideDown(200);
                    } else {
                        $fieldGroup.slideUp(200);
                    }
                });
            };

            // Trigger saat pertama kali muat & setiap ada perubahan input
            evaluateConditions();
            $form.on('change input', 'input, select, textarea', function () {
                evaluateConditions();
            });
        });

        // Multi-Step Form Handling
        $('.smart-form-element.sf-is-multi-step').each(function () {
            var $form = $(this);
            var $fields = $form.find('.sf-field-group');
            var steps = [];
            var currentStep = 0;

            // Kelompokkan fields berdasarkan page_break
            var currentGroup = [];
            $fields.each(function () {
                var $f = $(this);
                if ($f.hasClass('sf-field-type-page_break')) {
                    if (currentGroup.length > 0) {
                        steps.push(currentGroup);
                        currentGroup = [];
                    }
                } else {
                    currentGroup.push($f);
                }
            });
            if (currentGroup.length > 0) {
                steps.push(currentGroup);
            }

            if (steps.length > 1) {
                // Sembunyikan semua step selain step pertama
                $.each(steps, function (index, group) {
                    if (index !== 0) {
                        $.each(group, function (i, $el) { $el.hide(); });
                    }
                });

                // Tambahkan Navigasi Tombol Lanjut / Kembali
                var $submitWrapper = $form.find('.sf-submit-wrapper');
                $submitWrapper.find('.sf-submit-btn').hide(); // Sembunyikan tombol submit sampai step terakhir

                var $navHtml = $('<div class="sf-step-nav" style="display:flex; justify-content:space-between; gap:10px; margin-top:20px;">' +
                    '<button type="button" class="sf-btn-prev sf-submit-btn" style="display:none; background:#64748b;">&laquo; Kembali</button>' +
                    '<button type="button" class="sf-btn-next sf-submit-btn" style="margin-left:auto;">Selanjutnya &raquo;</button>' +
                    '</div>');

                $submitWrapper.before($navHtml);

                var updateProgress = function () {
                    var percent = Math.round(((currentStep + 1) / steps.length) * 100);
                    $form.find('.sf-progress-bar-fill').css('width', percent + '%');
                    $form.find('.sf-current-step-num').text((currentStep + 1) + ' dari ' + steps.length);

                    if (currentStep === 0) {
                        $form.find('.sf-btn-prev').hide();
                    } else {
                        $form.find('.sf-btn-prev').show();
                    }

                    if (currentStep === steps.length - 1) {
                        $form.find('.sf-btn-next').hide();
                        $submitWrapper.find('.sf-submit-btn').show();
                    } else {
                        $form.find('.sf-btn-next').show();
                        $submitWrapper.find('.sf-submit-btn').hide();
                    }
                };

                updateProgress();

                $form.find('.sf-btn-next').on('click', function () {
                    // Sembunyikan step saat ini
                    $.each(steps[currentStep], function (i, $el) { $el.hide(); });
                    currentStep++;
                    // Tampilkan step berikutnya
                    $.each(steps[currentStep], function (i, $el) { $el.fadeIn(); });
                    updateProgress();
                });

                $form.find('.sf-btn-prev').on('click', function () {
                    $.each(steps[currentStep], function (i, $el) { $el.hide(); });
                    currentStep--;
                    $.each(steps[currentStep], function (i, $el) { $el.fadeIn(); });
                    updateProgress();
                });
            }
        });

        // Star Rating Handler
        $('.sf-rating-wrapper').each(function () {
            var $wrap = $(this);
            var $stars = $wrap.find('.sf-star');
            var $hidden = $wrap.find('input[type="hidden"]');

            $stars.on('mouseenter', function () {
                var val = $(this).data('value');
                $stars.each(function () {
                    $(this).toggleClass('hover', $(this).data('value') <= val);
                });
            });

            $wrap.on('mouseleave', function () {
                $stars.removeClass('hover');
            });

            $stars.on('click', function () {
                var val = $(this).data('value');
                $hidden.val(val).trigger('change');
                $stars.each(function () {
                    $(this).toggleClass('active', $(this).data('value') <= val);
                });
            });
        });

        // Digital Signature Canvas Handler
        $('.sf-signature-wrapper').each(function () {
            var $wrap = $(this);
            var canvas = $wrap.find('.sf-signature-canvas')[0];
            var $hiddenInput = $wrap.find('.sf-signature-input');
            var $clearBtn = $wrap.find('.sf-signature-clear-btn');

            if (!canvas) return;

            var ctx = canvas.getContext('2d');
            var isDrawing = false;
            ctx.strokeStyle = '#0f172a';
            ctx.lineWidth = 2.5;
            ctx.lineCap = 'round';
            ctx.lineJoin = 'round';

            function getPos(e) {
                var rect = canvas.getBoundingClientRect();
                var clientX = e.clientX || (e.touches && e.touches[0] ? e.touches[0].clientX : 0);
                var clientY = e.clientY || (e.touches && e.touches[0] ? e.touches[0].clientY : 0);
                return {
                    x: clientX - rect.left,
                    y: clientY - rect.top
                };
            }

            function startDraw(e) {
                isDrawing = true;
                var pos = getPos(e);
                ctx.beginPath();
                ctx.moveTo(pos.x, pos.y);
            }

            function draw(e) {
                if (!isDrawing) return;
                e.preventDefault();
                var pos = getPos(e);
                ctx.lineTo(pos.x, pos.y);
                ctx.stroke();
                $hiddenInput.val(canvas.toDataURL('image/png')).trigger('change');
            }

            function stopDraw() {
                isDrawing = false;
            }

            $(canvas).on('mousedown touchstart', startDraw);
            $(canvas).on('mousemove touchmove', draw);
            $(canvas).on('mouseup mouseleave touchend', stopDraw);

            $clearBtn.on('click', function () {
                ctx.clearRect(0, 0, canvas.width, canvas.height);
                $hiddenInput.val('').trigger('change');
            });
        });

        // Submit Handler
        $('.smart-form-element').on('submit', function (e) {
            e.preventDefault();

            var $form = $(this);
            var $submitBtn = $form.find('.sf-submit-btn');
            var $spinner = $form.find('.sf-spinner');
            var $btnText = $form.find('.sf-btn-text');
            var $responseBox = $form.find('.sf-response-message');
            var redirectUrl = $form.data('redirect');

            // Reset status
            $responseBox.hide().removeClass('sf-response-success sf-response-error').empty();
            $submitBtn.prop('disabled', true);
            $spinner.show();

            var formData = new FormData(this);

            $.ajax({
                url: smartFormsObj.ajaxUrl,
                type: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                dataType: 'json',
                success: function (response) {
                    $submitBtn.prop('disabled', false);
                    $spinner.hide();

                    if (response.success) {
                        $responseBox.addClass('sf-response-success').html(response.data.message).fadeIn();
                        
                        // Reset form
                        $form[0].reset();
                        $('.sf-star').removeClass('active');
                        $('.sf-signature-canvas').each(function () {
                            var c = this;
                            var context = c.getContext('2d');
                            context.clearRect(0, 0, c.width, c.height);
                        });

                        // Redirect jika ada URL redirect
                        if (response.data.redirect || redirectUrl) {
                            var targetUrl = response.data.redirect || redirectUrl;
                            setTimeout(function () {
                                window.location.href = targetUrl;
                            }, 1500);
                        }
                    } else {
                        $responseBox.addClass('sf-response-error').html(response.data.message || 'Terjadi kesalahan. Silakan coba lagi.').fadeIn();
                    }
                },
                error: function () {
                    $submitBtn.prop('disabled', false);
                    $spinner.hide();
                    $responseBox.addClass('sf-response-error').html('Gagal menghubungkan ke server. Periksa koneksi Anda.').fadeIn();
                }
            });
        });
    });

})(jQuery);
