<?php
/**
 * Plugin Name: EP Proof Capture
 * Description: Chụp ảnh chứng cứ kiểu app giao hàng, hỗ trợ nhiều danh mục ảnh và giao diện thân thiện.
 * Version: 1.1.0
 * Author: EP Team
 */

if (!defined('ABSPATH')) {
    exit;
}

final class EP_Proof_Capture {
    const VERSION = '1.1.0';
    const REST_NAMESPACE = 'ep-proof/v1';

    public function __construct() {
        add_action('init', [$this, 'register_content_types']);
        add_action('rest_api_init', [$this, 'register_rest_routes']);
        add_action('wp_enqueue_scripts', [$this, 'register_assets']);
        add_shortcode('ep_proof_capture', [$this, 'render_shortcode']);
        add_shortcode('ep_proof_gallery', [$this, 'render_gallery_shortcode']);
    }

    public function register_content_types(): void {
        register_post_type('ep_proof', [
            'labels' => [
                'name' => __('Ảnh chứng cứ', 'ep-proof-capture'),
                'singular_name' => __('Ảnh chứng cứ', 'ep-proof-capture'),
            ],
            'public' => false,
            'show_ui' => true,
            'show_in_menu' => true,
            'supports' => ['title', 'editor', 'thumbnail', 'custom-fields'],
            'menu_icon' => 'dashicons-camera',
        ]);

        register_taxonomy('ep_proof_category', 'ep_proof', [
            'labels' => [
                'name' => __('Danh mục ảnh', 'ep-proof-capture'),
                'singular_name' => __('Danh mục ảnh', 'ep-proof-capture'),
            ],
            'public' => false,
            'show_ui' => true,
            'show_admin_column' => true,
            'hierarchical' => true,
        ]);
    }

    public function register_assets(): void {
        wp_register_style(
            'ep-proof-capture-style',
            plugin_dir_url(__FILE__) . 'assets/css/style.css',
            [],
            self::VERSION
        );

        wp_register_script(
            'ep-proof-capture-script',
            plugin_dir_url(__FILE__) . 'assets/js/app.js',
            [],
            self::VERSION,
            true
        );
    }

    public function render_shortcode(): string {
        if (!is_user_logged_in()) {
            return '<p>Bạn cần đăng nhập để chụp và lưu ảnh chứng cứ.</p>';
        }

        wp_enqueue_style('ep-proof-capture-style');
        wp_enqueue_script('ep-proof-capture-script');

        $terms = get_terms([
            'taxonomy' => 'ep_proof_category',
            'hide_empty' => false,
        ]);

        wp_localize_script('ep-proof-capture-script', 'EPProofCapture', [
            'restUrl' => esc_url_raw(rest_url(self::REST_NAMESPACE)),
            'nonce' => wp_create_nonce('wp_rest'),
            'categories' => array_map(static function ($term) {
                return [
                    'id' => $term->term_id,
                    'name' => $term->name,
                ];
            }, is_array($terms) ? $terms : []),
        ]);

        ob_start();
        include plugin_dir_path(__FILE__) . 'templates/shortcode.php';
        return (string) ob_get_clean();
    }

    public function render_gallery_shortcode(): string {
        if (!is_user_logged_in()) {
            return '<p>Bạn cần đăng nhập để xem ảnh chứng cứ.</p>';
        }

        wp_enqueue_style('ep-proof-capture-style');

        $selected_category = isset($_GET['ep_category']) ? sanitize_text_field(wp_unslash((string) $_GET['ep_category'])) : '';
        $keyword = isset($_GET['ep_keyword']) ? sanitize_text_field(wp_unslash((string) $_GET['ep_keyword'])) : '';
        $current_page = isset($_GET['ep_page']) ? max(1, absint($_GET['ep_page'])) : 1;

        $tax_query = [];
        if ($selected_category !== '') {
            $tax_query[] = [
                'taxonomy' => 'ep_proof_category',
                'field' => 'slug',
                'terms' => $selected_category,
            ];
        }

        $query_args = [
            'post_type' => 'ep_proof',
            'post_status' => 'publish',
            'posts_per_page' => 12,
            'paged' => $current_page,
            's' => $keyword,
            'orderby' => 'date',
            'order' => 'DESC',
        ];

        if (!empty($tax_query)) {
            $query_args['tax_query'] = $tax_query;
        }

        $proof_query = new WP_Query($query_args);
        $terms = get_terms([
            'taxonomy' => 'ep_proof_category',
            'hide_empty' => false,
        ]);

        ob_start();
        include plugin_dir_path(__FILE__) . 'templates/gallery.php';
        wp_reset_postdata();
        return (string) ob_get_clean();
    }

