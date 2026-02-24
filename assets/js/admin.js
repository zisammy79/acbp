/**
 * Autonomous Content Bot - Admin Scripts
 */

(function($) {
    'use strict';

    $(document).ready(function() {

        // Initialize tooltips for settings
        initTooltips();

        function initTooltips() {
            var tooltipData = {
                'enable_fact_checking': 'Verifies claims in generated content against reliable sources. Adds citation markers and improves accuracy.',
                'enable_internal_linking': 'Automatically adds relevant internal links to other posts on your site. Improves SEO and user navigation.',
                'enable_content_brief': 'Generates a structured outline before writing. Results in more organized, comprehensive articles.',
                'enable_competitor_analysis': 'Analyzes competitor content to identify gaps and opportunities. Helps create more competitive content.',
                'enable_serp_strategy': 'Optimizes content structure for featured snippets and rich results. Improves search visibility.',
                'enable_social_promotion': 'Automatically shares new articles to connected social media accounts after publishing.',
                'enable_analytics': 'Tracks content performance using Google Analytics. Enables data-driven content optimization.',
                'enable_content_refresh': 'Identifies underperforming content and suggests updates. Keeps your content fresh and relevant.',
                'prefer_stock_photos': 'Uses royalty-free photos from Pexels/Unsplash instead of AI-generated images. Faster and more realistic.',
                'dry_run': 'Test mode that runs the pipeline without publishing. Useful for previewing results before going live.',
                'enable_quality_gate': 'Checks content quality before publishing. Articles below threshold are held as drafts for review.'
            };

            $.each(tooltipData, function(fieldId, tooltipText) {
                var $field = $('input[name="acb_settings[' + fieldId + ']"], select[name="acb_settings[' + fieldId + ']"]');
                if ($field.length) {
                    var $label = $field.closest('tr').find('th label, th');
                    if ($label.length && !$label.find('.acb-tooltip-icon').length) {
                        $label.append(
                            '<span class="acb-tooltip-icon">?' +
                            '<span class="acb-tooltip">' + tooltipText + '</span>' +
                            '</span>'
                        );
                    }
                }
            });
        }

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

        // Test Provider (Cockpit)
        $(document).on('click', '.acb-test-provider-btn', function() {
            var $button = $(this);
            var $status = $('#acb-test-provider-status');
            var nonce = $button.data('nonce') || '';
            var ajaxEndpoint = (window.acbAdmin && acbAdmin.ajaxUrl) ? acbAdmin.ajaxUrl : (window.ajaxurl || '');

            $button.prop('disabled', true);
            $status.removeClass('success error').addClass('loading').text('Testing...').show();

            $.ajax({
                url: ajaxEndpoint,
                type: 'POST',
                data: {
                    action: 'acb_test_provider',
                    nonce: nonce
                },
                success: function(response) {
                    $button.prop('disabled', false);
                    if (response && response.success) {
                        $status.removeClass('loading error').addClass('success');
                        var message = (response.data && response.data.message) ? response.data.message : 'Connected.';
                        $status.html('<span style="color:#00a32a;">&#10003; ' + $('<span>').text(message).html() + '</span>');
                    } else {
                        $status.removeClass('loading success').addClass('error');
                        var errorMsg = (response && response.data && response.data.message) ? response.data.message : 'Connection failed.';
                        $status.html('<span style="color:#d63638;">&#10007; ' + $('<span>').text(errorMsg).html() + '</span>');
                    }
                },
                error: function(xhr, status, error) {
                    $button.prop('disabled', false);
                    $status.removeClass('loading success').addClass('error');
                    $status.html('<span style="color:#d63638;">&#10007; ' + $('<span>').text('Request failed. Please try again.').html() + '</span>');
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

        // Scan Existing Content button
        $('#acb-scan-existing-btn').on('click', function() {
            var $btn = $(this);
            var $status = $('#acb-scan-existing-status');
            var $results = $('#acb-scan-existing-results');

            $btn.prop('disabled', true).text('Scanning...');
            $status.show().html('<span class="spinner is-active" style="float: none; margin: 0 5px 0 0;"></span> Analyzing published posts...');
            $results.empty();

            $.post(ajaxurl, {
                action: 'acb_scan_existing_content',
                nonce: window.acbGapNonce || ''
            }, function(response) {
                $btn.prop('disabled', false).text('Scan Now');
                if (response.success && response.data.results) {
                    $status.hide();
                    var hasVolume = false;
                    $.each(response.data.results, function(i, item) {
                        if (item.keyword_volume !== undefined && item.keyword_volume !== null) {
                            hasVolume = true;
                        }
                    });
                    var rows = '';
                    $.each(response.data.results, function(i, item) {
                        var keywords = item.suggested_keywords.length ? item.suggested_keywords.join(', ') : '-';
                        var questions = item.suggested_aeo_questions.length ? '<ul style="margin:2px 0;padding-left:16px;">' + $.map(item.suggested_aeo_questions, function(q) { return '<li>' + $('<span>').text(q).html() + '</li>'; }).join('') + '</ul>' : '-';
                        var volume = hasVolume ? ((item.keyword_volume !== undefined && item.keyword_volume !== null) ? item.keyword_volume.toLocaleString() : '-') : '';
                        var badgeClass = 'acb-priority-badge acb-priority-badge--' + item.priority;
                        // Impact score cell
                        var impact = 0;
                        if (item.keyword_volume !== undefined && item.keyword_volume !== null && item.keyword_volume > 0) {
                            impact = Math.min(100, Math.round(item.keyword_volume / 50));
                        } else {
                            var impactMap = { 'high': 80, 'medium': 50, 'low': 20 };
                            impact = impactMap[item.priority] || 30;
                        }
                        var impactColor = impact >= 70 ? '#00a32a' : (impact >= 40 ? '#dba617' : '#d63638');
                        // Per-page AEO score
                        var aeoScore = (item.aeo_score !== undefined && item.aeo_score !== null) ? item.aeo_score : '';
                        var scoreColor = aeoScore !== '' ? (aeoScore >= 70 ? '#00a32a' : (aeoScore >= 40 ? '#dba617' : '#d63638')) : '#50575e';
                        rows += '<tr>' +
                            '<td><strong>' + $('<span>').text(item.post_title).html() + '</strong></td>' +
                            '<td>' + $('<span>').text(keywords).html() + '</td>' +
                            (hasVolume ? '<td>' + volume + '</td>' : '') +
                            '<td>' + questions + '</td>' +
                            '<td><span class="' + badgeClass + '">' + item.priority.charAt(0).toUpperCase() + item.priority.slice(1) + '</span></td>' +
                            '<td><span style="color:' + impactColor + ';font-weight:500;" title="Based on search volume, competition, and priority.">' + impact + '</span></td>' +
                            '<td><span style="color:' + scoreColor + ';font-weight:500;" title="Per-page AEO readiness score.">' + (aeoScore !== '' ? aeoScore : '-') + '</span></td>' +
                            '</tr>';
                    });
                    if (rows) {
                        var header = '<thead><tr><th>Post</th><th>Suggested Keywords</th>';
                        if (hasVolume) {
                            header += '<th>Volume</th>';
                        }
                        header += '<th>AEO Questions</th><th>Priority</th><th>Impact</th><th>Score</th></tr></thead>';
                        $results.html(
                            '<table class="wp-list-table widefat striped">' +
                            header +
                            '<tbody>' + rows + '</tbody></table>'
                        );
                        $results.append('<p style="margin-top:12px;"><a href="' + acbAdmin.plannerUrl + '" class="button button-primary">Plan These Topics →</a></p>');
                    } else {
                        $results.html('<p>No improvement opportunities found.</p>');
                    }
                } else {
                    $status.html('<span style="color:#d63638;">' + (response.data && response.data.message ? response.data.message : 'Scan failed.') + '</span>');
                }
            }).fail(function() {
                $btn.prop('disabled', false).text('Scan Now');
                $status.html('<span style="color:#d63638;">Request failed. Please try again.</span>');
            });
        });

        // Competitor Gap Analysis button
        $('#acb-run-gap-analysis').on('click', function() {
            var $btn = $(this);
            var url = $('#acb-gap-url').val().trim();
            var $status = $('#acb-gap-analysis-status');
            var $results = $('#acb-gap-analysis-results');

            if (!url) {
                alert('Please enter a competitor URL.');
                return;
            }

            $btn.prop('disabled', true).text('Analyzing...');
            $status.show().html('<span class="spinner is-active" style="float: none; margin: 0 5px 0 0;"></span> Analyzing competitor content...');
            $results.empty();

            $.post(ajaxurl, {
                action: 'acb_gap_analysis',
                nonce: window.acbCockpitNonce || '',
                url: url
            }, function(response) {
                $btn.prop('disabled', false).text('Analyze');
                if (response.success) {
                    $status.hide();
                    var html = '';
                    if (response.data.topics && response.data.topics.length) {
                        html += '<h4>Topics Found</h4><ul>';
                        $.each(response.data.topics, function(i, topic) {
                            html += '<li>' + $('<span>').text(topic).html() + '</li>';
                        });
                        html += '</ul>';
                    }
                    if (response.data.keywords && response.data.keywords.length) {
                        html += '<h4>Keywords</h4><p>' + $.map(response.data.keywords, function(kw) {
                            return '<span style="background:#f0f0f1;padding:2px 8px;border-radius:3px;font-size:12px;margin:2px;display:inline-block;">' + $('<span>').text(kw).html() + '</span>';
                        }).join(' ') + '</p>';
                    }
                    if (html) {
                        html += '<p style="margin-top:12px;"><a href="' + acbAdmin.plannerUrl + '" class="button button-primary">Add to Planner →</a></p>';
                    }
                    $results.html(html || '<p>No gaps identified.</p>');
                } else {
                    $status.html('<span style="color:#d63638;">' + (response.data && response.data.message ? response.data.message : 'Analysis failed.') + '</span>');
                }
            }).fail(function() {
                $btn.prop('disabled', false).text('Analyze');
                $status.html('<span style="color:#d63638;">Request failed. Please try again.</span>');
            });
        });

        // Auto-scan when first_scan=1 is present
        if (window.location.search.indexOf('first_scan=1') !== -1) {
            if ($('#acb-scan-existing-btn').length) {
                $('#acb-scan-existing-btn').trigger('click');
            }
        }

        // Generate promotion snippets
        $('#acb-generate-snippets-btn').on('click', function() {
            var $btn = $(this);
            var $results = $('#acb-promotion-preview-results');
            var postId = $('#acb-promotion-post-id').val();
            var nonce = $('#acb-promotion-preview-nonce').val();

            $btn.prop('disabled', true).text('Generating...');
            $results.html('<span class="spinner is-active" style="float:none; margin:0 5px 0 0;"></span> Generating snippets...');

            $.post(ajaxurl, {
                action: 'acb_preview_promotion_snippets',
                nonce: nonce,
                post_id: postId
            }, function(response) {
                $btn.prop('disabled', false).text('Generate Promotion Snippets');
                if (response.success && response.data && response.data.snippets) {
                    var snippets = response.data.snippets;
                    var html = '';
                    $.each(snippets, function(platform, snippet) {
                        var text = (snippet && snippet.text) ? snippet.text : snippet;
                        var count = text ? text.length : 0;
                        html += '<div style="border:1px solid #dcdcde; padding:10px; border-radius:4px; margin-bottom:10px;">';
                        html += '<strong>' + $('<span>').text(platform).html() + '</strong>';
                        html += '<p style="margin:6px 0;">' + $('<span>').text(text || '').html() + '</p>';
                        html += '<div style="font-size:12px; color:#50575e;">' + count + ' chars</div>';
                        html += '<button type="button" class="button button-small acb-copy-snippet" data-snippet="' + $('<span>').text(text || '').html() + '">Copy</button>';
                        html += '</div>';
                    });
                    if (acbAdmin.socialEnabled) {
                        html += '<button type="button" class="button button-primary" id="acb-manual-promote-btn">Send to Social Media</button>';
                    } else {
                        html += '<div style="margin-top:12px; padding:10px; background:#f0f6fc; border:1px solid #c3c4c7; border-radius:4px;">';
                        html += '<strong>Promotion Pack</strong>';
                        html += '<p style="margin:4px 0 0; color:#50575e;">Copy these snippets for manual posting. Enable social promotion in Settings to send directly.</p>';
                        html += '</div>';
                    }
                    $results.html(html);
                } else {
                    $results.html('<span style="color:#d63638;">' + (response.data && response.data.message ? response.data.message : 'Snippet generation failed.') + '</span>');
                }
            }).fail(function() {
                $btn.prop('disabled', false).text('Generate Promotion Snippets');
                $results.html('<span style="color:#d63638;">Request failed. Please try again.</span>');
            });
        });

        // Copy snippet handler
        $(document).on('click', '.acb-copy-snippet', function() {
            var text = $(this).data('snippet') || '';
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(text);
            } else {
                var $temp = $('<textarea>');
                $('body').append($temp);
                $temp.val(text).select();
                document.execCommand('copy');
                $temp.remove();
            }
        });

        // Manual promote handler
        $(document).on('click', '#acb-manual-promote-btn', function() {
            var $btn = $(this);
            var $results = $('#acb-promotion-preview-results');
            var postId = $('#acb-promotion-post-id').val();
            var nonce = $('#acb-promotion-preview-nonce').val();

            $btn.prop('disabled', true).text('Sending...');
            $.post(ajaxurl, {
                action: 'acb_manual_promote',
                nonce: nonce,
                post_id: postId
            }, function(response) {
                $btn.prop('disabled', false).text('Send to Social Media');
                if (response.success) {
                    $results.append('<div style="margin-top:10px; color:#00a32a;">Promotion sent successfully.</div>');
                } else {
                    $results.append('<div style="margin-top:10px; color:#d63638;">' + (response.data && response.data.message ? response.data.message : 'Promotion failed.') + '</div>');
                }
            }).fail(function() {
                $btn.prop('disabled', false).text('Send to Social Media');
                $results.append('<div style="margin-top:10px; color:#d63638;">Request failed. Please try again.</div>');
            });
        });

    });

})(jQuery);
