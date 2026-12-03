var ecn = ecn || {};

(function($) {
    $.fn.insertAtCaret = function(text) {
        return this.each(function() {
            if (document.selection && this.tagName == 'TEXTAREA') {
                //IE textarea support
                this.focus();
                sel = document.selection.createRange();
                sel.text = text;
                this.focus();
            } else if (this.selectionStart || this.selectionStart == '0') {
                //MOZILLA/NETSCAPE support
                startPos = this.selectionStart;
                endPos = this.selectionEnd;
                scrollTop = this.scrollTop;
                this.value = this.value.substring(0, startPos) + text + this.value.substring(endPos, this.value.length);
                this.focus();
                this.selectionStart = startPos + text.length;
                this.selectionEnd = startPos + text.length;
                this.scrollTop = scrollTop;
            } else {
                // IE input[type=text] and other browsers
                this.value += text;
                this.focus();
                this.value = this.value;    // forces cursor to end
            }
        });
    };

    ecn.AdminView = Backbone.View.extend({
        el: '#ecn-admin',

        initialize: function() {
            this.$('.result').hide();
            this.$('.loading').hide();
            var self = this;
            $(document).ajaxStart(function() {
                self.$('#fetch_events').attr('disabled', 'disabled').addClass('disabled');
                self.$('.spinner').addClass('is-active');
            });
            $(document).ajaxStop(function() {
                self.$('#fetch_events').removeAttr('disabled').removeClass('disabled');
                self.$('.spinner').removeClass('is-active');
            });
            this.changeDesign();
        },

        events: {
            'click #fetch_events': 'fetchEvents',
            'click #insert_placeholder': 'insertPlaceholder',
            'change select[name="event_calendar"]': 'pluginChanged',
            'click #ecn_copy_html': 'copyHTML',
            'click #ecn_copy_formatted': 'copyFormatted',
            'click #ecn_suggested_range': 'useSuggestedRange',
            'click .nav-tab': 'selectNavTab',
            'change input[name="design"]': 'changeDesign'
        },

        changeDesign: function() {
            if ($('input[name="design"]:checked').val() == 'custom') {
                this.$('.format_editor').show();
            } else {
                this.$('.format_editor').hide();
            }
        },

        showCopied: function(button) {
            var $button = $(button), label = $button.data('label') || $button.text();
            $button.data('label', label).text($button.data('copied'));
            setTimeout(function() { $button.text(label); }, 1500);
        },

        copyHTML: function(event) {
            var self = this, html = this.$('#output_html').val();
            var fallback = function() {
                self.selectTab('results_html_tab');
                self.$('#output_html').focus().select();
                if (document.execCommand('copy')) {
                    self.showCopied(event.currentTarget);
                } else {
                    $(event.currentTarget).text(ecn_admin.press_to_copy);
                }
            };
            if (navigator.clipboard && window.isSecureContext) {
                navigator.clipboard.writeText(html).then(function() { self.showCopied(event.currentTarget); }, fallback);
            } else {
                fallback();
            }
        },

        copyFormatted: function(event) {
            var self = this, html = this.$('#output_html').val();
            var fallback = function() {
                self.selectTab('results_tab');
                var range = document.createRange(), selection = window.getSelection();
                range.selectNodeContents(self.$('#output')[0]);
                selection.removeAllRanges();
                selection.addRange(range);
                if (document.execCommand('copy')) {
                    self.showCopied(event.currentTarget);
                    selection.removeAllRanges();
                } else {
                    $(event.currentTarget).text(ecn_admin.press_to_copy);
                }
            };
            if (navigator.clipboard && window.isSecureContext && window.ClipboardItem) {
                navigator.clipboard.write([new ClipboardItem({
                    'text/html': new Blob([html], { type: 'text/html' }),
                    'text/plain': new Blob([this.$('#output').text()], { type: 'text/plain' })
                })]).then(function() { self.showCopied(event.currentTarget); }, fallback);
            } else {
                fallback();
            }
        },

        showMessage: function(type, text, suggestion) {
            var $message = this.$('#ecn_message');
            $message.removeClass('notice-error notice-warning notice-info').addClass('notice-' + type);
            $message.find('.ecn-message-text').text(text);
            if (suggestion && this.$('#events_future_in_days option[value="' + suggestion.days + '"]').length) {
                this.$('#ecn_suggested_range').text(suggestion.label).data('days', suggestion.days);
                $message.find('.ecn-message-action').show();
            } else {
                $message.find('.ecn-message-action').hide();
            }
            $message.show();
        },

        hideMessage: function() {
            this.$('#ecn_message').hide();
        },

        useSuggestedRange: function(event) {
            this.$('#events_future_in_days').val($(event.currentTarget).data('days'));
            this.$('#fetch_events').trigger('click');
        },

        clearResults: function() {
            this.hideMessage();
            this.$('.result').hide();
            this.$('#output_html').val('');
            this.$('#output').html('');
        },

        pluginChanged: function(event) {
            this.clearResults();
            this.fetchAllowedTags(event);
            this.fetchOtherPluginOptions(event);
        },

        fetchOtherPluginOptions: function(event) {
            var self = this;
            self.$('#additional_filters').html('');
            $.get(ajaxurl, {
                    action: 'fetch_other_plugin_options',
                    nonce: self.$('#wp_ecn_admin_nonce').val(),
                    event_calendar: $(event.currentTarget).val()
                }, function(data) {
                    self.$('#additional_filters').html(data);
                }
            );
        },

        fetchAllowedTags: function(event) {
            var self = this;
            self.$('#placeholder').empty();

            $.ajax({
                type: 'POST',
                url: ajaxurl,
                dataType: 'json',
                data: {
                    action: 'fetch_allowed_tags',
                    nonce: self.$('#wp_ecn_admin_nonce').val(),
                    event_calendar: $(event.currentTarget).val()
                },
                success: function(result) {
                    _.each(result.result, function(text, value) {
                        $('<option />', {
                            val: value,
                            text: text
                        }).appendTo(self.$('#placeholder'));
                    });
                },
                error: function(v, msg) {
                    alert(msg);
                }
            })
        },

        insertPlaceholder: function(event) {
            event.preventDefault();
            var placeholder = this.$('#placeholder').val();
            if ($('#wp-format-wrap').hasClass('html-active'))
                this.$('textarea[name="format"]').insertAtCaret( '{' + placeholder + '}' );
            else
                tinymce.activeEditor.execCommand('mceInsertContent', false, '{' + placeholder + '}')
        },

        selectTab: function(tab) {
            tab = tab.replace('_tab', '');
            this.$('.nav-tab').removeClass('nav-tab-active');
            this.$('#' + tab + '_tab').addClass('nav-tab-active');
            this.$('.tab_container').hide();
            this.$('#' + tab).show();
        },

        hideResults: function() {
            this.$('.result').hide();
        },
        
        selectNavTab: function(event) {
            this.selectTab($(event.currentTarget).attr('id'));
        },

        fetchEvents: function(event) {
            var self = this;
            event.preventDefault();

            // Force updating the textareas
            if (typeof tinyMCE !== 'undefined') {
                tinyMCE.triggerSave();
            }

            self.hideResults();
            self.hideMessage();
            self.selectTab('results_tab');
            $.ajax({
                type: 'POST',
                url: ajaxurl,
                dataType: 'json',
                data: {
                    action: 'fetch_events',
                    nonce: self.$('#wp_ecn_admin_nonce').val(),
                    data: $('#ecn-admin form').serialize()
                },
                success: function(result) {
                    if (!result || result.error) {
                        self.showMessage('error', (result && result.message) || ecn_admin.unknown_error);
                        return;
                    }
                    if (result.empty) {
                        self.showMessage('warning', result.message, result.suggested_days ? { days: result.suggested_days, label: result.suggested_label } : null);
                        return;
                    }
                    self.$('.result').show();
                    self.$('#output_html').val(result.result);
                    self.$('#output').html(result.result);
                },
                error: function(xhr, status, error) {
                    var detail = (xhr.responseText || '').replace(/<(script|style)[\s\S]*?<\/\1>/gi, ' ').replace(/<[^>]*>/g, ' ').replace(/\s+/g, ' ').trim().substring(0, 300);
                    self.showMessage('error', ecn_admin.request_failed.replace('%s', (xhr.status || status) + (error ? ' ' + error : '')) + (detail ? ' ' + detail : ''));
                }
            });
        }
    });

    $(document).ready(function() {
        ecn.adminView = new ecn.AdminView();
    });
})(jQuery);