    public function register_rest_routes(): void {
        register_rest_route(self::REST_NAMESPACE, '/upload', [
            'methods' => 'POST',
            'callback' => [$this, 'handle_upload'],
            'permission_callback' => static function () {
                return is_user_logged_in();
            },
        ]);

        register_rest_route(self::REST_NAMESPACE, '/categories', [
            'methods' => 'POST',
            'callback' => [$this, 'create_category'],
            'permission_callback' => static function () {
                return is_user_logged_in();
            },
        ]);
    }

    public function create_category(WP_REST_Request $request): WP_REST_Response {
        $name = sanitize_text_field((string) $request->get_param('name'));
        if ($name === '') {
            return new WP_REST_Response(['message' => 'Tên danh mục không hợp lệ.'], 400);
        }

        $term = term_exists($name, 'ep_proof_category');
        if (!$term) {
            $term = wp_insert_term($name, 'ep_proof_category');
        }

        if (is_wp_error($term)) {
            return new WP_REST_Response(['message' => $term->get_error_message()], 400);
        }

        $term_id = is_array($term) ? (int) $term['term_id'] : (int) $term;
        return new WP_REST_Response(['id' => $term_id, 'name' => $name], 200);
    }

    public function handle_upload(WP_REST_Request $request): WP_REST_Response {
        $image_data = (string) $request->get_param('image');
        $note = sanitize_textarea_field((string) $request->get_param('note'));
        $category_ids = array_map('intval', (array) $request->get_param('categories'));
        $lat = sanitize_text_field((string) $request->get_param('lat'));
        $lng = sanitize_text_field((string) $request->get_param('lng'));

        if (!preg_match('/^data:image\/(png|jpe?g);base64,/', $image_data)) {
            return new WP_REST_Response(['message' => 'Dữ liệu ảnh không hợp lệ.'], 400);
        }

        $raw = base64_decode(substr($image_data, strpos($image_data, ',') + 1));
        if ($raw === false) {
            return new WP_REST_Response(['message' => 'Không thể xử lý ảnh.'], 400);
        }

        $upload = wp_upload_bits('proof-' . time() . '.jpg', null, $raw);
        if (!empty($upload['error'])) {
            return new WP_REST_Response(['message' => $upload['error']], 500);
        }

        $post_id = wp_insert_post([
            'post_type' => 'ep_proof',
            'post_status' => 'publish',
            'post_title' => 'Ảnh chứng cứ - ' . current_time('mysql'),
            'post_content' => $note,
        ]);

        if (!$post_id || is_wp_error($post_id)) {
            return new WP_REST_Response(['message' => 'Không tạo được bản ghi ảnh chứng cứ.'], 500);
        }

        require_once ABSPATH . 'wp-admin/includes/image.php';
        require_once ABSPATH . 'wp-admin/includes/file.php';
        require_once ABSPATH . 'wp-admin/includes/media.php';

        $attachment = [
            'post_mime_type' => 'image/jpeg',
            'post_title' => 'proof-' . $post_id,
            'post_content' => '',
            'post_status' => 'inherit',
        ];

        $attach_id = wp_insert_attachment($attachment, $upload['file'], $post_id);
        if (is_wp_error($attach_id)) {
            return new WP_REST_Response(['message' => $attach_id->get_error_message()], 500);
        }

        $attach_data = wp_generate_attachment_metadata($attach_id, $upload['file']);
        wp_update_attachment_metadata($attach_id, $attach_data);
        set_post_thumbnail($post_id, $attach_id);

        if (!empty($category_ids)) {
            wp_set_post_terms($post_id, $category_ids, 'ep_proof_category');
        }

        update_post_meta($post_id, '_ep_location_lat', $lat);
        update_post_meta($post_id, '_ep_location_lng', $lng);

        return new WP_REST_Response([
            'message' => 'Đã lưu ảnh chứng cứ thành công.',
            'postId' => $post_id,
            'imageUrl' => wp_get_attachment_url($attach_id),
        ], 200);
    }
}

new EP_Proof_Capture();
