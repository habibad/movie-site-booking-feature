<?php
/**
 * Custom Post Types for Cinema Booking Pro
 */

if (!defined('ABSPATH')) {
    exit;
}

class CB_Custom_Post_Types {
    
    public function __construct() {
        // Register post types at priority 1 to ensure it runs early
        add_action('init', [$this, 'register_post_types'], 1);
        add_action('init', [$this, 'register_taxonomies'], 1);
        add_filter('single_template', [$this, 'movie_single_template']);
        add_action('admin_menu', [$this, 'add_admin_menu_separator']);
    }
    
    /**
     * Register Movies post type
     */
    public function register_post_types() {
        // Movies post type
        register_post_type('movies', [
            'label' => __('Movies', 'cinema-booking'),
            'labels' => [
                'name' => __('Movies', 'cinema-booking'),
                'singular_name' => __('Movie', 'cinema-booking'),
                'add_new' => __('Add New Movie', 'cinema-booking'),
                'add_new_item' => __('Add New Movie', 'cinema-booking'),
                'edit_item' => __('Edit Movie', 'cinema-booking'),
                'new_item' => __('New Movie', 'cinema-booking'),
                'view_item' => __('View Movie', 'cinema-booking'),
                'search_items' => __('Search Movies', 'cinema-booking'),
                'not_found' => __('No movies found', 'cinema-booking'),
                'not_found_in_trash' => __('No movies found in trash', 'cinema-booking'),
                'parent_item_colon' => __('Parent Movie:', 'cinema-booking'),
                'menu_name' => __('Movies', 'cinema-booking'),
                'all_items' => __('All Movies', 'cinema-booking'),
                'archives' => __('Movie Archives', 'cinema-booking'),
                'attributes' => __('Movie Attributes', 'cinema-booking'),
                'insert_into_item' => __('Insert into movie', 'cinema-booking'),
                'uploaded_to_this_item' => __('Uploaded to this movie', 'cinema-booking'),
                'featured_image' => __('Movie Poster', 'cinema-booking'),
                'set_featured_image' => __('Set movie poster', 'cinema-booking'),
                'remove_featured_image' => __('Remove movie poster', 'cinema-booking'),
                'use_featured_image' => __('Use as movie poster', 'cinema-booking'),
            ],
            'description' => __('Cinema movies for booking system', 'cinema-booking'),
            'public' => true,
            'publicly_queryable' => true,
            'show_ui' => true,
            'show_in_menu' => true,
            'show_in_nav_menus' => true,
            'show_in_admin_bar' => true,
            'show_in_rest' => true,
            'menu_position' => 5,
            'menu_icon' => 'dashicons-format-video',
            'capability_type' => 'post',
            'capabilities' => [
                'edit_post' => 'edit_posts',
                'read_post' => 'read',
                'delete_post' => 'delete_posts',
                'edit_posts' => 'edit_posts',
                'edit_others_posts' => 'edit_others_posts',
                'publish_posts' => 'publish_posts',
                'read_private_posts' => 'read_private_posts',
            ],
            'hierarchical' => false,
            'supports' => [
                'title',
                'editor',
                'thumbnail',
                'excerpt',
                'custom-fields',
                'page-attributes',
                'revisions',
                'author',
                'comments'
            ],
            'has_archive' => true,
            'rewrite' => [
                'slug' => 'movies',
                'with_front' => false,
                'feeds' => true,
                'pages' => true
            ],
            'query_var' => true,
            'can_export' => true,
            'delete_with_user' => false,
            'register_meta_box_cb' => null
        ]);
        
        // Theater Screens post type (for future expansion)
        register_post_type('theater_screens', [
            'label' => __('Theater Screens', 'cinema-booking'),
            'labels' => [
                'name' => __('Theater Screens', 'cinema-booking'),
                'singular_name' => __('Screen', 'cinema-booking'),
                'add_new' => __('Add New Screen', 'cinema-booking'),
                'add_new_item' => __('Add New Screen', 'cinema-booking'),
                'edit_item' => __('Edit Screen', 'cinema-booking'),
                'new_item' => __('New Screen', 'cinema-booking'),
                'view_item' => __('View Screen', 'cinema-booking'),
                'search_items' => __('Search Screens', 'cinema-booking'),
                'not_found' => __('No screens found', 'cinema-booking'),
                'not_found_in_trash' => __('No screens found in trash', 'cinema-booking'),
                'menu_name' => __('Theater Screens', 'cinema-booking'),
                'all_items' => __('All Screens', 'cinema-booking')
            ],
            'description' => __('Theater screens management', 'cinema-booking'),
            'public' => false,
            'publicly_queryable' => false,
            'show_ui' => true,
            'show_in_menu' => true,
            'show_in_nav_menus' => false,
            'show_in_admin_bar' => false,
            'show_in_rest' => true,
            'menu_position' => 6,
            'menu_icon' => 'dashicons-desktop',
            'capability_type' => 'post',
            'hierarchical' => false,
            'supports' => [
                'title',
                'editor',
                'custom-fields'
            ],
            'has_archive' => false,
            'rewrite' => false,
            'query_var' => false,
            'can_export' => true,
            'register_meta_box_cb' => null
        ]);
    }
    
