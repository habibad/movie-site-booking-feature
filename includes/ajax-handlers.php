<?php
/**
 * AJAX Handlers for Cinema Booking Pro
 */

if (!defined('ABSPATH')) {
    exit;
}

class CB_Ajax_Handlers {
    
    public function __construct() {
        // Public AJAX actions
        add_action('wp_ajax_cb_check_seat_availability', [$this, 'check_seat_availability']);
        add_action('wp_ajax_nopriv_cb_check_seat_availability', [$this, 'check_seat_availability']);
        
        add_action('wp_ajax_cb_get_seat_map', [$this, 'get_seat_map']);
        add_action('wp_ajax_nopriv_cb_get_seat_map', [$this, 'get_seat_map']);
        
        add_action('wp_ajax_cb_get_ticket_types', [$this, 'get_ticket_types']);
        add_action('wp_ajax_nopriv_cb_get_ticket_types', [$this, 'get_ticket_types']);
        
        add_action('wp_ajax_cb_search_movies', [$this, 'search_movies']);
        add_action('wp_ajax_nopriv_cb_search_movies', [$this, 'search_movies']);
        
        add_action('wp_ajax_cb_get_showtimes', [$this, 'get_showtimes']);
        add_action('wp_ajax_nopriv_cb_get_showtimes', [$this, 'get_showtimes']);
        
        // Admin AJAX actions
        add_action('wp_ajax_cb_preview_seat_map', [$this, 'preview_seat_map']);
    }
    
    /**
     * Check if seat is available
     */
    public function check_seat_availability() {
        $this->verify_nonce();
        
        $product_id = absint($_POST['product_id'] ?? 0);
        $seat_id = cb_sanitize_seat($_POST['seat_id'] ?? '');
        
        if (!$product_id || !$seat_id) {
            wp_send_json_error(__('Invalid parameters.', 'cinema-booking'));
        }
        
        $available = cb_is_seat_available($seat_id, $product_id);
        $seat_type = cb_get_seat_type($seat_id, $product_id);
        
        wp_send_json_success([
            'available' => $available,
            'seat_type' => $seat_type,
            'seat_id' => $seat_id
        ]);
    }
    
    /**
     * Get seat map data
     */
    public function get_seat_map() {
        $this->verify_nonce();
        
        $product_id = absint($_POST['product_id'] ?? 0);
        
        if (!$product_id) {
            wp_send_json_error(__('Invalid product ID.', 'cinema-booking'));
        }
        
        $product = wc_get_product($product_id);
        if (!$product) {
            wp_send_json_error(__('Product not found.', 'cinema-booking'));
        }
        
        $rows = max(1, (int)$product->get_meta('_cb_rows') ?: 8);
        $cols = max(1, (int)$product->get_meta('_cb_cols') ?: 12);
        $wheelchair = cb_parse_csv_ids($product->get_meta('_cb_wheelchair_seats'));
        $companion = cb_parse_csv_ids($product->get_meta('_cb_companion_seats'));
        $unavailable = cb_parse_csv_ids($product->get_meta('_cb_unavailable_seats'));
        $booked = cb_get_booked_seats($product_id);
        
        $seat_map = [];
        
        for ($r = 0; $r < $rows; $r++) {
            $row = [];
            for ($c = 0; $c < $cols; $c++) {
                $seat_id = cb_seat_id($r, $c);
                
                $seat_data = [
                    'id' => $seat_id,
                    'available' => cb_is_seat_available($seat_id, $product_id),
                    'type' => 'standard'
                ];
                
                if (in_array($seat_id, $wheelchair)) {
                    $seat_data['type'] = 'wheelchair';
                }
                if (in_array($seat_id, $companion)) {
                    $seat_data['type'] = 'companion';
                }
                if (in_array($seat_id, $unavailable)) {
                    $seat_data['type'] = 'unavailable';
                    $seat_data['available'] = false;
                }
                if (in_array($seat_id, $booked)) {
                    $seat_data['type'] = 'booked';
                    $seat_data['available'] = false;
                }
                
                $row[] = $seat_data;
            }
            $seat_map[] = $row;
        }
        
        wp_send_json_success([
            'seat_map' => $seat_map,
            'rows' => $rows,
            'cols' => $cols,
            'total_seats' => $rows * $cols,
            'available_count' => count(array_filter(array_merge(...$seat_map), function($seat) {
                return $seat['available'];
            }))
        ]);
    }
    
