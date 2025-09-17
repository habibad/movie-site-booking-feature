<?php
/**
 * Helper Functions for Cinema Booking Pro
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Generate seat ID from row and column
 */
function cb_seat_id($row, $col) {
    return chr(65 + $row) . ($col + 1);
}

/**
 * Parse comma-separated seat IDs
 */
function cb_parse_csv_ids($str) {
    $str = trim((string)$str);
    if ($str === '') return [];
    $parts = array_map('trim', explode(',', $str));
    return array_filter($parts);
}

/**
 * Get booked seats for a showtime/product
 */
function cb_get_booked_seats($product_id) {
    $booked = get_post_meta($product_id, '_cb_booked_seats', true);
    if (!is_array($booked)) $booked = [];
    return $booked;
}

/**
 * Mark seats as booked for a showtime/product
 */
function cb_mark_seats_booked($product_id, array $seats) {
    $booked = cb_get_booked_seats($product_id);
    $booked = array_unique(array_merge($booked, $seats));
    update_post_meta($product_id, '_cb_booked_seats', array_values($booked));
    
    // Update seat counts
    cb_update_seat_counts($product_id);
}

/**
 * Update seat availability counts
 */
function cb_update_seat_counts($product_id) {
    $rows = max(1, (int)get_post_meta($product_id, '_cb_rows', true));
    $cols = max(1, (int)get_post_meta($product_id, '_cb_cols', true));
    $total_seats = $rows * $cols;
    
    $unavailable = count(cb_parse_csv_ids(get_post_meta($product_id, '_cb_unavailable_seats', true)));
    $booked = count(cb_get_booked_seats($product_id));
    $available = $total_seats - $unavailable - $booked;
    
    update_post_meta($product_id, '_cb_total_seats', $total_seats);
    update_post_meta($product_id, '_cb_available_seats', max(0, $available));
}

/**
 * Format datetime for display
 */
function cb_human_datetime($dt) {
    if (!$dt) return '';
    
    $timestamp = is_numeric($dt) ? $dt : strtotime($dt);
    if (!$timestamp) return $dt;
    
    $date_format = get_option('cb_date_format', 'M j, Y');
    $time_format = get_option('cb_time_format', 'g:i A');
    
    return date_i18n($date_format . ' ' . $time_format, $timestamp);
}

/**
 * Format date only
 */
function cb_human_date($dt) {
    if (!$dt) return '';
    
    $timestamp = is_numeric($dt) ? $dt : strtotime($dt);
    if (!$timestamp) return $dt;
    
    $date_format = get_option('cb_date_format', 'M j, Y');
    return date_i18n($date_format, $timestamp);
}

/**
 * Format time only
 */
function cb_human_time($dt) {
    if (!$dt) return '';
    
    $timestamp = is_numeric($dt) ? $dt : strtotime($dt);
    if (!$timestamp) return $dt;
    
    $time_format = get_option('cb_time_format', 'g:i A');
    return date_i18n($time_format, $timestamp);
}

/**
 * Get movie poster URL with fallback
 */
function cb_get_movie_poster($movie_id, $size = 'large') {
    $poster = get_the_post_thumbnail_url($movie_id, $size);
    
    if (!$poster) {
        $poster = CB_URL . 'assets/images/no-poster.jpg';
    }
    
    return $poster;
}

/**
 * Get movie runtime in readable format
 */
function cb_format_runtime($minutes) {
    if (!is_numeric($minutes) || $minutes <= 0) {
        return '';
    }
    
    $hours = floor($minutes / 60);
    $mins = $minutes % 60;
    
    if ($hours > 0) {
        return sprintf('%dh %dm', $hours, $mins);
    }
    
    return sprintf('%dm', $mins);
}

/**
 * Get seat type class
 */