    /**
     * Register taxonomies
     */
    public function register_taxonomies() {
        // Movie Genres
        register_taxonomy('movie_genre', 'movies', [
            'label' => __('Genres', 'cinema-booking'),
            'labels' => [
                'name' => __('Genres', 'cinema-booking'),
                'singular_name' => __('Genre', 'cinema-booking'),
                'search_items' => __('Search Genres', 'cinema-booking'),
                'all_items' => __('All Genres', 'cinema-booking'),
                'edit_item' => __('Edit Genre', 'cinema-booking'),
                'update_item' => __('Update Genre', 'cinema-booking'),
                'add_new_item' => __('Add New Genre', 'cinema-booking'),
                'new_item_name' => __('New Genre Name', 'cinema-booking'),
                'menu_name' => __('Genres', 'cinema-booking'),
                'parent_item' => __('Parent Genre', 'cinema-booking'),
                'parent_item_colon' => __('Parent Genre:', 'cinema-booking'),
                'choose_from_most_used' => __('Choose from the most used genres', 'cinema-booking'),
                'not_found' => __('No genres found', 'cinema-booking'),
            ],
            'hierarchical' => true,
            'show_ui' => true,
            'show_admin_column' => true,
            'show_in_nav_menus' => true,
            'show_tagcloud' => true,
            'show_in_rest' => true,
            'rewrite' => [
                'slug' => 'movie-genre',
                'with_front' => false,
                'hierarchical' => true
            ]
        ]);
        
        // Movie Languages
        register_taxonomy('movie_language', 'movies', [
            'label' => __('Languages', 'cinema-booking'),
            'labels' => [
                'name' => __('Languages', 'cinema-booking'),
                'singular_name' => __('Language', 'cinema-booking'),
                'search_items' => __('Search Languages', 'cinema-booking'),
                'all_items' => __('All Languages', 'cinema-booking'),
                'edit_item' => __('Edit Language', 'cinema-booking'),
                'update_item' => __('Update Language', 'cinema-booking'),
                'add_new_item' => __('Add New Language', 'cinema-booking'),
                'new_item_name' => __('New Language Name', 'cinema-booking'),
                'menu_name' => __('Languages', 'cinema-booking'),
                'choose_from_most_used' => __('Choose from the most used languages', 'cinema-booking'),
                'not_found' => __('No languages found', 'cinema-booking'),
            ],
            'hierarchical' => false,
            'show_ui' => true,
            'show_admin_column' => true,
            'show_in_nav_menus' => true,
            'show_tagcloud' => true,
            'show_in_rest' => true,
            'rewrite' => [
                'slug' => 'movie-language',
                'with_front' => false
            ]
        ]);
        
        // Movie Ratings
        register_taxonomy('movie_rating', 'movies', [
            'label' => __('Ratings', 'cinema-booking'),
            'labels' => [
                'name' => __('Ratings', 'cinema-booking'),
                'singular_name' => __('Rating', 'cinema-booking'),
                'search_items' => __('Search Ratings', 'cinema-booking'),
                'all_items' => __('All Ratings', 'cinema-booking'),
                'edit_item' => __('Edit Rating', 'cinema-booking'),
                'update_item' => __('Update Rating', 'cinema-booking'),
                'add_new_item' => __('Add New Rating', 'cinema-booking'),
                'new_item_name' => __('New Rating Name', 'cinema-booking'),
                'menu_name' => __('Ratings', 'cinema-booking'),
                'choose_from_most_used' => __('Choose from the most used ratings', 'cinema-booking'),
                'not_found' => __('No ratings found', 'cinema-booking'),
            ],
            'hierarchical' => false,
            'show_ui' => true,
            'show_admin_column' => true,
            'show_in_nav_menus' => true,
            'show_tagcloud' => false,
            'show_in_rest' => true,
            'rewrite' => [
                'slug' => 'movie-rating',
                'with_front' => false
            ]
        ]);
    }
    
    /**
     * Custom single movie template
     */
    public function movie_single_template($single) {
        global $post;
        
        if ($post && $post->post_type === 'movies') {
            $template = CB_PATH . 'templates/movie-single.php';
            if (file_exists($template)) {
                return $template;
            }
        }
        
        return $single;
    }
    
    /**
     * Add admin menu separator
     */
    public function add_admin_menu_separator() {
        // Add separator before movies menu
        global $menu;
        $position = 4;
        $menu[$position] = [
            '', 
            'read', 
            'separator-cinema', 
            '', 
            'wp-menu-separator'
        ];
    }
}

// Alternative direct registration (fallback)
add_action('init', function() {
    // Ensure movies post type is registered even if class fails
    if (!post_type_exists('movies')) {
        register_post_type('movies', [
            'label' => 'Movies',
            'labels' => [
                'name' => 'Movies',
                'singular_name' => 'Movie',
                'add_new' => 'Add New Movie',
                'add_new_item' => 'Add New Movie',
                'edit_item' => 'Edit Movie',
                'menu_name' => 'Movies'
            ],
            'public' => true,
            'show_ui' => true,
            'show_in_menu' => true,
            'menu_icon' => 'dashicons-format-video',
            'menu_position' => 5,
            'supports' => ['title', 'editor', 'thumbnail', 'excerpt', 'custom-fields'],
            'has_archive' => true,
            'rewrite' => ['slug' => 'movies']
        ]);
    }
}, 0);