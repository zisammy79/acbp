// AEO Admin Scripts
(function($) {
    'use strict';

    $(function() {
        // FAQ elements
        var $faqListContainer = $('#acb-faq-list-container');
        var $faqJsonInput = $('#acb_faq_items_json');
        var $generateFaqBtn = $('#acb-generate-faq-btn');
        var $addFaqBtn = $('#acb-add-faq-btn');
        var $faqStatus = $('#acb-faq-status');
        var $spinner = $generateFaqBtn.siblings('.spinner');

        // TL;DR elements
        var $tldrTextarea = $('#acb_tldr');
        var $generateTldrBtn = $('#acb-generate-tldr-btn');
        var $tldrSpinner = $('#acb-tldr-spinner');
        var $tldrWordCount = $('#acb-tldr-word-count');
        var $tldrStatus = $('#acb-tldr-status');

        // TL;DR word count update
        function updateTldrWordCount() {
            if (!$tldrTextarea.length) return;
            var text = $tldrTextarea.val().trim();
            var wordCount = text ? text.split(/\s+/).length : 0;
            var isGoodRange = wordCount >= 40 && wordCount <= 70;
            var countText = (acbAeoFaq.i18n.word_count || 'Word count:') + ' ' + wordCount;
            if (wordCount > 0 && !isGoodRange) {
                countText += ' <span style="font-size: 11px;">(aim for 40-70 words)</span>';
            }
            $tldrWordCount.html(countText).css('color', isGoodRange ? '#00a32a' : '#d63638');
        }

        // Update word count on input
        $tldrTextarea.on('input', updateTldrWordCount);

        // Generate TL;DR with AI
        $generateTldrBtn.on('click', function() {
            var post_id = acbAeoFaq.post_id;
            if (!post_id) {
                alert('Post ID not found.');
                return;
            }

            $generateTldrBtn.prop('disabled', true);
            $tldrSpinner.addClass('is-active');
            $tldrStatus.removeClass('notice notice-error notice-success').text('Generating TL;DR...');

            $.ajax({
                url: acbAeoFaq.ajax_url,
                type: 'POST',
                data: {
                    action: 'acb_aeo_generate_tldr',
                    nonce: acbAeoFaq.nonce,
                    post_id: post_id
                },
                success: function(response) {
                    $generateTldrBtn.prop('disabled', false);
                    $tldrSpinner.removeClass('is-active');
                    if (response.success) {
                        $tldrTextarea.val(response.data.tldr);
                        updateTldrWordCount();
                        $tldrStatus.addClass('notice notice-success').text(acbAeoFaq.i18n.tldr_generated || 'TL;DR generated successfully.');
                        setTimeout(function() { $tldrStatus.fadeOut(); }, 3000);
                    } else {
                        $tldrStatus.addClass('notice notice-error').text((acbAeoFaq.i18n.tldr_error || 'Failed to generate TL;DR.') + ' ' + (response.data || ''));
                    }
                },
                error: function(xhr, status, error) {
                    $generateTldrBtn.prop('disabled', false);
                    $tldrSpinner.removeClass('is-active');
                    $tldrStatus.addClass('notice notice-error').text('AJAX Error: ' + error);
                }
            });
        });

        // Initial render of FAQs
        renderFaqList();

        // Load FAQ Set into editor
        $('#acb-load-faq-set-btn').on('click', function() {
            var setId = $('#acb_faq_set_select').val();
            if (!setId) {
                alert(acbAeoFaq.i18n.select_set || 'Please select an FAQ set first.');
                return;
            }
            var faqSets = acbAeoFaq.faq_sets || {};
            if (faqSets[setId] && faqSets[setId].items) {
                $faqJsonInput.val(JSON.stringify(faqSets[setId].items));
                renderFaqList();
                $faqStatus.addClass('notice notice-success').text(acbAeoFaq.i18n.set_loaded || 'FAQ set loaded into editor.');
                setTimeout(function() { $faqStatus.fadeOut(); }, 3000);
            }
        });

        // Handle Generate FAQs button click
        $generateFaqBtn.on('click', function() {
            var post_id = acbAeoFaq.post_id;
            if (!post_id) {
                alert('Post ID not found.');
                return;
            }

            if (!confirm('This will use AI to generate FAQs based on your post content. Do you want to proceed?')) {
                return;
            }

            $generateFaqBtn.prop('disabled', true);
            $spinner.addClass('is-active');
            $faqStatus.removeClass('notice notice-error notice-success').text('Generating FAQs...');

            $.ajax({
                url: acbAeoFaq.ajax_url,
                type: 'POST',
                data: {
                    action: 'acb_aeo_generate_faq',
                    nonce: acbAeoFaq.nonce,
                    post_id: post_id
                },
                success: function(response) {
                    $generateFaqBtn.prop('disabled', false);
                    $spinner.removeClass('is-active');
                    if (response.success) {
                        $faqStatus.addClass('notice notice-success').text('FAQs generated successfully!');
                        var currentFaqs;
                        try {
                            currentFaqs = JSON.parse( $faqJsonInput.val() || '[]' );
                        } catch ( error ) {
                            currentFaqs = [];
                            console.warn( 'ACB: Could not parse FAQ data, resetting.' );
                        }
                        var newFaqs = response.data;
                        $faqJsonInput.val(JSON.stringify(newFaqs)); // Overwrite with new FAQs
                        renderFaqList();
                    } else {
                        $faqStatus.addClass('notice notice-error').text('Error: ' + (response.data || 'Unknown error'));
                    }
                },
                error: function(xhr, status, error) {
                    $generateFaqBtn.prop('disabled', false);
                    $spinner.removeClass('is-active');
                    $faqStatus.addClass('notice notice-error').text('AJAX Error: ' + error);
                    console.error('AJAX Error:', xhr.responseText);
                }
            });
        });

        // Handle Add Manually button click
        $addFaqBtn.on('click', function() {
            var currentFaqs;
            try {
                currentFaqs = JSON.parse( $faqJsonInput.val() || '[]' );
            } catch ( error ) {
                currentFaqs = [];
                console.warn( 'ACB: Could not parse FAQ data, resetting.' );
            }
            currentFaqs.push({ question: '', answer: '' });
            $faqJsonInput.val(JSON.stringify(currentFaqs));
            renderFaqList();
            $faqListContainer.find('.acb-faq-item:last-child .acb-faq-question').focus();
        });

        // Handle changes in FAQ inputs (live update hidden JSON)
        $faqListContainer.on('change', '.acb-faq-question, .acb-faq-answer', function() {
            updateFaqJson();
        });

        // Handle delete FAQ item
        $faqListContainer.on('click', '.acb-faq-delete', function() {
            if (confirm('Are you sure you want to delete this FAQ?')) {
                $(this).closest('.acb-faq-item').remove();
                updateFaqJson();
            }
        });

        // Render the list of FAQs
        function renderFaqList() {
            var faqs;
            try {
                faqs = JSON.parse( $faqJsonInput.val() || '[]' );
            } catch ( error ) {
                faqs = [];
                console.warn( 'ACB: Could not parse FAQ data, resetting.' );
            }
            var html = '';
            if (faqs.length === 0) {
                html = '<p>No FAQs found. Generate with AI or add manually.</p>';
            } else {
                $.each(faqs, function(index, faq) {
                    html += '<div class="acb-faq-item">';
                    html += '<div class="acb-faq-row">';
                    html += '<label for="acb-faq-q-' + index + '">Question:</label>';
                    html += '<input type="text" id="acb-faq-q-' + index + '" class="acb-faq-question regular-text" value="' + escapeHtml(faq.question) + '">';
                    html += '</div>';
                    html += '<div class="acb-faq-row">';
                    html += '<label for="acb-faq-a-' + index + '">Answer:</label>';
                    html += '<textarea id="acb-faq-a-' + index + '" class="acb-faq-answer large-text">' + escapeHtml(faq.answer) + '</textarea>';
                    html += '</div>';
                    html += '<button type="button" class="button button-small acb-faq-delete">Delete</button>';
                    html += '</div>';
                });
            }
            $faqListContainer.html(html);
        }

        // Update the hidden JSON field with current FAQ data from inputs
        function updateFaqJson() {
            var newFaqs = [];
            $faqListContainer.find('.acb-faq-item').each(function() {
                var question = $(this).find('.acb-faq-question').val();
                var answer = $(this).find('.acb-faq-answer').val();
                if (question.trim() !== '' && answer.trim() !== '') {
                    newFaqs.push({ question: question, answer: answer });
                }
            });
            $faqJsonInput.val(JSON.stringify(newFaqs));
        }

        // Basic HTML escaping for input values
        function escapeHtml(text) {
            var map = {
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#039;'
            };
            return text.replace(/[&<>"']/g, function(m) { return map[m]; });
        }
    });

})(jQuery);
