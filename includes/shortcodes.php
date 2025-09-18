<?php
/**
 * Shortcode Handlers for Cinema Booking Pro
 */

if (!defined('ABSPATH')) {
    exit;
}

class CB_Shortcodes {
    
    public function __construct() {
        add_action('init', [$this, 'register_shortcodes']);
    }
    
    /**
     * Register all shortcodes
     */
    public function register_shortcodes() {
        add_shortcode('cb_movies_listing', [$this, 'movies_listing']);
        add_shortcode('cb_movie', [$this, 'single_movie']);
        add_shortcode('cb_seat_selection', [$this, 'seat_selection']);
        add_shortcode('cb_user_dashboard', [$this, 'user_dashboard']);
        add_shortcode('cb_movie_search', [$this, 'movie_search']);
        add_shortcode('cb_featured_movies', [$this, 'featured_movies']);
    }
    
    /**
     * Movies listing shortcode
     * [cb_movies_listing status="now" limit="12" columns="4"]
     */
    public function movies_listing($atts) {
        $atts = shortcode_atts([
            'status' => 'now',
            'limit' => 12,
            'columns' => 4,
            'show_tabs' => 'yes',
            'show_search' => 'yes'
        ], $atts, 'cb_movies_listing');
        
        ob_start();
        
        // Set global variables for template
        $GLOBALS['CB_MOVIES_ATTS'] = $atts;
        
        include CB_PATH . 'templates/movies-listing.php';
        
        unset($GLOBALS['CB_MOVIES_ATTS']);
        
        return ob_get_clean();
    }
    
    /**
     * Single movie shortcode
     * [cb_movie id="123"]
     */
    public function single_movie($atts) {
        $atts = shortcode_atts([
            'id' => 0
        ], $atts, 'cb_movie');
        
        $movie_id = absint($atts['id']);
        
        // If no ID provided, try to get from current query
        if (!$movie_id && is_singular('movies')) {
            $movie_id = get_the_ID();
        }
        
        if (!$movie_id || get_post_type($movie_id) !== 'movies') {
            return '<p class="cb-error">' . __('Movie not found.', 'cinema-booking') . '</p>';
        }
        
        ob_start();
        
        // Set global variable for template
        $GLOBALS['CB_MOVIE_ID'] = $movie_id;
        
        include CB_PATH . 'templates/movie-single.php';
        
        unset($GLOBALS['CB_MOVIE_ID']);
        
        return ob_get_clean();
    }
    
    /**
     * Seat selection shortcode
     * [cb_seat_selection]
     */
    public function seat_selection($atts) {
        $product_id = absint($_GET['showtime_id'] ?? 0);
        
        if (!$product_id) {
            return '<div class="cb-error">
                <p>' . __('No showtime selected.', 'cinema-booking') . '</p>
                <p><a href="' . esc_url(get_permalink(get_page_by_path('movies'))) . '" class="cb-btn">' . 
                __('Browse Movies', 'cinema-booking') . '</a></p>
            </div>';
        }
        
        $product = wc_get_product($product_id);
        if (!$product) {
            return '<div class="cb-error">
                <p>' . __('Invalid showtime.', 'cinema-booking') . '</p>
                <p><a href="' . esc_url(get_permalink(get_page_by_path('movies'))) . '" class="cb-btn">' . 
                __('Browse Movies', 'cinema-booking') . '</a></p>
            </div>';
        }
        
        ob_start();
        
        // Set global variable for template
        $GLOBALS['CB_SHOWTIME_ID'] = $product_id;
        
        include CB_PATH . 'templates/seat-selection.php';
        
        unset($GLOBALS['CB_SHOWTIME_ID']);
        
        return ob_get_clean();
    }
    
    /**
     * User dashboard shortcode
     * [cb_user_dashboard]
     */
    public function user_dashboard($atts) {
        if (!is_user_logged_in()) {
            return '<div class="cb-login-required">
                <h3>' . __('Login Required', 'cinema-booking') . '</h3>
                <p>' . __('Please log in to view your tickets and bookings.', 'cinema-booking') . '</p>
                <p>
                    <a href="' . esc_url(wp_login_url(get_permalink())) . '" class="cb-btn cb-btn-primary">' . 
                    __('Login', 'cinema-booking') . '</a>
                    <a href="' . esc_url(wp_registration_url()) . '" class="cb-btn">' . 
                    __('Register', 'cinema-booking') . '</a>
                </p>
            </div>';
        }
        
        $atts = shortcode_atts([
            'limit' => 20
        ], $atts, 'cb_user_dashboard');
        
        ob_start();
        
        // Set global variable for template
        $GLOBALS['CB_DASHBOARD_ATTS'] = $atts;
        
        include CB_PATH . 'templates/user-dashboard.php';
        
        unset($GLOBALS['CB_DASHBOARD_ATTS']);
        
        return ob_get_clean();
    }
    
