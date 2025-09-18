<?php
/**
 * Single Movie Template
 * Displays detailed movie information and showtimes
 */

if (!defined('ABSPATH')) {
    exit;
}

// Get the movie ID from global variable or current post
$movie_id = $GLOBALS['CB_MOVIE_ID'] ?? get_the_ID();

// If we still don't have a valid movie ID, try to get it from the query
if (!$movie_id || get_post_type($movie_id) !== 'movies') {
    global $post;
    if ($post && $post->post_type === 'movies') {
        $movie_id = $post->ID;
    } else {
        // Fallback: try to get the current movie ID from the query
        $movie_id = get_queried_object_id();
        if (!$movie_id || get_post_type($movie_id) !== 'movies') {
            echo '<div class="cb-error"><p>' . __('Movie not found.', 'cinema-booking') . '</p></div>';
            return;
        }
    }
}

// Now we have a valid movie ID, set up the post data
setup_postdata(get_post($movie_id));

// Movie meta
$poster = cb_get_movie_poster($movie_id, 'large');
$banner = get_post_meta($movie_id, '_cb_banner_image', true);
$runtime = get_post_meta($movie_id, '_cb_runtime', true);
$duration_minutes = get_post_meta($movie_id, '_cb_duration_minutes', true);
$rating = get_post_meta($movie_id, '_cb_rating', true);
$release_date = get_post_meta($movie_id, '_cb_release_date', true);
$genre = get_post_meta($movie_id, '_cb_genre', true);
$director = get_post_meta($movie_id, '_cb_director', true);
$producer = get_post_meta($movie_id, '_cb_producer', true);
$cast = get_post_meta($movie_id, '_cb_cast', true);
$trailer = get_post_meta($movie_id, '_cb_trailer_url', true);
$imdb_rating = get_post_meta($movie_id, '_cb_imdb_rating', true);
$country = get_post_meta($movie_id, '_cb_country', true);
$year = get_post_meta($movie_id, '_cb_year', true);

// Get showtimes grouped by date
$showtimes = cb_get_movie_showtimes($movie_id);
$grouped_showtimes = [];

foreach ($showtimes as $showtime) {
    $datetime = get_post_meta($showtime->ID, '_cb_show_datetime', true);
    $date = date('Y-m-d', strtotime($datetime));
    $grouped_showtimes[$date][] = $showtime;
}

// Sort dates
ksort($grouped_showtimes);
?>