    /**
     * Get ticket types and pricing
     */
    public function get_ticket_types() {
        $this->verify_nonce();
        
        $product_id = absint($_POST['product_id'] ?? 0);
        $seat_id = cb_sanitize_seat($_POST['seat_id'] ?? '');
        
        if (!$product_id) {
            wp_send_json_error(__('Invalid product ID.', 'cinema-booking'));
        }
        
        $product = wc_get_product($product_id);
        if (!$product) {
            wp_send_json_error(__('Product not found.', 'cinema-booking'));
        }
        
        $base_price = (float)$product->get_price();
        $booking_fee = cb_get_booking_fee();
        $formatted_booking_fee = cb_format_currency($booking_fee);
        
        // Define ticket types and their price modifiers
        $ticket_types = [
            'adult' => [
                'name' => __('Adult', 'cinema-booking'),
                'price' => $base_price,
                'modifier' => 0
            ],
            'child' => [
                'name' => __('Child (2-12)', 'cinema-booking'),
                'price' => $base_price * 0.75,
                'modifier' => -0.25
            ],
            'senior' => [
                'name' => __('Senior (65+)', 'cinema-booking'),
                'price' => $base_price * 0.85,
                'modifier' => -0.15
            ],
            'student' => [
                'name' => __('Student', 'cinema-booking'),
                'price' => $base_price * 0.8,
                'modifier' => -0.20
            ]
        ];
        
        // Check if it's a wheelchair or companion seat
        $wheelchair_seats = cb_parse_csv_ids($product->get_meta('_cb_wheelchair_seats'));
        $companion_seats = cb_parse_csv_ids($product->get_meta('_cb_companion_seats'));
        
        if ($seat_id && (in_array($seat_id, $wheelchair_seats) || in_array($seat_id, $companion_seats))) {
            $ticket_types['wheelchair'] = [
                'name' => __('Wheelchair/Companion', 'cinema-booking'),
                'price' => $base_price,
                'modifier' => 0,
                'special' => true
            ];
        }
        
        // Apply screen type premium
        $screen_type = $product->get_meta('_cb_screen_type');
        $premium = 0;
        
        switch ($screen_type) {
            case 'imax':
                $premium = 5.00;
                break;
            case '3d':
                $premium = 3.00;
                break;
            case 'vip':
                $premium = 8.00;
                break;
        }
        
        foreach ($ticket_types as $key => &$type) {
            $type['price'] += $premium;
            $type['total'] = $type['price'] + $booking_fee;
            $type['formatted_price'] = cb_format_currency($type['price']);
            $type['formatted_total'] = cb_format_currency($type['total']);
        }
        
        wp_send_json_success([
            'ticket_types' => $ticket_types,
            'booking_fee' => $booking_fee,
            'formatted_booking_fee' => $formatted_booking_fee,
            'screen_type' => $screen_type,
            'premium' => $premium
        ]);
    }
    
    /**
     * Search movies
     */
    public function search_movies() {
        $this->verify_nonce();
        
        $search_term = sanitize_text_field($_POST['search'] ?? '');
        $genre = sanitize_text_field($_POST['genre'] ?? '');
        $rating = sanitize_text_field($_POST['rating'] ?? '');
        $year = absint($_POST['year'] ?? 0);
        $limit = absint($_POST['limit'] ?? 10);
        
        $args = [
            'post_type' => 'movies',
            'post_status' => 'publish',
            'posts_per_page' => $limit,
            's' => $search_term
        ];
        
        $meta_query = [];
        $tax_query = [];
        
        if ($rating) {
            $meta_query[] = [
                'key' => '_cb_rating',
                'value' => $rating,
                'compare' => '='
            ];
        }
        
        if ($year) {
            $meta_query[] = [
                'key' => '_cb_year',
                'value' => $year,
                'compare' => '='
            ];
        }
        
        if ($genre) {
            $tax_query[] = [
                'taxonomy' => 'movie_genre',
                'field' => 'slug',
                'terms' => $genre
            ];
        }
        
        if (!empty($meta_query)) {
            $args['meta_query'] = $meta_query;
        }
        
        if (!empty($tax_query)) {
            $args['tax_query'] = $tax_query;
        }
        
        $movies = get_posts($args);
        $results = [];
        
        foreach ($movies as $movie) {
            $results[] = [
                'id' => $movie->ID,
                'title' => $movie->post_title,
                'permalink' => get_permalink($movie->ID),
                'poster' => cb_get_movie_poster($movie->ID, 'medium'),
                'rating' => get_post_meta($movie->ID, '_cb_rating', true),
                'year' => get_post_meta($movie->ID, '_cb_year', true),
                'genre' => get_post_meta($movie->ID, '_cb_genre', true),
                'runtime' => get_post_meta($movie->ID, '_cb_runtime', true),
                'excerpt' => wp_trim_words($movie->post_excerpt ?: $movie->post_content, 20)
            ];
        }
        
        wp_send_json_success([
            'movies' => $results,
            'found' => count($results),
            'search_term' => $search_term
        ]);
    }
    