    /**
     * Movie search shortcode
     * [cb_movie_search]
     */
    public function movie_search($atts) {
        $atts = shortcode_atts([
            'placeholder' => __('Search movies...', 'cinema-booking'),
            'show_filters' => 'yes'
        ], $atts, 'cb_movie_search');
        
        ob_start();
        ?>
        <div class="cb-movie-search">
            <form method="get" class="cb-search-form">
                <div class="cb-search-input">
                    <input type="text" name="movie_search" value="<?php echo esc_attr($_GET['movie_search'] ?? ''); ?>" 
                           placeholder="<?php echo esc_attr($atts['placeholder']); ?>" class="cb-search-field">
                    <button type="submit" class="cb-search-btn">
                        <span class="dashicons dashicons-search"></span>
                        <?php _e('Search', 'cinema-booking'); ?>
                    </button>
                </div>
                
                <?php if ($atts['show_filters'] === 'yes'): ?>
                <div class="cb-search-filters">
                    <select name="genre_filter" class="cb-filter-select">
                        <option value=""><?php _e('All Genres', 'cinema-booking'); ?></option>
                        <?php
                        $genres = get_terms(['taxonomy' => 'movie_genre', 'hide_empty' => false]);
                        foreach ($genres as $genre) {
                            $selected = selected($_GET['genre_filter'] ?? '', $genre->slug, false);
                            echo '<option value="' . esc_attr($genre->slug) . '"' . $selected . '>' . 
                                 esc_html($genre->name) . '</option>';
                        }
                        ?>
                    </select>
                    
                    <select name="rating_filter" class="cb-filter-select">
                        <option value=""><?php _e('All Ratings', 'cinema-booking'); ?></option>
                        <?php
                        $ratings = ['G', 'PG', 'PG-13', 'R', 'NC-17'];
                        foreach ($ratings as $rating) {
                            $selected = selected($_GET['rating_filter'] ?? '', $rating, false);
                            echo '<option value="' . esc_attr($rating) . '"' . $selected . '>' . 
                                 esc_html($rating) . '</option>';
                        }
                        ?>
                    </select>
                    
                    <select name="year_filter" class="cb-filter-select">
                        <option value=""><?php _e('All Years', 'cinema-booking'); ?></option>
                        <?php
                        $current_year = date('Y');
                        for ($year = $current_year; $year >= ($current_year - 5); $year--) {
                            $selected = selected($_GET['year_filter'] ?? '', $year, false);
                            echo '<option value="' . esc_attr($year) . '"' . $selected . '>' . 
                                 esc_html($year) . '</option>';
                        }
                        ?>
                    </select>
                </div>
                <?php endif; ?>
            </form>
            
            <?php if (!empty($_GET['movie_search']) || !empty($_GET['genre_filter']) || 
                      !empty($_GET['rating_filter']) || !empty($_GET['year_filter'])): ?>
                <div class="cb-search-results">
                    <?php echo $this->display_search_results(); ?>
                </div>
            <?php endif; ?>
        </div>
        <?php
        return ob_get_clean();
    }
    
    /**
     * Featured movies shortcode
     * [cb_featured_movies limit="6" columns="3"]
     */
    public function featured_movies($atts) {
        $atts = shortcode_atts([
            'limit' => 6,
            'columns' => 3,
            'orderby' => 'date',
            'order' => 'DESC'
        ], $atts, 'cb_featured_movies');
        
        $args = [
            'post_type' => 'movies',
            'post_status' => 'publish',
            'posts_per_page' => intval($atts['limit']),
            'orderby' => $atts['orderby'],
            'order' => $atts['order'],
            'meta_query' => [
                [
                    'key' => '_cb_featured',
                    'value' => '1',
                    'compare' => '='
                ]
            ]
        ];
        
        $movies = new WP_Query($args);
        
        ob_start();
        ?>
        <div class="cb-featured-movies">
            <div class="cb-movie-grid cb-columns-<?php echo esc_attr($atts['columns']); ?>">
                <?php if ($movies->have_posts()): ?>
                    <?php while ($movies->have_posts()): $movies->the_post(); ?>
                        <div class="cb-movie-card cb-featured-card">
                            <?php $this->render_movie_card(get_the_ID()); ?>
                        </div>
                    <?php endwhile; ?>
                    <?php wp_reset_postdata(); ?>
                <?php else: ?>
                    <p class="cb-no-movies"><?php _e('No featured movies found.', 'cinema-booking'); ?></p>
                <?php endif; ?>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }
    
