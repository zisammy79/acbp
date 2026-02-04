/**
 * Autonomous Content Bot - Admin Scripts
 */

(function($) {
    'use strict';

    $(document).ready(function() {

        // Tab navigation
        $('.acb-tab-link').on('click', function(e) {
            e.preventDefault();
            var tab = $(this).data('tab');

            $('.acb-tab-link').removeClass('active');
            $(this).addClass('active');

            $('.acb-tab-content').removeClass('active');
            $('#acb-tab-' + tab).addClass('active');

            // Save active tab to localStorage
            if (window.localStorage) {
                localStorage.setItem('acb_active_tab', tab);
            }
        });

        // Restore active tab from localStorage
        if (window.localStorage) {
            var savedTab = localStorage.getItem('acb_active_tab');
            if (savedTab && $('.acb-tab-link[data-tab="' + savedTab + '"]').length) {
                $('.acb-tab-link[data-tab="' + savedTab + '"]').trigger('click');
            }
        }

        // Toggle API key visibility
        $('.acb-toggle-visibility').on('click', function() {
            var $button = $(this);
            var $input = $button.prev('.acb-api-key');

            if ($input.attr('type') === 'password') {
                $input.attr('type', 'text');
                $button.text('Hide');
            } else {
                $input.attr('type', 'password');
                $button.text('Show');
            }
        });

        // Manual run with real-time status polling
        var statusPollInterval = null;

        function pollRunStatus($status) {
            $.ajax({
                url: acbAdmin.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'acb_get_run_status',
                    nonce: acbAdmin.nonce
                },
                success: function(response) {
                    if (response.success && response.data && response.data.message) {
                        var statusClass = 'loading';
                        if (response.data.status === 'complete') {
                            statusClass = 'success';
                        } else if (response.data.status === 'error') {
                            statusClass = 'error';
                        }
                        $status.removeClass('loading success error').addClass(statusClass).text(response.data.message);
                    }
                }
            });
        }

        function stopStatusPolling() {
            if (statusPollInterval) {
                clearInterval(statusPollInterval);
                statusPollInterval = null;
            }
        }

        $('#acb-manual-run').on('click', function() {
            var $button = $(this);
            var $status = $('#acb-run-status');

            if (!confirm(acbAdmin.strings.confirm)) {
                return;
            }

            $button.prop('disabled', true);
            $status.removeClass('success error').addClass('loading').text(acbAdmin.strings.running).show();

            // Start polling for status updates every 3 seconds
            stopStatusPolling();
            statusPollInterval = setInterval(function() {
                pollRunStatus($status);
            }, 3000);

            $.ajax({
                url: acbAdmin.ajaxUrl,
                type: 'POST',
                timeout: 300000, // 5 minutes for multi-step generation pipeline
                data: {
                    action: 'acb_manual_run',
                    nonce: acbAdmin.nonce
                },
                success: function(response) {
                    stopStatusPolling();
                    $button.prop('disabled', false);

                    if (response.success) {
                        $status.removeClass('loading error').addClass('success');
                        var message = acbAdmin.strings.success;
                        if (response.data && response.data.message) {
                            message = response.data.message;
                        }
                        if (response.data && response.data.post_id) {
                            message += ' <a href="' + acbAdmin.adminUrl + 'post.php?post=' + response.data.post_id + '&action=edit" target="_blank">Edit Post</a>';
                        }
                        $status.html(message);
                    } else {
                        $status.removeClass('loading success').addClass('error');
                        var errorMsg = acbAdmin.strings.error;
                        if (response.data && response.data.message) {
                            errorMsg = response.data.message;
                        }
                        $status.text(errorMsg);
                    }
                },
                error: function(xhr, status, error) {
                    stopStatusPolling();
                    $button.prop('disabled', false);
                    $status.removeClass('loading success').addClass('error').text(acbAdmin.strings.error + ': ' + error);
                }
            });
        });

        // Test connection
        $('#acb-test-connection').on('click', function() {
            var $button = $(this);
            var $status = $('#acb-connection-status');

            $button.prop('disabled', true);
            $status.removeClass('success error').addClass('loading').text('Testing...').show();

            $.ajax({
                url: acbAdmin.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'acb_test_connection',
                    nonce: acbAdmin.nonce
                },
                success: function(response) {
                    $button.prop('disabled', false);

                    if (response.success) {
                        $status.removeClass('loading error').addClass('success');
                        var message = 'Connection successful!';
                        if (response.data && response.data.message) {
                            message = response.data.message;
                        }
                        $status.text(message);
                    } else {
                        $status.removeClass('loading success').addClass('error');
                        var errorMsg = 'Connection failed';
                        if (response.data && response.data.message) {
                            errorMsg = response.data.message;
                        }
                        $status.text(errorMsg);
                    }
                },
                error: function(xhr, status, error) {
                    $button.prop('disabled', false);
                    $status.removeClass('loading success').addClass('error').text('Connection failed: ' + error);
                }
            });
        });

        // Debug test
        $('#acb-debug-test').on('click', function() {
            var $button = $(this);
            var $status = $('#acb-debug-status');

            $button.prop('disabled', true);
            $status.removeClass('success error').addClass('loading').text('Running diagnostics...').show();

            $.ajax({
                url: acbAdmin.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'acb_debug_test',
                    nonce: acbAdmin.nonce
                },
                success: function(response) {
                    $button.prop('disabled', false);

                    if (response.success) {
                        $status.removeClass('loading error').addClass('success');
                        $status.html('<pre style="white-space:pre-wrap;margin:0;font-size:12px;">' + $('<div>').text(response.data.message).html() + '</pre>');
                    } else {
                        $status.removeClass('loading success').addClass('error');
                        var errorMsg = 'Debug test failed';
                        if (response.data && response.data.message) {
                            errorMsg = response.data.message;
                        }
                        $status.text(errorMsg);
                    }
                },
                error: function(xhr, status, error) {
                    $button.prop('disabled', false);
                    $status.removeClass('loading success').addClass('error').text('Debug test failed: ' + error);
                }
            });
        });

        // Provider change - update model options
        $('#llm_provider').on('change', function() {
            var provider = $(this).val();
            updateModelOptions(provider);
        });

        function updateModelOptions(provider) {
            var powerModels = {
                'openai': {
                    'gpt-4.1': 'GPT-4.1',
                    'gpt-4o': 'GPT-4o',
                    'o3': 'o3 (Reasoning)',
                    'o4-mini': 'o4-mini (Reasoning)',
                    'gpt-4-turbo': 'GPT-4 Turbo'
                },
                'anthropic': {
                    'claude-opus-4-20250514': 'Claude Opus 4',
                    'claude-sonnet-4-20250514': 'Claude Sonnet 4',
                    'claude-3-5-sonnet-20241022': 'Claude 3.5 Sonnet'
                },
                'google': {
                    'gemini-2.5-pro': 'Gemini 2.5 Pro',
                    'gemini-2.5-flash': 'Gemini 2.5 Flash',
                    'gemini-2.0-pro': 'Gemini 2.0 Pro'
                }
            };

            var speedModels = {
                'openai': {
                    'gpt-4.1-mini': 'GPT-4.1 Mini',
                    'gpt-4.1-nano': 'GPT-4.1 Nano',
                    'gpt-4o-mini': 'GPT-4o Mini'
                },
                'anthropic': {
                    'claude-3-5-haiku-20241022': 'Claude 3.5 Haiku'
                },
                'google': {
                    'gemini-2.0-flash': 'Gemini 2.0 Flash',
                    'gemini-2.0-flash-lite': 'Gemini 2.0 Flash Lite'
                }
            };

            // Update power model select
            var $powerSelect = $('#power_model');
            $powerSelect.empty();
            $.each(powerModels[provider] || {}, function(value, label) {
                $powerSelect.append($('<option></option>').attr('value', value).text(label));
            });

            // Update speed model select
            var $speedSelect = $('#speed_model');
            $speedSelect.empty();
            $.each(speedModels[provider] || {}, function(value, label) {
                $speedSelect.append($('<option></option>').attr('value', value).text(label));
            });
        }

    });

})(jQuery);