function cb_get_seat_type($seat_id, $product_id) {
    $wheelchair = cb_parse_csv_ids(get_post_meta($product_id, '_cb_wheelchair_seats', true));
    $companion = cb_parse_csv_ids(get_post_meta($product_id, '_cb_companion_seats', true));
    $unavailable = cb_parse_csv_ids(get_post_meta($product_id, '_cb_unavailable_seats', true));
    $booked = cb_get_booked_seats($product_id);
    
    $classes = ['cb-seat'];
    
    if (in_array($seat_id, $wheelchair)) {
        $classes[] = 'wheelchair';
    }
    if (in_array($seat_id, $companion)) {
        $classes[] = 'companion';
    }
    if (in_array($seat_id, $unavailable)) {
        $classes[] = 'unavailable';
    }
    if (in_array($seat_id, $booked)) {
        $classes[] = 'reserved';
    }
    
    return implode(' ', $classes);
}

/**
 * Check if seat is available
 */
function cb_is_seat_available($seat_id, $product_id) {
    $unavailable = cb_parse_csv_ids(get_post_meta($product_id, '_cb_unavailable_seats', true));
    $booked = cb_get_booked_seats($product_id);
    
    return !in_array($seat_id, $unavailable) && !in_array($seat_id, $booked);
}

/**
 * Get booking fee
 */
function cb_get_booking_fee() {
    return (float)get_option('cb_booking_fee', 2.25);
}

/**
 * Format currency
 */
function cb_format_currency($amount) {
    $symbol = get_option('cb_currency_symbol', '$');
    return $symbol . number_format($amount, 2);
}

/**
 * Get showtimes for a movie
 */