    /**
     * Get showtimes for a movie
     */
    public function get_showtimes() {
        $this->verify_nonce();
        
        $movie_id = absint($_POST['movie_id'] ?? 0);
        $date = sanitize_text_field($_POST['date'] ?? '');
        
        if (!$movie_id) {
            wp_send_json_error(__('Invalid movie ID.', 'cinema-booking'));
        }
        
        $args = [
            'post_type' => 'product',
            'post_status' => 'publish',
            'posts_per_page' => -1,
            'meta_query' => [
                [
                    'key' => '_cb_movie_id',
                    'value' => $movie_id,
                    'compare' => '='
                ]
            ],
            'meta_key' => '_cb_show_datetime',
            'orderby' => 'meta_value',
            'order' => 'ASC'
        ];
        
        if ($date) {
            $args['meta_query'][] = [
                'key' => '_cb_show_datetime',
                'value' => $date,
                'compare' => 'LIKE'
            ];
        }
        
        $showtimes = get_posts($args);
        $results = [];
        
        foreach ($showtimes as $showtime) {
            $datetime = get_post_meta($showtime->ID, '_cb_show_datetime', true);
            $language = get_post_meta($showtime->ID, '_cb_language', true);
            $subtitles = get_post_meta($showtime->ID, '_cb_subtitles', true);
            $screen_type = get_post_meta($showtime->ID, '_cb_screen_type', true);
            $available_seats = get_post_meta($showtime->ID, '_cb_available_seats', true);
            
            $product = wc_get_product($showtime->ID);
            
            $results[] = [
                'id' => $showtime->ID,
                'datetime' => $datetime,
                'formatted_datetime' => cb_human_datetime($datetime),
                'date' => cb_human_date($datetime),
                'time' => cb_human_time($datetime),
                'language' => $language,
                'subtitles' => $subtitles,
                'screen_type' => $screen_type,
                'available_seats' => $available_seats,
                'price' => $product ? $product->get_price() : 0,
                'formatted_price' => $product ? cb_format_currency($product->get_price()) : '',
                'seat_url' => add_query_arg('showtime_id', $showtime->ID, get_permalink(get_page_by_path('seat-selection')))
            ];
        }
        
        wp_send_json_success([
            'showtimes' => $results,
            'movie_id' => $movie_id,
            'date' => $date
        ]);
    }
    
    /**
     * Preview seat map (admin only)
     */
    public function preview_seat_map() {
        if (!current_user_can('manage_options')) {
            wp_send_json_error(__('Access denied.', 'cinema-booking'));
        }
        
        $this->verify_nonce();
        
        $rows = max(1, absint($_POST['rows'] ?? 8));
        $cols = max(1, absint($_POST['cols'] ?? 12));
        $wheelchair = cb_parse_csv_ids($_POST['wheelchair'] ?? '');
        $companion = cb_parse_csv_ids($_POST['companion'] ?? '');
        $unavailable = cb_parse_csv_ids($_POST['unavailable'] ?? '');
        
        ob_start();
        ?>
        <div class="cb-seat-preview-grid">
            <?php for ($r = 0; $r < $rows; $r++): ?>
                <div class="seat-row">
                    <?php for ($c = 0; $c < $cols; $c++):
                        $seat_id = cb_seat_id($r, $c);
                        $classes = ['seat-preview'];
                        
                        if (in_array($seat_id, $wheelchair)) $classes[] = 'wheelchair';
                        elseif (in_array($seat_id, $companion)) $classes[] = 'companion';
                        elseif (in_array($seat_id, $unavailable)) $classes[] = 'unavailable';
                        else $classes[] = 'standard';
                        ?>
                        <span class="<?php echo implode(' ', $classes); ?>" title="<?php echo esc_attr($seat_id); ?>">
                            <?php echo esc_html($seat_id); ?>
                        </span>
                    <?php endfor; ?>
                </div>
            <?php endfor; ?>
        </div>
        <?php
        $html = ob_get_clean();
        
        wp_send_json_success([
            'html' => $html,
            'total_seats' => $rows * $cols,
            'wheelchair_count' => count($wheelchair),
            'companion_count' => count($companion),
            'unavailable_count' => count($unavailable)
        ]);
    }
    
    /**
     * Verify AJAX nonce
     */
    private function verify_nonce() {
        if (!wp_verify_nonce($_POST['nonce'] ?? '', 'cb_nonce')) {
            wp_send_json_error(__('Security check failed.', 'cinema-booking'));
        }
    }
}