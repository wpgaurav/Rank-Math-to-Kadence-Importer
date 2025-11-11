<?php
/**
 * Plugin Name: Rank Math to Kadence FAQ Importer
 * Plugin URI: https://github.com/wpgaurav/Rank-Math-to-Kadence-Importer
 * Description: Convert Rank Math FAQ blocks to Kadence Accordion blocks with FAQ schema enabled
 * Version: 1.0.0
 * Author: WPGaurav
 * Author URI: https://github.com/wpgaurav
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: rm-kadence-importer
 * Requires at least: 5.9
 * Requires PHP: 7.4
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

// Define plugin constants
define('RMKI_VERSION', '1.0.0');
define('RMKI_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('RMKI_PLUGIN_URL', plugin_dir_url(__FILE__));
define('RMKI_PLUGIN_BASENAME', plugin_basename(__FILE__));

/**
 * Main Plugin Class
 */
class RankMath_Kadence_Importer {

    /**
     * Instance of this class
     */
    private static $instance = null;

    /**
     * Get instance
     */
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Constructor
     */
    private function __construct() {
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_scripts'));
        add_action('wp_ajax_rmki_scan_posts', array($this, 'ajax_scan_posts'));
        add_action('wp_ajax_rmki_convert_single', array($this, 'ajax_convert_single'));
        add_action('wp_ajax_rmki_convert_bulk', array($this, 'ajax_convert_bulk'));
    }

    /**
     * Add admin menu
     */
    public function add_admin_menu() {
        add_management_page(
            __('Rank Math to Kadence Importer', 'rm-kadence-importer'),
            __('RM to Kadence FAQ', 'rm-kadence-importer'),
            'manage_options',
            'rm-kadence-importer',
            array($this, 'render_admin_page')
        );
    }

    /**
     * Enqueue admin scripts
     */
    public function enqueue_admin_scripts($hook) {
        if ('tools_page_rm-kadence-importer' !== $hook) {
            return;
        }

        wp_enqueue_style(
            'rmki-admin-style',
            RMKI_PLUGIN_URL . 'assets/css/admin.css',
            array(),
            RMKI_VERSION
        );

        wp_enqueue_script(
            'rmki-admin-script',
            RMKI_PLUGIN_URL . 'assets/js/admin.js',
            array('jquery'),
            RMKI_VERSION,
            true
        );

        wp_localize_script('rmki-admin-script', 'rmkiAjax', array(
            'ajaxurl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('rmki_nonce'),
            'strings' => array(
                'scanning' => __('Scanning...', 'rm-kadence-importer'),
                'converting' => __('Converting...', 'rm-kadence-importer'),
                'success' => __('Conversion completed successfully!', 'rm-kadence-importer'),
                'error' => __('An error occurred. Please try again.', 'rm-kadence-importer'),
            )
        ));
    }

    /**
     * Render admin page
     */
    public function render_admin_page() {
        require_once RMKI_PLUGIN_DIR . 'includes/admin-page.php';
    }

