<?php
/**
 * Plugin Name: Featured Cases
 * Description: Registers a Featured Case custom post type, adds native meta boxes for case details, seeds demo content, and provides a shortcode to display featured cases.
 * Version: 1.0.0
 * Author: Nicolas Colombero
 * License: GPL2+
 */

if (!defined('ABSPATH')) {
    exit;
}

final class Featured_Cases_Plugin {
    private const POST_TYPE = 'featured_case';
    private const NONCE_KEY = 'featured_case_details_nonce';
    private const META_CASE_TYPE = '_featured_case_type';
    private const META_SETTLEMENT = '_featured_case_settlement_amount';

    public function __construct() {
        add_action('init', [$this, 'register_post_type']);
        add_action('add_meta_boxes', [$this, 'register_meta_boxes']);
        add_action('save_post', [$this, 'save_meta_boxes']);
        add_shortcode('featured_cases', [$this, 'render_shortcode']);

        register_activation_hook(__FILE__, [__CLASS__, 'activate']);
    }

    public function register_post_type(): void {
        $labels = [
            'name'                  => __('Featured Cases', 'featured-cases'),
            'singular_name'         => __('Featured Case', 'featured-cases'),
            'menu_name'             => __('Featured Cases', 'featured-cases'),
            'name_admin_bar'        => __('Featured Case', 'featured-cases'),
            'add_new'               => __('Add New', 'featured-cases'),
            'add_new_item'          => __('Add New Featured Case', 'featured-cases'),
            'new_item'              => __('New Featured Case', 'featured-cases'),
            'edit_item'             => __('Edit Featured Case', 'featured-cases'),
            'view_item'             => __('View Featured Case', 'featured-cases'),
            'all_items'             => __('All Featured Cases', 'featured-cases'),
            'search_items'          => __('Search Featured Cases', 'featured-cases'),
            'not_found'             => __('No featured cases found.', 'featured-cases'),
            'not_found_in_trash'    => __('No featured cases found in Trash.', 'featured-cases'),
        ];

        $args = [
            'labels'             => $labels,
            'public'             => true,
            'show_in_rest'       => true,
            'has_archive'        => true,
            'menu_icon'          => 'dashicons-media-document',
            'supports'           => ['title', 'editor'],
            'rewrite'            => ['slug' => 'featured-cases'],
        ];

        register_post_type(self::POST_TYPE, $args);

        register_post_meta(self::POST_TYPE, self::META_CASE_TYPE, [
            'show_in_rest' => true,
            'single'       => true,
            'type'         => 'string',
            'sanitize_callback' => 'sanitize_text_field',
            'auth_callback' => function() {
                return current_user_can('edit_posts');
            },
        ]);

        register_post_meta(self::POST_TYPE, self::META_SETTLEMENT, [
            'show_in_rest' => true,
            'single'       => true,
            'type'         => 'string',
            'sanitize_callback' => 'sanitize_text_field',
            'auth_callback' => function() {
                return current_user_can('edit_posts');
            },
        ]);
    }

    public function register_meta_boxes(): void {
        add_meta_box(
            'featured-case-details',
            __('Case Details', 'featured-cases'),
            [$this, 'render_meta_box'],
            self::POST_TYPE,
            'normal',
            'default'
        );
    }

    public function render_meta_box(\WP_Post $post): void {
        wp_nonce_field('save_featured_case_details', self::NONCE_KEY);

        $case_type = get_post_meta($post->ID, self::META_CASE_TYPE, true);
        $settlement = get_post_meta($post->ID, self::META_SETTLEMENT, true);
        ?>
        <p>
            <label for="featured-case-type"><strong><?php esc_html_e('Case Type', 'featured-cases'); ?></strong></label><br>
            <input
                type="text"
                id="featured-case-type"
                name="featured_case_type"
                value="<?php echo esc_attr($case_type); ?>"
                class="widefat"
                placeholder="<?php esc_attr_e('e.g. Car Accident', 'featured-cases'); ?>"
            >
        </p>
        <p>
            <label for="featured-case-settlement"><strong><?php esc_html_e('Settlement Amount', 'featured-cases'); ?></strong></label><br>
            <input
                type="text"
                id="featured-case-settlement"
                name="featured_case_settlement"
                value="<?php echo esc_attr($settlement); ?>"
                class="widefat"
                placeholder="<?php esc_attr_e('e.g. $25,000', 'featured-cases'); ?>"
            >
        </p>
        <?php
    }

