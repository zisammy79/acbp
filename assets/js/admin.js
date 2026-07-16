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

        // Scan Existing Content button (async crawl)
        var acbCrawlPoll = null;
        function acbPollCrawl() {
            var $status = $('#acb-scan-existing-status');
            var $progress = $('.acb-scan-progress');
            var $bar = $('.acb-scan-progress-bar');
            $.post(ajaxurl, {
                action: 'acb_scan_existing_content',
                scan_action: 'status',
                nonce: window.acbGapNonce || ''
            }).done(function(response) {
                if (!response.success) {
                    return;
                }
                var s = response.data || {};
                var pct = s.pct || 0;
                $progress.show();
                $bar.css('width', pct + '%').text(pct + '%');
                if (s.state) {
                    $status.show().text('Status: ' + s.state);
                }
                if (s.state === 'complete' || s.state === 'cancelled' || s.state === 'failed') {
                    clearInterval(acbCrawlPoll);
                    acbCrawlPoll = null;
                    $('#acb-scan-existing-btn').prop('disabled', false).text('Scan Now');
                }
            });
        }

        $('#acb-scan-existing-btn').on('click', function() {
            var $btn = $(this);
            var $status = $('#acb-scan-existing-status');
            var $results = $('#acb-scan-existing-results');
            var $progress = $('.acb-scan-progress');
            var $bar = $('.acb-scan-progress-bar');

            $btn.prop('disabled', true).text('Scanning...');
            $status.show().text('Starting scan...');
            $results.empty();
            $progress.show();
            $bar.css('width', '0%').text('0%');

            if (acbCrawlPoll) {
                clearInterval(acbCrawlPoll);
            }

            $.post(ajaxurl, {
                action: 'acb_scan_existing_content',
                scan_action: 'start',
                nonce: window.acbGapNonce || ''
            }).done(function(response) {
                if (response.success) {
                    acbCrawlPoll = setInterval(acbPollCrawl, 3000);
                    acbPollCrawl();
                } else {
                    $btn.prop('disabled', false).text('Scan Now');
                    $status.html('<span style="color:#d63638;">' + (response.data && response.data.message ? response.data.message : 'Scan failed.') + '</span>');
                }
            }).fail(function() {
                $btn.prop('disabled', false).text('Scan Now');
                $status.html('<span style="color:#d63638;">Request failed. Please try again.</span>');
            });
        });

        $('#acb-cancel-scan-btn').on('click', function() {
            var $status = $('#acb-scan-existing-status');
            $.post(ajaxurl, {
                action: 'acb_scan_existing_content',
                scan_action: 'cancel',
                nonce: window.acbGapNonce || ''
            }).done(function() {
                if (acbCrawlPoll) {
                    clearInterval(acbCrawlPoll);
                    acbCrawlPoll = null;
                }
                $('#acb-scan-existing-btn').prop('disabled', false).text('Scan Now');
                $status.show().text('Status: cancelled');
            });
        });

        $('#acb-run-now-btn').on('click', function() {
            var $status = $('#acb-scan-existing-status');
            $.post(ajaxurl, {
                action: 'acb_scan_existing_content',
                scan_action: 'run_now',
                nonce: window.acbGapNonce || ''
            }).done(function() {
                acbPollCrawl();
            }).fail(function() {
                $status.html('<span style="color:#d63638;">Request failed. Please try again.</span>');
            });
        });

        // Scan-driven suggestions (brand/keywords/voice/organization):
        // Apply one field, or all of them.
        function acbApplySuggestion(field, $btn) {
            var $status = $('#acb-suggestions-status');
            $btn.prop('disabled', true);
            return $.post(ajaxurl, {
                action: 'acb_apply_scan_suggestion',
                field: field,
                nonce: window.acbGapNonce || ''
            }).done(function(response) {
                if (response.success) {
                    $status.html('<span style="color:#00a32a;">&#10003; Applied ' + field + '.</span>');
                    $btn.closest('.acb-suggestion-row').css('opacity', '0.6');
                } else {
                    $btn.prop('disabled', false);
                    $status.html('<span style="color:#d63638;">' + (response.data && response.data.message ? response.data.message : 'Apply failed.') + '</span>');
                }
            }).fail(function() {
                $btn.prop('disabled', false);
                $status.html('<span style="color:#d63638;">Request failed. Please try again.</span>');
            });
        }

        $(document).on('click', '.acb-apply-suggestion', function() {
            var $btn = $(this);
            acbApplySuggestion($btn.data('field'), $btn);
        });

        $('#acb-apply-all-suggestions').on('click', function() {
            var $allBtn = $(this).prop('disabled', true);
            var chain = $.Deferred().resolve();
            $('.acb-apply-suggestion:not(:disabled)').each(function() {
                var $btn = $(this);
                chain = chain.then(function() {
                    return acbApplySuggestion($btn.data('field'), $btn);
                });
            });
            chain.always(function() {
                $allBtn.prop('disabled', false);
            });
        });

        // Discovery keyword pills
        if ($('#acb-pill-list').length) {
            var $pillList = $('#acb-pill-list');
            var $hidden = $('#acb-keywords-hidden');
            var $input = $('.acb-pill-input');

            function syncHidden() {
                var keywords = [];
                $pillList.find('.acb-pill').each(function() {
                    keywords.push($(this).data('value'));
                });
                $hidden.val(keywords.join("\n"));
            }

            function addPill(value) {
                var v = $.trim(value.toLowerCase());
                if (!v) return;
                if ($pillList.find('.acb-pill[data-value="' + v.replace(/"/g, '\\"') + '"]').length) return;
                var pill = $('<span class="acb-pill"></span>').text(v).attr('data-value', v);
                var close = $('<button type="button" class="acb-pill-remove">×</button>');
                pill.append(close);
                $pillList.append(pill);
                syncHidden();
            }

            $hidden.val().split(/[\n,]+/).forEach(function(k) { addPill(k); });

            $input.on('keydown', function(e) {
                if (e.key === 'Enter' || e.key === ',') {
                    e.preventDefault();
                    addPill($input.val());
                    $input.val('');
                }
            });

            $pillList.on('click', '.acb-pill-remove', function() {
                $(this).closest('.acb-pill').remove();
                syncHidden();
            });
        }

        // Discovery dashboard metrics loader
        if ($('.acb-metrics-skeleton').length && window.acbDiscoveryNonce) {
            $.post(ajaxurl, {
                action: 'acb_load_dashboard_metrics',
                nonce: window.acbDiscoveryNonce
            }).done(function(r) {
                if (!r.success) return;
                var d = r.data || {};
                var $cards = $('.acb-metric-card');
                $cards.eq(0).find('.acb-metric-value').text((d.readiness || 0) + '%');
                $cards.eq(1).find('.acb-metric-value').text(d.posts_scored || 0);
                $cards.eq(2).find('.acb-metric-value').text(d.posts_with_schema || 0);
                $cards.eq(3).find('.acb-metric-value').text(d.avg_score || 0);
            });
        }

        // Keyword metrics loader
        if ($('.acb-strategy-table').length && window.acbKeywordNonce) {
            var keywords = [];
            $('.acb-strategy-table tbody tr').each(function() {
                var kw = $(this).data('keyword');
                if (kw) keywords.push(kw);
            });
            if (keywords.length) {
                $.post(ajaxurl, {
                    action: 'acb_load_keyword_metrics',
                    nonce: window.acbKeywordNonce,
                    keywords: keywords
                }).done(function(r) {
                    if (!r.success) return;
                    var data = r.data || {};
                    $('.acb-strategy-table tbody tr').each(function() {
                        var kw = $(this).data('keyword');
                        var m = data[kw] || {};
                        $(this).find('.acb-kw-volume').text(m.volume !== null && m.volume !== undefined ? m.volume : '—');
                        $(this).find('.acb-kw-trend').text(m.trend || '—');
                        $(this).find('.acb-kw-competition').text(m.competition || '—');
                    });
                });
            }
        }

        // Mark recommended CTA
        $('.acb-strategy-table').on('click', '.acb-mark-recommended', function() {
            var $btn = $(this);
            var postId = $btn.data('post-id');
            var nonce = $btn.data('nonce');
            var editUrl = $btn.data('edit-url');
            $btn.prop('disabled', true).text('Working...');
            $.post(ajaxurl, {
                action: 'acb_mark_recommended',
                post_id: postId,
                nonce: nonce
            }).done(function(r) {
                if (r.success) {
                    $btn.text('Recommended ✓');
                    if (editUrl) {
                        window.open(editUrl, '_blank');
                    }
                } else {
                    $btn.prop('disabled', false).text('Optimize Existing');
                }
            }).fail(function() {
                $btn.prop('disabled', false).text('Optimize Existing');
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
            var $btn = $(this);
            var text = $btn.data('snippet') || '';
            var originalText = $btn.text();

            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(text);
            } else {
                var $temp = $('<textarea>');
                $('body').append($temp);
                $temp.val(text).select();
                document.execCommand('copy');
                $temp.remove();
            }

            $btn.text('Copied!');
            setTimeout(function() {
                $btn.text(originalText);
            }, 1200);
        });

        // Regenerate promotion pack
        $(document).on('click', '.acb-regenerate-pack', function() {
            var $btn = $(this);
            var $row = $btn.closest('.acb-promotion-row');
            var postId = $row.data('post-id');
            var nonce = $('#acb-promo-nonce').val();

            if (!nonce) {
                alert('Missing nonce.');
                return;
            }

            $btn.prop('disabled', true).text('Queued…');

            $.post(ajaxurl, {
                action: 'acb_regenerate_promotion_pack',
                post_id: postId,
                nonce: nonce
            }).done(function(response) {
                if (response.success) {
                    $row.find('.acb-promotion-status')
                        .removeClass('acb-promotion-status--failed acb-promotion-status--1')
                        .addClass('acb-promotion-status--pending')
                        .text('Pending');
                    $row.find('.acb-promotion-body').html('<div class="acb-promotion-pending"><span class="spinner is-active"></span> Generating promotion pack…</div>');
                } else {
                    $row.find('.acb-promotion-body').html('<div class="acb-promotion-error">Regenerate failed.</div>');
                }
            }).fail(function() {
                $row.find('.acb-promotion-body').html('<div class="acb-promotion-error">Request failed.</div>');
            }).always(function() {
                $btn.prop('disabled', false).text('Regenerate');
            });
        });

        // Generate promotion pack now (Run Now)
        $(document).on('click', '.acb-generate-now', function() {
            var $btn = $(this);
            var $row = $btn.closest('.acb-promotion-row');
            var postId = $row.data('post-id');
            var nonce = $('#acb-promo-nonce').val();

            if (!nonce) {
                alert('Missing nonce.');
                return;
            }

            $btn.prop('disabled', true).text('Generating…');

            $.post(ajaxurl, {
                action: 'acb_generate_promotion_pack_now',
                post_id: postId,
                nonce: nonce
            }).done(function(response) {
                if (response.success && response.data && response.data.status === '1') {
                    window.location.reload();
                } else if (response.success && response.data && response.data.status === 'failed') {
                    $row.find('.acb-promotion-body').html('<div class="acb-promotion-error">Generation failed. Try Regenerate.</div>');
                } else {
                    $row.find('.acb-promotion-body').html('<div class="acb-promotion-error">Generate failed.</div>');
                }
            }).fail(function() {
                $row.find('.acb-promotion-body').html('<div class="acb-promotion-error">Request failed.</div>');
            }).always(function() {
                $btn.prop('disabled', false).text('Generate Now');
            });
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

        // Apply Improvements (Review Queue)
        $('.acb-review-queue').on('click', '.acb-apply-improvements', function() {
            var $btn = $(this);
            var $form = $btn.closest('.acb-improve-form');
            var postId = $form.data('post-id');
            var improvements = $form.find('input[name="improvement[]"]:checked').map(function() {
                return $(this).val();
            }).get();
            var nonce = $form.find('#acb_improve_nonce').val();

            if (!improvements.length) {
                alert('Select at least one improvement.');
                return;
            }

            $btn.prop('disabled', true).text('Applying…');

            $.post(ajaxurl, {
                action: 'acb_apply_improvements',
                post_id: postId,
                improvements: improvements,
                nonce: nonce
            }).done(function(response) {
                if (response.success && response.data && response.data.preview) {
                    $form.find('.acb-improve-notice').text('Applied: ' + response.data.preview).show();
                } else {
                    $form.find('.acb-improve-notice').text('Apply failed.').show();
                }
            }).fail(function() {
                $form.find('.acb-improve-notice').text('Request failed.').show();
            }).always(function() {
                $btn.prop('disabled', false).text('Apply Improvements');
            });
        });

        // Confirm & Proceed (Review Queue)
        $('.acb-review-queue').on('click', '.acb-confirm-proceed', function() {
            var $btn = $(this);
            var $form = $btn.closest('.acb-improve-form');
            var postId = $form.data('post-id');
            var confirmNonce = (window.acbNonces && acbNonces['confirm_' + postId]) ? acbNonces['confirm_' + postId] : '';

            if (!confirm('Publish this post?')) {
                return;
            }

            if (!confirmNonce) {
                alert('Missing nonce.');
                return;
            }

            $btn.prop('disabled', true).text('Publishing…');

            $.post(ajaxurl, {
                action: 'acb_confirm_and_publish',
                post_id: postId,
                nonce: confirmNonce
            }).done(function(response) {
                if (response.success) {
                    $form.find('.acb-improve-notice').text('Published!').show();
                    $form.find('button').prop('disabled', true);
                } else {
                    $form.find('.acb-improve-notice').text('Publish failed.').show();
                }
            }).fail(function() {
                $form.find('.acb-improve-notice').text('Request failed.').show();
            });
        });

    });

})(jQuery);