    /**
     * Display search results
     */
    private function display_search_results() {
        $search_query = sanitize_text_field($_GET['movie_search'] ?? '');
        $genre_filter = sanitize_text_field($_GET['genre_filter'] ?? '');
        $rating_filter = sanitize_text_field($_GET['rating_filter'] ?? '');
        $year_filter = absint($_GET['year_filter'] ?? 0);
        
        $args = [
            'post_type' => 'movies',
            'post_status' => 'publish',
            'posts_per_page' => 12,
            's' => $search_query,
        ];
        
        $meta_query = [];
        $tax_query = [];
        
        if ($rating_filter) {
            $meta_query[] = [
                'key' => '_cb_rating',
                'value' => $rating_filter,
                'compare' => '='
            ];
        }
        
        if ($year_filter) {
            $meta_query[] = [
                'key' => '_cb_year',
                'value' => $year_filter,
                'compare' => '='
            ];
        }
        
        if ($genre_filter) {
            $tax_query[] = [
                'taxonomy' => 'movie_genre',
                'field' => 'slug',
                'terms' => $genre_filter
            ];
        }
        
        if (!empty($meta_query)) {
            $args['meta_query'] = $meta_query;
        }
        
        if (!empty($tax_query)) {
            $args['tax_query'] = $tax_query;
        }
        
        $movies = new WP_Query($args);
        
        ob_start();
        ?>
        <div class="cb-search-results-header">
            <h3><?php printf(__('Search Results (%d found)', 'cinema-booking'), $movies->found_posts); ?></h3>
        </div>
        
        <div class="cb-movie-grid cb-search-grid">
            <?php if ($movies->have_posts()): ?>
                <?php while ($movies->have_posts()): $movies->the_post(); ?>
                    <div class="cb-movie-card">
                        <?php $this->render_movie_card(get_the_ID()); ?>
                    </div>
                <?php endwhile; ?>
                <?php wp_reset_postdata(); ?>
            <?php else: ?>
                <p class="cb-no-results"><?php _e('No movies found matching your criteria.', 'cinema-booking'); ?></p>
            <?php endif; ?>
        </div>
        
        <?php if ($movies->max_num_pages > 1): ?>
            <div class="cb-pagination">
                <?php
                echo paginate_links([
                    'total' => $movies->max_num_pages,
                    'current' => max(1, get_query_var('paged')),
                    'format' => '?paged=%#%',
                    'show_all' => false,
                    'end_size' => 1,
                    'mid_size' => 2,
                    'prev_next' => true,
                    'prev_text' => __('« Previous', 'cinema-booking'),
                    'next_text' => __('Next »', 'cinema-booking'),
                ]);
                ?>
            </div>
        <?php endif; ?>
        <?php
        return ob_get_clean();
    }
    
    /**
     * Render movie card
     */
    private function render_movie_card($movie_id) {
        $poster = cb_get_movie_poster($movie_id, 'large');
        $rating = get_post_meta($movie_id, '_cb_rating', true);
        $year = get_post_meta($movie_id, '_cb_year', true);
        $genre = get_post_meta($movie_id, '_cb_genre', true);
        $runtime = get_post_meta($movie_id, '_cb_runtime', true);
        $imdb_rating = get_post_meta($movie_id, '_cb_imdb_rating', true);
        
        ?>
        <div class="cb-movie-poster">
            <a href="<?php echo get_permalink($movie_id); ?>">
                <img src="<?php echo esc_url($poster); ?>" alt="<?php echo esc_attr(get_the_title($movie_id)); ?>" loading="lazy">
            </a>
            <?php if ($imdb_rating): ?>
                <div class="cb-rating-badge">
                    <span class="cb-imdb-icon">★</span>
                    <?php echo esc_html($imdb_rating); ?>
                </div>
            <?php endif; ?>
        </div>
        
        <div class="cb-movie-info">
            <h4 class="cb-movie-title">
                <a href="<?php echo get_permalink($movie_id); ?>">
                    <?php echo get_the_title($movie_id); ?>
                </a>
            </h4>
            
            <div class="cb-movie-meta">
                <?php if ($rating): ?>
                    <span class="cb-movie-rating"><?php echo esc_html($rating); ?></span>
                <?php endif; ?>
                
                <?php if ($year): ?>
                    <span class="cb-movie-year"><?php echo esc_html($year); ?></span>
                <?php endif; ?>
                
                <?php if ($runtime): ?>
                    <span class="cb-movie-runtime"><?php echo esc_html($runtime); ?></span>
                <?php endif; ?>
            </div>
            
            <?php if ($genre): ?>
                <div class="cb-movie-genre"><?php echo esc_html($genre); ?></div>
            <?php endif; ?>
            
            <div class="cb-movie-excerpt">
                <?php echo wp_trim_words(get_post_field('post_excerpt', $movie_id) ?: get_post_field('post_content', $movie_id), 20); ?>
            </div>
            
            <div class="cb-movie-actions">
                <a href="<?php echo get_permalink($movie_id); ?>" class="cb-btn cb-btn-primary">
                    <?php _e('View Details', 'cinema-booking'); ?>
                </a>
                
                <?php
                $showtimes = cb_get_movie_showtimes($movie_id, 1);
                if ($showtimes):
                    $showtime = $showtimes[0];
                    $seat_url = add_query_arg('showtime_id', $showtime->ID, get_permalink(get_page_by_path('seat-selection')));
                ?>
                    <a href="<?php echo esc_url($seat_url); ?>" class="cb-btn cb-btn-secondary">
                        <?php _e('Book Now', 'cinema-booking'); ?>
                    </a>
                <?php endif; ?>
            </div>
        </div>
        <?php
    }
}