    /**
     * AJAX: Scan posts for Rank Math FAQ blocks
     */
    public function ajax_scan_posts() {
        check_ajax_referer('rmki_nonce', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => 'Unauthorized'));
        }

        $posts_with_faq = $this->scan_for_rankmath_faq();

        wp_send_json_success(array(
            'posts' => $posts_with_faq,
            'count' => count($posts_with_faq)
        ));
    }

    /**
     * AJAX: Convert single post
     */
    public function ajax_convert_single() {
        check_ajax_referer('rmki_nonce', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => 'Unauthorized'));
        }

        $post_id = isset($_POST['post_id']) ? intval($_POST['post_id']) : 0;

        if (!$post_id) {
            wp_send_json_error(array('message' => 'Invalid post ID'));
        }

        $result = $this->convert_post($post_id);

        if ($result) {
            wp_send_json_success(array('message' => 'Post converted successfully'));
        } else {
            wp_send_json_error(array('message' => 'Conversion failed'));
        }
    }

    /**
     * AJAX: Convert all posts in bulk
     */
    public function ajax_convert_bulk() {
        check_ajax_referer('rmki_nonce', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => 'Unauthorized'));
        }

        $post_ids = isset($_POST['post_ids']) ? array_map('intval', $_POST['post_ids']) : array();

        if (empty($post_ids)) {
            wp_send_json_error(array('message' => 'No posts to convert'));
        }

        $converted = 0;
        $failed = 0;

        foreach ($post_ids as $post_id) {
            if ($this->convert_post($post_id)) {
                $converted++;
            } else {
                $failed++;
            }
        }

        wp_send_json_success(array(
            'converted' => $converted,
            'failed' => $failed,
            'total' => count($post_ids)
        ));
    }

    /**
     * Scan all posts and CPTs for Rank Math FAQ blocks
     */
    private function scan_for_rankmath_faq() {
        $post_types = get_post_types(array('public' => true), 'names');

        $args = array(
            'post_type' => $post_types,
            'post_status' => 'publish',
            'posts_per_page' => -1,
            's' => 'rank-math/faq-block', // Quick search filter
            'suppress_filters' => false
        );

        $query = new WP_Query($args);
        $posts_with_faq = array();

        // Refined search - check actual block content
        $args_all = array(
            'post_type' => $post_types,
            'post_status' => 'publish',
            'posts_per_page' => -1,
        );

        $all_posts = new WP_Query($args_all);

        if ($all_posts->have_posts()) {
            while ($all_posts->have_posts()) {
                $all_posts->the_post();
                $post_id = get_the_ID();
                $content = get_post_field('post_content', $post_id);

                // Check if content has Rank Math FAQ blocks
                if (has_block('rank-math/faq-block', $content) ||
                    strpos($content, 'rank-math/faq-block') !== false) {

                    $faq_count = substr_count($content, 'rank-math/faq-block');

                    $posts_with_faq[] = array(
                        'id' => $post_id,
                        'title' => get_the_title($post_id),
                        'post_type' => get_post_type($post_id),
                        'edit_link' => get_edit_post_link($post_id),
                        'faq_count' => $faq_count,
                        'permalink' => get_permalink($post_id)
                    );
                }
            }
            wp_reset_postdata();
        }

        return $posts_with_faq;
    }

    /**
     * Convert Rank Math FAQ blocks to Kadence Accordion blocks
     */
    private function convert_post($post_id) {
        $post = get_post($post_id);

        if (!$post) {
            return false;
        }

        $content = $post->post_content;

        // Check if post has Rank Math FAQ blocks
        if (!has_block('rank-math/faq-block', $content) &&
            strpos($content, 'rank-math/faq-block') === false) {
            return false;
        }

        // Parse blocks
        $blocks = parse_blocks($content);
        $converted_blocks = $this->convert_blocks_recursive($blocks);

        // Serialize blocks back to content
        $new_content = serialize_blocks($converted_blocks);

        // Update post content
        $result = wp_update_post(array(
            'ID' => $post_id,
            'post_content' => $new_content
        ), true);

        return !is_wp_error($result);
    }

    /**
     * Recursively convert blocks
     */
    private function convert_blocks_recursive($blocks) {
        $converted = array();

        foreach ($blocks as $block) {
            if ($block['blockName'] === 'rank-math/faq-block') {
                $converted[] = $this->convert_rankmath_to_kadence($block);
            } else {
                // Process inner blocks recursively
                if (!empty($block['innerBlocks'])) {
                    $block['innerBlocks'] = $this->convert_blocks_recursive($block['innerBlocks']);
                }
                $converted[] = $block;
            }
        }

        return $converted;
    }

    /**
     * Convert Rank Math FAQ block to Kadence Accordion block
     */
    private function convert_rankmath_to_kadence($rankmath_block) {
        $attrs = isset($rankmath_block['attrs']) ? $rankmath_block['attrs'] : array();
        $questions = isset($attrs['questions']) ? $attrs['questions'] : array();

        // Build Kadence accordion panes
        $panes = array();

        foreach ($questions as $index => $question) {
            $pane_id = 'pane-' . uniqid();
            $title = isset($question['title']) ? $question['title'] : '';
            $content = isset($question['content']) ? $question['content'] : '';

            $panes[] = array(
                'blockName' => 'kadence/pane',
                'attrs' => array(
                    'id' => $index + 1,
                    'uniqueID' => $pane_id,
                ),
                'innerBlocks' => array(
                    array(
                        'blockName' => 'kadence/tab',
                        'attrs' => array(
                            'title' => array($title),
                        ),
                        'innerBlocks' => array(),
                        'innerHTML' => '',
                        'innerContent' => array()
                    ),
                    array(
                        'blockName' => 'kadence/pane-content',
                        'attrs' => array(),
                        'innerBlocks' => array(
                            array(
                                'blockName' => 'core/paragraph',
                                'attrs' => array(),
                                'innerBlocks' => array(),
                                'innerHTML' => '<p>' . $content . '</p>',
                                'innerContent' => array('<p>' . $content . '</p>')
                            )
                        ),
                        'innerHTML' => '',
                        'innerContent' => array(null)
                    )
                ),
                'innerHTML' => '',
                'innerContent' => array(null, null)
            );
        }

        // Create Kadence Accordion block with FAQ schema enabled
        $kadence_block = array(
            'blockName' => 'kadence/accordion',
            'attrs' => array(
                'uniqueID' => uniqid(),
                'paneCount' => count($questions),
                'openPane' => array(0), // First pane open by default
                'faqSchema' => true, // Enable FAQ schema
                'titleTag' => 'div',
            ),
            'innerBlocks' => $panes,
            'innerHTML' => '',
            'innerContent' => array_fill(0, count($panes), null)
        );

        return $kadence_block;
    }
}

// Initialize the plugin
function rmki_init() {
    return RankMath_Kadence_Importer::get_instance();
}

// Start the plugin
add_action('plugins_loaded', 'rmki_init');