<div class="cb-movie-single">
    <!-- Movie Hero Section -->
    <div class="cb-movie-hero" <?php if ($banner): ?>style="background-image: url('<?php echo esc_url(wp_get_attachment_image_url($banner, 'full')); ?>');"<?php endif; ?>>
        <div class="cb-hero-overlay"></div>
        <div class="cb-hero-content">
            <div class="cb-movie-poster">
                <img src="<?php echo esc_url($poster); ?>" alt="<?php echo esc_attr(get_the_title($movie_id)); ?>">
            </div>
            
            <div class="cb-movie-details">
                <div class="cb-movie-header">
                    <h1 class="cb-movie-title"><?php echo get_the_title($movie_id); ?></h1>
                    
                    <div class="cb-movie-badges">
                        <?php if ($release_date): ?>
                            <span class="cb-badge cb-release-date">
                                <?php printf(__('Release Date %s', 'cinema-booking'), cb_human_date($release_date)); ?>
                            </span>
                        <?php endif; ?>
                        
                        <?php if ($rating): ?>
                            <span class="cb-badge cb-rating"><?php echo esc_html($rating); ?></span>
                        <?php endif; ?>
                        
                        <?php if ($runtime): ?>
                            <span class="cb-badge cb-runtime"><?php echo esc_html($runtime); ?></span>
                        <?php endif; ?>
                    </div>
                </div>
                
                <div class="cb-movie-meta-row">
                    <?php if ($genre): ?>
                        <span class="cb-meta-item"><?php echo esc_html($genre); ?></span>
                    <?php endif; ?>
                    
                    <?php if ($year): ?>
                        <span class="cb-meta-item"><?php echo esc_html($year); ?></span>
                    <?php endif; ?>
                    
                    <?php if ($country): ?>
                        <span class="cb-meta-item"><?php echo esc_html($country); ?></span>
                    <?php endif; ?>
                </div>
                
                <?php if ($imdb_rating): ?>
                    <div class="cb-imdb-rating">
                        <span class="cb-star">★</span>
                        <span class="cb-rating-value"><?php echo esc_html($imdb_rating); ?></span>
                        <span class="cb-rating-label"><?php _e('IMDb', 'cinema-booking'); ?></span>
                    </div>
                <?php endif; ?>
                
                <div class="cb-movie-overview">
                    <?php echo wpautop(get_post_field('post_content', $movie_id)); ?>
                </div>
                
                <div class="cb-movie-actions">
                    <?php if ($trailer): ?>
                        <a href="<?php echo esc_url($trailer); ?>" target="_blank" rel="noopener" class="cb-btn cb-btn-trailer">
                            <span class="cb-play-icon">▶</span>
                            <?php _e('Watch Trailer', 'cinema-booking'); ?>
                        </a>
                    <?php endif; ?>
                    
                    <button class="cb-btn cb-btn-outline cb-btn-wishlist" data-movie-id="<?php echo esc_attr($movie_id); ?>">
                        <span class="cb-heart-icon">♡</span>
                        <?php _e('Add to Wishlist', 'cinema-booking'); ?>
                    </button>
                    
                    <button class="cb-btn cb-btn-outline cb-btn-share" data-url="<?php echo esc_url(get_permalink($movie_id)); ?>">
                        <span class="cb-share-icon">↗</span>
                        <?php _e('Share', 'cinema-booking'); ?>
                    </button>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Movie Information -->
    <div class="cb-movie-info-section">
        <div class="cb-container">
            <div class="cb-info-grid">
                <div class="cb-info-main">
                    <!-- Synopsis -->
                    <?php if (get_post_field('post_excerpt', $movie_id)): ?>
                        <div class="cb-info-block">
                            <h3><?php _e('Overview', 'cinema-booking'); ?></h3>
                            <p><?php echo get_post_field('post_excerpt', $movie_id); ?></p>
                        </div>
                    <?php endif; ?>
                    
                    <!-- Cast & Crew -->
                    <div class="cb-info-block">
                        <h3><?php _e('Cast & Crew', 'cinema-booking'); ?></h3>
                        <div class="cb-crew-list">
                            <?php if ($director): ?>
                                <div class="cb-crew-item">
                                    <strong><?php _e('Director', 'cinema-booking'); ?></strong>
                                    <span><?php echo esc_html($director); ?></span>
                                </div>
                            <?php endif; ?>
                            
                            <?php if ($producer): ?>
                                <div class="cb-crew-item">
                                    <strong><?php _e('Producer', 'cinema-booking'); ?></strong>
                                    <span><?php echo esc_html($producer); ?></span>
                                </div>
                            <?php endif; ?>
                            
                            <?php if ($cast): ?>
                                <div class="cb-crew-item cb-cast-item">
                                    <strong><?php _e('Cast', 'cinema-booking'); ?></strong>
                                    <span><?php echo esc_html($cast); ?></span>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                
                <!-- Sidebar Info -->
                <div class="cb-info-sidebar">
                    <div class="cb-movie-stats">
                        <h3><?php _e('Movie Details', 'cinema-booking'); ?></h3>
                        
                        <?php if ($runtime): ?>
                            <div class="cb-stat-item">
                                <span class="cb-stat-label"><?php _e('Runtime', 'cinema-booking'); ?></span>
                                <span class="cb-stat-value"><?php echo esc_html($runtime); ?></span>
                            </div>
                        <?php endif; ?>
                        
                        <?php if ($rating): ?>
                            <div class="cb-stat-item">
                                <span class="cb-stat-label"><?php _e('Rating', 'cinema-booking'); ?></span>
                                <span class="cb-stat-value"><?php echo esc_html($rating); ?></span>
                            </div>
                        <?php endif; ?>
                        
                        <?php if ($genre): ?>
                            <div class="cb-stat-item">
                                <span class="cb-stat-label"><?php _e('Genre', 'cinema-booking'); ?></span>
                                <span class="cb-stat-value"><?php echo esc_html($genre); ?></span>
                            </div>
                        <?php endif; ?>
                        
                        <?php if ($release_date): ?>
                            <div class="cb-stat-item">
                                <span class="cb-stat-label"><?php _e('Release Date', 'cinema-booking'); ?></span>
                                <span class="cb-stat-value"><?php echo cb_human_date($release_date); ?></span>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Showtimes Section -->
    <div class="cb-showtimes-section">
        <div class="cb-container">
            <div class="cb-showtimes-header">
                <h2><?php _e('Showtimes', 'cinema-booking'); ?></h2>
                
                <div class="cb-showtimes-filters">
                    <button class="cb-filter-btn active" data-filter="all">
                        <?php _e('All', 'cinema-booking'); ?>
                    </button>
                    <button class="cb-filter-btn" data-filter="today">
                        <?php _e('Today', 'cinema-booking'); ?>
                    </button>
                    <button class="cb-filter-btn" data-filter="tomorrow">
                        <?php _e('Tomorrow', 'cinema-booking'); ?>
                    </button>
                </div>
            </div>
            
            <?php if ($grouped_showtimes): ?>
                <div class="cb-showtimes-list">
                    <?php foreach ($grouped_showtimes as $date => $date_showtimes): 
                        $date_obj = DateTime::createFromFormat('Y-m-d', $date);
                        $today = date('Y-m-d');
                        $tomorrow = date('Y-m-d', strtotime('+1 day'));
                        
                        $date_classes = ['cb-showtime-date'];
                        if ($date === $today) $date_classes[] = 'today';
                        if ($date === $tomorrow) $date_classes[] = 'tomorrow';
                    ?>
                        <div class="<?php echo implode(' ', $date_classes); ?>">
                            <div class="cb-date-header">
                                <h3><?php echo $date_obj->format('l, M j, Y'); ?></h3>
                                <?php if ($date === $today): ?>
                                    <span class="cb-date-badge"><?php _e('Today', 'cinema-booking'); ?></span>
                                <?php elseif ($date === $tomorrow): ?>
                                    <span class="cb-date-badge"><?php _e('Tomorrow', 'cinema-booking'); ?></span>
                                <?php endif; ?>
                            </div>
                            
                            <div class="cb-showtime-grid">
                                <?php foreach ($date_showtimes as $showtime): 
                                    $product = wc_get_product($showtime->ID);
                                    $datetime = get_post_meta($showtime->ID, '_cb_show_datetime', true);
                                    $language = get_post_meta($showtime->ID, '_cb_language', true);
                                    $subtitles = get_post_meta($showtime->ID, '_cb_subtitles', true);
                                    $screen_type = get_post_meta($showtime->ID, '_cb_screen_type', true);
                                    $available_seats = get_post_meta($showtime->ID, '_cb_available_seats', true);
                                    
                                    $seat_url = add_query_arg('showtime_id', $showtime->ID, get_permalink(get_page_by_path('seat-selection')));
                                ?>
                                    <div class="cb-showtime-card <?php echo $screen_type ? 'cb-' . $screen_type : ''; ?>">
                                        <div class="cb-showtime-time">
                                            <?php echo cb_human_time($datetime); ?>
                                        </div>
                                        
                                        <div class="cb-showtime-details">
                                            <?php if ($language): ?>
                                                <div class="cb-showtime-lang"><?php echo esc_html($language); ?></div>
                                            <?php endif; ?>
                                            
                                            <?php if ($subtitles): ?>
                                                <div class="cb-showtime-sub"><?php echo esc_html($subtitles); ?></div>
                                            <?php endif; ?>
                                            
                                            <?php if ($screen_type && $screen_type !== 'standard'): ?>
                                                <div class="cb-screen-type cb-screen-<?php echo esc_attr($screen_type); ?>">
                                                    <?php echo esc_html(ucfirst($screen_type)); ?>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                        
                                        <div class="cb-showtime-info">
                                            <div class="cb-price">
                                                <?php echo cb_format_currency($product->get_price()); ?>
                                            </div>
                                            
                                            <div class="cb-seats-info">
                                                <span class="cb-seats-count"><?php echo esc_html($available_seats); ?></span>
                                                <?php _e('seats left', 'cinema-booking'); ?>
                                            </div>
                                        </div>
                                        
                                        <div class="cb-showtime-action">
                                            <?php if ($available_seats > 0): ?>
                                                <a href="<?php echo esc_url($seat_url); ?>" class="cb-btn cb-btn-primary cb-btn-small">
                                                    <?php _e('Select Seats', 'cinema-booking'); ?>
                                                </a>
                                            <?php else: ?>
                                                <button class="cb-btn cb-btn-disabled cb-btn-small" disabled>
                                                    <?php _e('Sold Out', 'cinema-booking'); ?>
                                                </button>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="cb-no-showtimes">
                    <div class="cb-empty-state">
                        <div class="cb-empty-icon">🎫</div>
                        <h3><?php _e('No showtimes available', 'cinema-booking'); ?></h3>
                        <p><?php _e('Showtimes for this movie are not yet scheduled. Please check back later.', 'cinema-booking'); ?></p>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php wp_reset_postdata(); ?>

<script>
jQuery(document).ready(function($) {
    // Showtime filters
    $('.cb-filter-btn').on('click', function() {
        $('.cb-filter-btn').removeClass('active');
        $(this).addClass('active');
        
        var filter = $(this).data('filter');
        $('.cb-showtime-date').show();
        
        if (filter === 'today') {
            $('.cb-showtime-date:not(.today)').hide();
        } else if (filter === 'tomorrow') {
            $('.cb-showtime-date:not(.tomorrow)').hide();
        }
    });
    
    // Wishlist functionality
    $('.cb-btn-wishlist').on('click', function() {
        var $btn = $(this);
        var movieId = $btn.data('movie-id');
        
        // Add wishlist logic here
        $btn.find('.cb-heart-icon').text('♥');
        $btn.text($btn.text().replace('Add to', 'Added to'));
    });
    
    // Share functionality
    $('.cb-btn-share').on('click', function() {
        var url = $(this).data('url');
        
        if (navigator.share) {
            navigator.share({
                title: document.title,
                url: url
            });
        } else {
            // Fallback - copy to clipboard
            navigator.clipboard.writeText(url).then(function() {
                alert('<?php _e('Link copied to clipboard!', 'cinema-booking'); ?>');
            });
        }
    });
});
</script>