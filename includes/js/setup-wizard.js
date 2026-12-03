/* global jQuery, ajaxurl, ecn_setup */
(function($) {
    var $form = $('#ecn-setup-form');
    if (!$form.length) {
        return;
    }
    var state = { step: 1, html: '', text: '', request: null };
    var $next = $form.find('.ecn-setup-next');
    var nextLabel = $next.text();

    function selectedTool() {
        return $form.find('input[name="email_tool"]:checked').val() || 'other';
    }

    function showStep(step) {
        state.step = step;
        $form.find('.ecn-setup-step').each(function() {
            this.hidden = +$(this).data('step') !== step;
        });
        $('.ecn-setup-steps li').each(function() {
            var number = +$(this).data('step');
            $(this).toggleClass('current', number === step).toggleClass('done', number < step);
            if (number === step) {
                $(this).attr('aria-current', 'step');
            } else {
                $(this).removeAttr('aria-current');
            }
        });
        $form.find('.ecn-setup-back')[0].hidden = step === 1;
        $form.find('.ecn-setup-skip')[0].hidden = step !== 1;
        $next[0].hidden = step === 4;
        $form.find('.ecn-setup-finish')[0].hidden = step !== 4;
        $next.text(step === 3 ? $next.data('finish-label') || nextLabel : nextLabel);

        if (step === 2) {
            preview();
        }
        if (step === 4) {
            finish();
        }
        $form.find('.ecn-setup-step:not([hidden]) h2').attr('tabindex', '-1').trigger('focus');
        $(document).trigger('ecn-setup-step', [step, selectedTool()]);
    }

    function showMessage(type, text, suggestion) {
        var $message = $form.find('.ecn-setup-message');
        $message.removeClass('notice-error notice-warning').addClass('notice-' + type);
        $message.find('.ecn-setup-message-text').text(text);
        $message.find('.ecn-setup-message-action')[0].hidden = !suggestion;
        if (suggestion) {
            $message.find('.ecn-setup-suggested').text(suggestion.label).data(suggestion);
        }
        $message[0].hidden = false;
    }

    function preview() {
        var $preview = $form.find('.ecn-setup-preview');
        $form.find('.ecn-setup-message')[0].hidden = true;
        $preview[0].hidden = false;
        $preview.html('<span class="spinner is-active"></span>');
        if (state.request) {
            state.request.abort();
        }
        state.request = $.post(ajaxurl, { action: 'ecn_setup_preview', nonce: ecn_setup.nonce, data: $form.serialize() })
            .done(function(result) {
                if (!result || result.error) {
                    $preview.empty();
                    showMessage('error', (result && result.message) || '');
                    return;
                }
                state.html = result.result;
                $preview.html(result.result);
                state.text = $preview.text();
                if (result.empty) {
                    $preview[0].hidden = true;
                    showMessage('warning', result.message, result.suggested_days ? { days: result.suggested_days, label: result.suggested_label } : null);
                }
            })
            .fail(function(xhr, status, error) {
                if (status === 'abort') {
                    return;
                }
                $preview.empty();
                showMessage('error', ecn_setup.request_failed.replace('%s', (xhr.status || status) + (error ? ' ' + error : '')));
            });
    }

    function finish() {
        var tool = selectedTool();
        $form.find('.ecn-setup-tip, .ecn-setup-pro').each(function() {
            this.hidden = $(this).data('tool') !== tool;
        });
        $form.find('.ecn-setup-done-output').html(state.html);
        $form.find('.ecn-setup-done-html').val(state.html);
        $.post(ajaxurl, { action: 'ecn_setup_save', nonce: ecn_setup.nonce, data: $form.serialize() });
    }

    function copied(button) {
        var $button = $(button), label = $button.data('label') || $button.text();
        $button.data('label', label).text(ecn_setup.copied);
        setTimeout(function() { $button.text(label); }, 1500);
    }

    function copyFallback(button, formatted) {
        var selection = window.getSelection(), range = document.createRange();
        var node = formatted ? $form.find('.ecn-setup-done-output')[0] : $form.find('.ecn-setup-done-html')[0];
        if (formatted) {
            node.hidden = false;
            range.selectNodeContents(node);
            selection.removeAllRanges();
            selection.addRange(range);
        } else {
            node.select();
        }
        if (document.execCommand('copy')) {
            copied(button);
            if (formatted) {
                selection.removeAllRanges();
                node.hidden = true;
            }
        } else {
            $(button).text(ecn_setup.press_to_copy);
        }
    }

    $form.on('click', '.ecn-setup-copy', function() {
        var button = this, formatted = $(button).data('copy') === 'formatted';
        if (!navigator.clipboard || !window.isSecureContext || (formatted && !window.ClipboardItem)) {
            copyFallback(button, formatted);
            return;
        }
        var write = formatted
            ? navigator.clipboard.write([new ClipboardItem({
                'text/html': new Blob([state.html], { type: 'text/html' }),
                'text/plain': new Blob([state.text], { type: 'text/plain' })
            })])
            : navigator.clipboard.writeText(state.html);
        write.then(function() { copied(button); }, function() { copyFallback(button, formatted); });
    });

    $form.on('change', 'input[name="design"], select[name="events_future_in_days"]', preview);

    $form.on('click', '.ecn-setup-suggested', function() {
        var days = $(this).data('days'), $range = $form.find('select[name="events_future_in_days"]');
        if (!$range.find('option[value="' + days + '"]').length) {
            $('<option>').val(days).text($(this).data('label')).appendTo($range);
        }
        $range.val(days);
        preview();
    });

    $next.on('click', function() {
        if (state.step < 4) {
            showStep(state.step + 1);
        }
    });

    $form.on('click', '.ecn-setup-back', function() {
        showStep(state.step - 1);
    });

    $('.ecn-setup-steps').on('click', 'li.done', function() {
        showStep(+$(this).data('step'));
    });

    $form.on('submit', function(event) {
        event.preventDefault();
    });

    showStep(1);
})(jQuery);