function cb_get_movie_showtimes($movie_id, $limit = -1) {
    $args = [
        'post_type' => 'product',
        'post_status' => 'publish',
        'posts_per_page' => $limit,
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
    
    return get_posts($args);
}

/**
 * Get movies by status
 */
function cb_get_movies($status = 'all', $limit = -1) {
    $args = [
        'post_type' => 'movies',
        'post_status' => 'publish',
        'posts_per_page' => $limit,
        'orderby' => 'date',
        'order' => 'DESC'
    ];
    
    $now = current_time('Y-m-d');
    
    switch ($status) {
        case 'now':
            $args['meta_query'] = [
                [
                    'key' => '_cb_release_date',
                    'value' => $now,
                    'compare' => '<=',
                    'type' => 'DATE'
                ]
            ];
            break;
            
        case 'soon':
            $args['meta_query'] = [
                [
                    'key' => '_cb_release_date',
                    'value' => $now,
                    'compare' => '>',
                    'type' => 'DATE'
                ]
            ];
            break;
    }
    
    return new WP_Query($args);
}

/**
 * Get user bookings
 */
function cb_get_user_bookings($user_id = null, $limit = 20) {
    if (!$user_id) {
        $user_id = get_current_user_id();
    }
    
    if (!$user_id) {
        return [];
    }
    
    $orders = wc_get_orders([
        'customer' => $user_id,
        'limit' => $limit,
        'status' => ['processing', 'completed'],
        'orderby' => 'date',
        'order' => 'DESC'
    ]);
    
    $bookings = [];
    
    foreach ($orders as $order) {
        foreach ($order->get_items() as $item_id => $item) {
            $product_id = $item->get_product_id();
            $movie_id = get_post_meta($product_id, '_cb_movie_id', true);
            
            if ($movie_id) {
                $bookings[] = [
                    'order_id' => $order->get_id(),
                    'item_id' => $item_id,
                    'movie_title' => $item->get_meta('Movie'),
                    'showtime' => $item->get_meta('Showtime'),
                    'seat' => $item->get_meta('Seat'),
                    'date' => $order->get_date_created(),
                    'status' => $order->get_status(),
                    'total' => $order->get_total()
                ];
            }
        }
    }
    
    return $bookings;
}

/**
 * Generate QR code for ticket
 */
function cb_generate_ticket_qr($order_id, $item_id) {
    $data = base64_encode(json_encode([
        'order' => $order_id,
        'item' => $item_id,
        'site' => get_site_url(),
        'timestamp' => time()
    ]));
    
    // You can integrate with a QR code library here
    // For now, return a placeholder URL
    return "https://api.qrserver.com/v1/create-qr-code/?size=150x150&data=" . urlencode($data);
}

/**
 * Sanitize seat selection
 */
function cb_sanitize_seat($seat) {
    return sanitize_text_field(trim($seat));
}

/**
 * Validate seat format
 */
function cb_validate_seat_format($seat) {
    return preg_match('/^[A-Z]\d+$/', $seat);
}

/**
 * Render movie card content
 */
function cb_render_movie_card_content($movie_id) {
    $poster = cb_get_movie_poster($movie_id, 'large');
    $rating = get_post_meta($movie_id, '_cb_rating', true);
    $year = get_post_meta($movie_id, '_cb_year', true);
    $genre = get_post_meta($movie_id, '_cb_genre', true);
    $runtime = get_post_meta($movie_id, '_cb_runtime', true);
    $release_date = get_post_meta($movie_id, '_cb_release_date', true);
    $imdb_rating = get_post_meta($movie_id, '_cb_imdb_rating', true);
    
    // Check if movie is coming soon
    $is_coming_soon = $release_date && strtotime($release_date) > time();
    
    // Get first available showtime
    $showtimes = cb_get_movie_showtimes($movie_id, 1);
    $first_showtime = $showtimes ? $showtimes[0] : null;
    ?>
    
    <div class="cb-movie-poster-container">
        <div class="cb-movie-poster">
            <a href="<?php echo get_permalink($movie_id); ?>">
                <img src="<?php echo esc_url($poster); ?>" 
                     alt="<?php echo esc_attr(get_the_title($movie_id)); ?>" 
                     loading="lazy">
            </a>
            
            <?php if ($imdb_rating): ?>
                <div class="cb-rating-badge">
                    <span class="cb-star">★</span>
                    <span class="cb-rating-value"><?php echo esc_html($imdb_rating); ?></span>
                </div>
            <?php endif; ?>
            
            <?php if ($is_coming_soon): ?>
                <div class="cb-coming-soon-badge">
                    <?php _e('Coming Soon', 'cinema-booking'); ?>
                </div>
            <?php endif; ?>
        </div>
        
        <div class="cb-movie-overlay">
            <div class="cb-movie-actions">
                <a href="<?php echo get_permalink($movie_id); ?>" class="cb-btn cb-btn-outline">
                    <?php _e('View Details', 'cinema-booking'); ?>
                </a>
                
                <?php if ($first_showtime && !$is_coming_soon): ?>
                    <a href="<?php echo esc_url(add_query_arg('showtime_id', $first_showtime->ID, get_permalink(get_page_by_path('seat-selection')))); ?>" 
                       class="cb-btn cb-btn-primary">
                        <?php _e('Book Tickets', 'cinema-booking'); ?>
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <div class="cb-movie-info">
        <h3 class="cb-movie-title">
            <a href="<?php echo get_permalink($movie_id); ?>">
                <?php echo get_the_title($movie_id); ?>
            </a>
        </h3>
        
        <div class="cb-movie-meta">
            <?php if ($rating): ?>
                <span class="cb-meta-item cb-rating"><?php echo esc_html($rating); ?></span>
            <?php endif; ?>
            
            <?php if ($year): ?>
                <span class="cb-meta-item cb-year"><?php echo esc_html($year); ?></span>
            <?php endif; ?>
            
            <?php if ($runtime): ?>
                <span class="cb-meta-item cb-runtime"><?php echo esc_html($runtime); ?></span>
            <?php endif; ?>
        </div>
        
        <?php if ($genre): ?>
            <div class="cb-movie-genre"><?php echo esc_html($genre); ?></div>
        <?php endif; ?>
        
        <?php if ($release_date): ?>
            <div class="cb-movie-release">
                <?php if ($is_coming_soon): ?>
                    <?php printf(__('Releases %s', 'cinema-booking'), cb_human_date($release_date)); ?>
                <?php else: ?>
                    <?php printf(__('Released %s', 'cinema-booking'), cb_human_date($release_date)); ?>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
    <?php
}