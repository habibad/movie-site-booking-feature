<?php
/**
 * Plugin Name: Cinema Booking Pro
 * Description: Professional movie showcasing and theater ticket booking system with WooCommerce integration
 * Version: 2.0.0
 * Author: Md Anikur Rahaman
 * Text Domain: cinema-booking
 * Requires at least: 5.0
 * Tested up to: 6.3
 * WC requires at least: 5.0
 * WC tested up to: 8.0
 */

if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

// Define plugin constants
define('CB_VERSION', '2.0.0');
define('CB_PATH', plugin_dir_path(__FILE__));
define('CB_URL', plugin_dir_url(__FILE__));
define('CB_BASENAME', plugin_basename(__FILE__));

// Check if WooCommerce is active
if (!in_array('woocommerce/woocommerce.php', apply_filters('active_plugins', get_option('active_plugins')))) {
    add_action('admin_notices', function() {
        echo '<div class="notice notice-error"><p>';
        echo __('Cinema Booking Pro requires WooCommerce to be installed and active.', 'cinema-booking');
        echo '</p></div>';
    });
    return;
}

/**
 * Main Cinema Booking Plugin Class
 */
final class Cinema_Booking_Pro {
    
    /**
     * Plugin instance
     */
    private static $instance = null;
    
    /**
     * Get plugin instance
     */
    public static function instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * Constructor
     */
    private function __construct() {
        $this->init_hooks();
    }
    
    /**
     * Initialize hooks
     */
    private function init_hooks() {
        // Register post types early - before 'init' hook
        add_action('after_setup_theme', [$this, 'register_post_types_early'], 1);
        
        // Standard hooks
        add_action('init', [$this, 'init']);
        add_action('plugins_loaded', [$this, 'load_textdomain']);
        add_action('wp_enqueue_scripts', [$this, 'enqueue_scripts']);
        add_action('admin_enqueue_scripts', [$this, 'admin_enqueue_scripts']);
        
        register_activation_hook(__FILE__, [$this, 'activate']);
        register_deactivation_hook(__FILE__, [$this, 'deactivate']);
    }
    
    /**
     * Register post types early to ensure they're available
     */
    public function register_post_types_early() {
        // Load the CPT class file
        require_once CB_PATH . 'includes/cpt.php';
        
        // Register post types immediately
        $cpt = new CB_Custom_Post_Types();
        $cpt->register_post_types();
        $cpt->register_taxonomies();
    }
    
    /**
     * Initialize plugin
     */
    public function init() {
        $this->load_dependencies();
        $this->init_classes();
    }
    
    /**
     * Load plugin dependencies
     */
    private function load_dependencies() {
        require_once CB_PATH . 'includes/helpers.php';
        require_once CB_PATH . 'includes/cpt.php';
        require_once CB_PATH . 'includes/metaboxes.php';
        require_once CB_PATH . 'includes/shortcodes.php';
        require_once CB_PATH . 'includes/woo-hooks.php';
        require_once CB_PATH . 'includes/ajax-handlers.php';
    }
    
    /**
     * Initialize classes
     */
    private function init_classes() {
        // Initialize custom post types
        new CB_Custom_Post_Types();
        new CB_Metaboxes();
        new CB_Shortcodes();
        new CB_WooCommerce_Integration();
        new CB_Ajax_Handlers();
    }
    
    /**
     * Load text domain
     */
    public function load_textdomain() {
        load_plugin_textdomain('cinema-booking', false, dirname(CB_BASENAME) . '/languages');
    }
    
    /**
     * Enqueue frontend scripts and styles
     */
    public function enqueue_scripts() {
        // Styles
        wp_enqueue_style(
            'cb-cinema-style',
            CB_URL . 'assets/css/cinema.css',
            [],
            CB_VERSION
        );
        
        // Scripts
        wp_enqueue_script(
            'cb-cinema-script',
            CB_URL . 'assets/js/cinema.js',
            ['jquery'],
            CB_VERSION,
            true
        );
        
        // Localize script
        wp_localize_script('cb-cinema-script', 'cb_ajax', [
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('cb_nonce'),
            'cart_url' => wc_get_cart_url(),
            'messages' => [
                'seat_required' => __('Please select a seat first.', 'cinema-booking'),
                'seat_unavailable' => __('This seat is no longer available.', 'cinema-booking'),
                'booking_error' => __('An error occurred. Please try again.', 'cinema-booking'),
                'seat_selected' => __('Seat Selected', 'cinema-booking')
            ]
        ]);
    }
    
    /**
     * Enqueue admin scripts and styles
     */
    public function admin_enqueue_scripts($hook) {
        global $post_type;
        
        if ('movies' === $post_type || 'product' === $post_type) {
            wp_enqueue_style(
                'cb-admin-style',
                CB_URL . 'admin/admin-styles.css',
                [],
                CB_VERSION
            );
        }
    }
    
    /**
     * Plugin activation
     */
    public function activate() {
        // Create required pages
        $this->create_required_pages();
        
        // Flush rewrite rules
        flush_rewrite_rules();
        
        // Set default options
        $this->set_default_options();
    }
    
    /**
     * Plugin deactivation
     */
    public function deactivate() {
        flush_rewrite_rules();
    }
    
    /**
     * Create required pages
     */
    private function create_required_pages() {
        $pages = [
            'movies' => [
                'title' => __('Movies', 'cinema-booking'),
                'content' => '[cb_movies_listing]',
                'slug' => 'movies'
            ],
            'seat-selection' => [
                'title' => __('Seat Selection', 'cinema-booking'),
                'content' => '[cb_seat_selection]',
                'slug' => 'seat-selection'
            ],
            'my-tickets' => [
                'title' => __('My Tickets', 'cinema-booking'),
                'content' => '[cb_user_dashboard]',
                'slug' => 'my-tickets'
            ]
        ];
        
        foreach ($pages as $key => $page) {
            if (!get_page_by_path($page['slug'])) {
                wp_insert_post([
                    'post_title' => $page['title'],
                    'post_content' => $page['content'],
                    'post_status' => 'publish',
                    'post_type' => 'page',
                    'post_name' => $page['slug']
                ]);
            }
        }
    }
    
    /**
     * Set default plugin options
     */
    private function set_default_options() {
        $defaults = [
            'cb_booking_fee' => 2.25,
            'cb_currency_symbol' => '$',
            'cb_date_format' => 'M j, Y',
            'cb_time_format' => 'g:i A'
        ];
        
        foreach ($defaults as $key => $value) {
            if (!get_option($key)) {
                update_option($key, $value);
            }
        }
    }
}

// Debug function to check if post type is registered
add_action('admin_notices', function() {
    if (WP_DEBUG && current_user_can('manage_options')) {
        if (post_type_exists('movies')) {
            echo '<div class="notice notice-success"><p>Movies post type is registered!</p></div>';
        } else {
            echo '<div class="notice notice-error"><p>Movies post type failed to register!</p></div>';
        }
    }
});

// Initialize the plugin
function cinema_booking_pro() {
    return Cinema_Booking_Pro::instance();
}

// Global access
$GLOBALS['cinema_booking_pro'] = cinema_booking_pro();