    public function save_meta_boxes(int $post_id): void {
        if (!isset($_POST[self::NONCE_KEY]) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST[self::NONCE_KEY])), 'save_featured_case_details')) {
            return;
        }

        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
            return;
        }

        if (!current_user_can('edit_post', $post_id)) {
            return;
        }

        if (isset($_POST['featured_case_type'])) {
            update_post_meta(
                $post_id,
                self::META_CASE_TYPE,
                sanitize_text_field(wp_unslash($_POST['featured_case_type']))
            );
        }

        if (isset($_POST['featured_case_settlement'])) {
            update_post_meta(
                $post_id,
                self::META_SETTLEMENT,
                sanitize_text_field(wp_unslash($_POST['featured_case_settlement']))
            );
        }
    }

    public function render_shortcode(array $atts = []): string {
        $atts = shortcode_atts([
            'posts_per_page' => 3,
        ], $atts, 'featured_cases');

        $query = new WP_Query([
            'post_type'      => self::POST_TYPE,
            'posts_per_page' => absint($atts['posts_per_page']) ?: 3,
            'post_status'    => 'publish',
            'no_found_rows'  => true,
        ]);

        if (!$query->have_posts()) {
            return '<p>' . esc_html__('No featured cases found.', 'featured-cases') . '</p>';
        }

        ob_start();
        echo '<div class="featured-cases-list">';

        while ($query->have_posts()) {
            $query->the_post();
            $case_type = get_post_meta(get_the_ID(), self::META_CASE_TYPE, true);
            $settlement = get_post_meta(get_the_ID(), self::META_SETTLEMENT, true);
            ?>
            <article class="featured-case-item">
                <h3><?php the_title(); ?></h3>
                <p><strong><?php esc_html_e('Case Type:', 'featured-cases'); ?></strong> <?php echo esc_html($case_type ?: '—'); ?></p>
                <p><strong><?php esc_html_e('Settlement Amount:', 'featured-cases'); ?></strong> <?php echo esc_html($settlement ?: '—'); ?></p>
            </article>
            <?php
        }

        echo '</div>';
        wp_reset_postdata();

        return (string) ob_get_clean();
    }

    public static function activate(): void {
        $plugin = new self();
        $plugin->register_post_type();
        flush_rewrite_rules();
        $plugin->seed_demo_posts();
    }

    private function seed_demo_posts(): void {
        $demo_posts = [
            [
                'post_title' => 'Johnson v. Metro Trucking',
                'case_type' => 'Car Accident',
                'settlement' => '$25,000',
            ],
            [
                'post_title' => 'Martinez v. Northside Manufacturing',
                'case_type' => 'Work Injury',
                'settlement' => '$80,000',
            ],
            [
                'post_title' => 'Lopez v. Green Property Group',
                'case_type' => 'Slip and Fall',
                'settlement' => '$42,500',
            ],
        ];

        foreach ($demo_posts as $demo_post) {
            $existing = get_page_by_title($demo_post['post_title'], OBJECT, self::POST_TYPE);

            if ($existing instanceof WP_Post) {
                continue;
            }

            $post_id = wp_insert_post([
                'post_type'   => self::POST_TYPE,
                'post_status' => 'publish',
                'post_title'  => $demo_post['post_title'],
                'post_content'=> '',
            ]);

            if (is_wp_error($post_id) || !$post_id) {
                continue;
            }

            update_post_meta($post_id, self::META_CASE_TYPE, $demo_post['case_type']);
            update_post_meta($post_id, self::META_SETTLEMENT, $demo_post['settlement']);
        }
    }
}

new Featured_Cases_Plugin();
