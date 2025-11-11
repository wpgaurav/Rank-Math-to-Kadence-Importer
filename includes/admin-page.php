<?php
/**
 * Admin Page Template
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}
?>

<div class="wrap rmki-admin-wrap">
    <h1><?php _e('Rank Math to Kadence FAQ Importer', 'rm-kadence-importer'); ?></h1>

    <div class="rmki-card">
        <h2><?php _e('About This Tool', 'rm-kadence-importer'); ?></h2>
        <p><?php _e('This plugin converts Rank Math FAQ blocks to Kadence Accordion blocks with FAQ schema enabled. It will scan all your posts and custom post types for Rank Math FAQ blocks and allow you to convert them individually or in bulk.', 'rm-kadence-importer'); ?></p>

        <div class="rmki-notice">
            <p><strong><?php _e('Important:', 'rm-kadence-importer'); ?></strong></p>
            <ul>
                <li><?php _e('Always backup your database before conversion', 'rm-kadence-importer'); ?></li>
                <li><?php _e('Make sure Kadence Blocks plugin is installed and activated', 'rm-kadence-importer'); ?></li>
                <li><?php _e('Test the conversion on a staging site first', 'rm-kadence-importer'); ?></li>
            </ul>
        </div>
    </div>

    <div class="rmki-card">
        <h2><?php _e('Scan for Rank Math FAQ Blocks', 'rm-kadence-importer'); ?></h2>
        <p><?php _e('Click the button below to scan all posts and custom post types for Rank Math FAQ blocks.', 'rm-kadence-importer'); ?></p>

        <button type="button" class="button button-primary" id="rmki-scan-btn">
            <span class="dashicons dashicons-search"></span>
            <?php _e('Scan Posts', 'rm-kadence-importer'); ?>
        </button>

        <div id="rmki-scan-results" class="rmki-results" style="display: none;">
            <div class="rmki-results-header">
                <h3>
                    <?php _e('Scan Results', 'rm-kadence-importer'); ?>
                    <span id="rmki-results-count" class="rmki-count-badge"></span>
                </h3>

                <div class="rmki-bulk-actions" style="display: none;">
                    <button type="button" class="button button-primary button-large" id="rmki-convert-all-btn">
                        <span class="dashicons dashicons-update"></span>
                        <?php _e('Convert All Posts', 'rm-kadence-importer'); ?>
                    </button>
                </div>
            </div>

            <div id="rmki-posts-list" class="rmki-posts-list"></div>

            <div id="rmki-no-results" style="display: none;">
                <p class="rmki-no-results-message">
                    <span class="dashicons dashicons-info"></span>
                    <?php _e('No posts with Rank Math FAQ blocks found.', 'rm-kadence-importer'); ?>
                </p>
            </div>
        </div>

        <div id="rmki-loading" class="rmki-loading" style="display: none;">
            <span class="spinner is-active"></span>
            <span class="rmki-loading-text"><?php _e('Scanning...', 'rm-kadence-importer'); ?></span>
        </div>
    </div>

    <div class="rmki-card" id="rmki-conversion-log" style="display: none;">
        <h2><?php _e('Conversion Log', 'rm-kadence-importer'); ?></h2>
        <div id="rmki-log-content" class="rmki-log-content"></div>
    </div>
</div>

<style>
.rmki-admin-wrap {
    max-width: 1200px;
    margin: 20px 0;
}

.rmki-card {
    background: #fff;
    border: 1px solid #ccd0d4;
    border-radius: 4px;
    padding: 20px;
    margin-bottom: 20px;
    box-shadow: 0 1px 1px rgba(0,0,0,.04);
}

.rmki-card h2 {
    margin-top: 0;
    padding-bottom: 10px;
    border-bottom: 1px solid #e5e5e5;
}

.rmki-notice {
    background: #fff3cd;
    border-left: 4px solid #ffc107;
    padding: 12px;
    margin: 15px 0;
}

.rmki-notice ul {
    margin: 10px 0 0 20px;
}

.rmki-results {
    margin-top: 20px;
}

.rmki-results-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding-bottom: 15px;
    border-bottom: 2px solid #e5e5e5;
    margin-bottom: 20px;
}

.rmki-results-header h3 {
    margin: 0;
    display: flex;
    align-items: center;
    gap: 10px;
}

.rmki-count-badge {
    background: #2271b1;
    color: #fff;
    padding: 4px 12px;
    border-radius: 12px;
    font-size: 14px;
    font-weight: normal;
}

.rmki-posts-list {
    display: grid;
    gap: 15px;
}

.rmki-post-item {
    background: #f6f7f7;
    border: 1px solid #dcdcde;
    border-radius: 4px;
    padding: 15px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    transition: all 0.2s;
}

.rmki-post-item:hover {
    border-color: #2271b1;
    box-shadow: 0 2px 4px rgba(0,0,0,.1);
}

.rmki-post-item.converted {
    background: #d4edda;
    border-color: #28a745;
}

.rmki-post-item.converting {
    background: #fff3cd;
    border-color: #ffc107;
    opacity: 0.7;
}

.rmki-post-info {
    flex: 1;
}

.rmki-post-title {
    font-weight: 600;
    font-size: 15px;
    margin-bottom: 5px;
    color: #1d2327;
}

.rmki-post-meta {
    display: flex;
    gap: 15px;
    font-size: 13px;
    color: #646970;
}

.rmki-post-meta span {
    display: flex;
    align-items: center;
    gap: 4px;
}

.rmki-post-actions {
    display: flex;
    gap: 10px;
}

.rmki-loading {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 20px;
    background: #f0f0f1;
    border-radius: 4px;
    margin-top: 20px;
}

.rmki-loading-text {
    font-weight: 500;
    color: #1d2327;
}

.rmki-no-results-message {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 20px;
    background: #f0f0f1;
    border-radius: 4px;
    color: #646970;
    font-size: 15px;
}

.rmki-status-badge {
    padding: 4px 10px;
    border-radius: 3px;
    font-size: 12px;
    font-weight: 600;
    text-transform: uppercase;
}

.rmki-status-badge.success {
    background: #d4edda;
    color: #155724;
}

.rmki-status-badge.converting {
    background: #fff3cd;
    color: #856404;
}

.rmki-log-content {
    background: #f6f7f7;
    border: 1px solid #dcdcde;
    border-radius: 4px;
    padding: 15px;
    max-height: 400px;
    overflow-y: auto;
    font-family: monospace;
    font-size: 13px;
}

.rmki-log-entry {
    padding: 5px 0;
    border-bottom: 1px solid #e5e5e5;
}

.rmki-log-entry:last-child {
    border-bottom: none;
}

.rmki-log-entry.success {
    color: #155724;
}

.rmki-log-entry.error {
    color: #721c24;
}

.button .dashicons {
    margin-top: 3px;
    margin-right: 5px;
}
</style>
