/**
 * Admin JavaScript for Rank Math to Kadence Importer
 */

(function($) {
    'use strict';

    let postsData = [];
    let convertedCount = 0;

    const RMKI = {
        init: function() {
            this.bindEvents();
        },

        bindEvents: function() {
            $('#rmki-scan-btn').on('click', this.scanPosts.bind(this));
            $('#rmki-convert-all-btn').on('click', this.convertAll.bind(this));
            $(document).on('click', '.rmki-convert-single-btn', this.convertSingle.bind(this));
        },

        scanPosts: function() {
            const $button = $('#rmki-scan-btn');
            const $loading = $('#rmki-loading');
            const $results = $('#rmki-scan-results');

            // Reset state
            postsData = [];
            convertedCount = 0;
            $results.hide();
            $loading.show();
            $button.prop('disabled', true);

            $.ajax({
                url: rmkiAjax.ajaxurl,
                type: 'POST',
                data: {
                    action: 'rmki_scan_posts',
                    nonce: rmkiAjax.nonce
                },
                success: function(response) {
                    $loading.hide();
                    $button.prop('disabled', false);

                    if (response.success) {
                        postsData = response.data.posts;
                        RMKI.displayResults(response.data.posts);
                    } else {
                        RMKI.showNotice('error', response.data.message || rmkiAjax.strings.error);
                    }
                },
                error: function() {
                    $loading.hide();
                    $button.prop('disabled', false);
                    RMKI.showNotice('error', rmkiAjax.strings.error);
                }
            });
        },

        displayResults: function(posts) {
            const $results = $('#rmki-scan-results');
            const $postsList = $('#rmki-posts-list');
            const $noResults = $('#rmki-no-results');
            const $bulkActions = $('.rmki-bulk-actions');
            const $resultsCount = $('#rmki-results-count');

            $postsList.empty();
            $results.show();

            if (posts.length === 0) {
                $noResults.show();
                $postsList.hide();
                $bulkActions.hide();
                $resultsCount.text('0');
                return;
            }

            $noResults.hide();
            $postsList.show();
            $bulkActions.show();
            $resultsCount.text(posts.length);

            posts.forEach(function(post) {
                const postItem = $('<div>', {
                    class: 'rmki-post-item',
                    'data-post-id': post.id
                });

                const postInfo = $('<div>', { class: 'rmki-post-info' });
                const postTitle = $('<div>', { class: 'rmki-post-title', text: post.title });
                const postMeta = $('<div>', { class: 'rmki-post-meta' });

                postMeta.append(
                    $('<span>').html('<span class="dashicons dashicons-admin-post"></span> ' + post.post_type)
                );
                postMeta.append(
                    $('<span>').html('<span class="dashicons dashicons-editor-help"></span> ' + post.faq_count + ' FAQ' + (post.faq_count > 1 ? 's' : ''))
                );

                postInfo.append(postTitle);
                postInfo.append(postMeta);

                const postActions = $('<div>', { class: 'rmki-post-actions' });
                const convertBtn = $('<button>', {
                    class: 'button button-primary rmki-convert-single-btn',
                    'data-post-id': post.id,
                    html: '<span class="dashicons dashicons-update"></span> Convert'
                });
                const viewBtn = $('<a>', {
                    class: 'button',
                    href: post.edit_link,
                    target: '_blank',
                    html: '<span class="dashicons dashicons-edit"></span> Edit Post'
                });

                postActions.append(convertBtn);
                postActions.append(viewBtn);

                postItem.append(postInfo);
                postItem.append(postActions);

                $postsList.append(postItem);
            });
        },

        convertSingle: function(e) {
            e.preventDefault();
            const $button = $(e.currentTarget);
            const postId = $button.data('post-id');
            const $postItem = $button.closest('.rmki-post-item');

            $button.prop('disabled', true);
            $postItem.addClass('converting');
            $button.html('<span class="dashicons dashicons-update"></span> Converting...');

            $.ajax({
                url: rmkiAjax.ajaxurl,
                type: 'POST',
                data: {
                    action: 'rmki_convert_single',
                    nonce: rmkiAjax.nonce,
                    post_id: postId
                },
                success: function(response) {
                    if (response.success) {
                        $postItem.removeClass('converting').addClass('converted');
                        $button.html('<span class="dashicons dashicons-yes"></span> Converted');
                        convertedCount++;
                        RMKI.addLogEntry('success', 'Post ID ' + postId + ' converted successfully');
                        RMKI.showNotice('success', response.data.message);

                        // Update post info to show conversion status
                        const statusBadge = $('<span>', {
                            class: 'rmki-status-badge success',
                            text: 'Converted'
                        });
                        $postItem.find('.rmki-post-meta').append(statusBadge);
                    } else {
                        $postItem.removeClass('converting');
                        $button.prop('disabled', false);
                        $button.html('<span class="dashicons dashicons-update"></span> Convert');
                        RMKI.addLogEntry('error', 'Post ID ' + postId + ' conversion failed: ' + response.data.message);
                        RMKI.showNotice('error', response.data.message);
                    }
                },
                error: function() {
                    $postItem.removeClass('converting');
                    $button.prop('disabled', false);
                    $button.html('<span class="dashicons dashicons-update"></span> Convert');
                    RMKI.addLogEntry('error', 'Post ID ' + postId + ' conversion failed');
                    RMKI.showNotice('error', rmkiAjax.strings.error);
                }
            });
        },

        convertAll: function() {
            if (!confirm('Are you sure you want to convert all posts? This action cannot be undone. Please make sure you have a backup of your database.')) {
                return;
            }

            const $button = $('#rmki-convert-all-btn');
            const postIds = postsData.map(post => post.id);

            $button.prop('disabled', true);
            $button.html('<span class="dashicons dashicons-update"></span> Converting All...');

            // Show conversion log
            $('#rmki-conversion-log').show();
            RMKI.addLogEntry('info', 'Starting bulk conversion of ' + postIds.length + ' posts...');

            // Mark all items as converting
            $('.rmki-post-item').addClass('converting');
            $('.rmki-convert-single-btn').prop('disabled', true);

            $.ajax({
                url: rmkiAjax.ajaxurl,
                type: 'POST',
                data: {
                    action: 'rmki_convert_bulk',
                    nonce: rmkiAjax.nonce,
                    post_ids: postIds
                },
                success: function(response) {
                    $button.prop('disabled', false);
                    $button.html('<span class="dashicons dashicons-yes"></span> Conversion Complete');

                    if (response.success) {
                        const data = response.data;
                        RMKI.addLogEntry('success', 'Bulk conversion completed! Converted: ' + data.converted + ', Failed: ' + data.failed + ', Total: ' + data.total);

                        // Mark all items as converted
                        $('.rmki-post-item').removeClass('converting').addClass('converted');
                        $('.rmki-convert-single-btn').html('<span class="dashicons dashicons-yes"></span> Converted');

                        RMKI.showNotice('success', 'Successfully converted ' + data.converted + ' posts!');

                        // Update count badge
                        convertedCount = data.converted;
                    } else {
                        $('.rmki-post-item').removeClass('converting');
                        $('.rmki-convert-single-btn').prop('disabled', false);
                        RMKI.addLogEntry('error', 'Bulk conversion failed: ' + response.data.message);
                        RMKI.showNotice('error', response.data.message);
                    }
                },
                error: function() {
                    $button.prop('disabled', false);
                    $button.html('<span class="dashicons dashicons-update"></span> Convert All Posts');
                    $('.rmki-post-item').removeClass('converting');
                    $('.rmki-convert-single-btn').prop('disabled', false);
                    RMKI.addLogEntry('error', 'Bulk conversion failed due to server error');
                    RMKI.showNotice('error', rmkiAjax.strings.error);
                }
            });
        },

        addLogEntry: function(type, message) {
            const $logContent = $('#rmki-log-content');
            const timestamp = new Date().toLocaleTimeString();
            const entry = $('<div>', {
                class: 'rmki-log-entry ' + type,
                html: '[' + timestamp + '] ' + message
            });

            $logContent.append(entry);
            $logContent.scrollTop($logContent[0].scrollHeight);
        },

        showNotice: function(type, message) {
            const noticeClass = type === 'success' ? 'notice-success' : 'notice-error';
            const notice = $('<div>', {
                class: 'notice ' + noticeClass + ' is-dismissible',
                html: '<p>' + message + '</p>'
            });

            $('.rmki-admin-wrap').prepend(notice);

            // Auto dismiss after 5 seconds
            setTimeout(function() {
                notice.fadeOut(function() {
                    $(this).remove();
                });
            }, 5000);

            // Make dismissible
            notice.append('<button type="button" class="notice-dismiss"><span class="screen-reader-text">Dismiss this notice.</span></button>');
            notice.on('click', '.notice-dismiss', function() {
                notice.fadeOut(function() {
                    $(this).remove();
                });
            });
        }
    };

    // Initialize on document ready
    $(document).ready(function() {
        RMKI.init();
    });

})(jQuery);
