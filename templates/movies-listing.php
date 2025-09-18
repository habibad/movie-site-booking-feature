<?php
/**
 * Movies Listing Template
 * Displays movie grid with tabs (Now Playing, Coming Soon, All)
 */

if (!defined('ABSPATH')) {
    exit;
}

$atts = $GLOBALS['CB_MOVIES_ATTS'] ?? [];
$active_tab = sanitize_key($_GET['tab'] ?? $atts['status'] ?? 'now');

// Tab definitions
$tabs = [
    'now' => __('Now Playing', 'cinema-booking'),
    'soon' => __('Coming Soon', 'cinema-booking'),
    'all' => __('All', 'cinema-booking'),
];

// Get movies based on active tab
$movies_query = cb_get_movies($active_tab, $atts['limit'] ?? 12);
?>

<div class="cb-movies-page">
    <?php if ($atts['show_search'] === 'yes'): ?>
        <div class="cb-movies-header">
            <div class="cb-page-title">
                <h1><?php _e('Movies', 'cinema-booking'); ?></h1>
                <p class="cb-subtitle"><?php _e('Browse the latest movies out now, advanced tickets, and movies coming soon to Cinépolis', 'cinema-booking'); ?></p>
            </div>
            
            <div class="cb-search-section">
                <?php echo do_shortcode('[cb_movie_search show_filters="no"]'); ?>
            </div>
        </div>
    <?php endif; ?>

    <?php if ($atts['show_tabs'] === 'yes'): ?>
        <div class="cb-movie-tabs">
            <?php foreach ($tabs as $tab_key => $tab_label): ?>
                <a href="<?php echo esc_url(add_query_arg('tab', $tab_key)); ?>" 
                   class="cb-tab <?php echo $active_tab === $tab_key ? 'active' : ''; ?>">
                    <?php echo esc_html($tab_label); ?>
                </a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <div class="cb-movies-grid">
        <?php if ($movies_query->have_posts()): ?>
            <div class="cb-movie-grid cb-columns-<?php echo esc_attr($atts['columns'] ?? 4); ?>">
                <?php while ($movies_query->have_posts()): $movies_query->the_post(); ?>
                    <div class="cb-movie-card">
                        <?php render_movie_card_content(get_the_ID()); ?>
                    </div>
                <?php endwhile; ?>
                <?php wp_reset_postdata(); ?>
            </div>
        <?php else: ?>
            <div class="cb-no-movies">
                <div class="cb-empty-state">
                    <div class="cb-empty-icon">🎬</div>
                    <h3><?php _e('No movies found', 'cinema-booking'); ?></h3>
                    <p><?php _e('There are no movies available in this category at the moment.', 'cinema-booking'); ?></p>
                </div>
            </div>
        <?php endif; ?>
    </div>
    
    <?php if ($movies_query->max_num_pages > 1): ?>
        <div class="cb-movies-pagination">
            <?php
            echo paginate_links([
                'total' => $movies_query->max_num_pages,
                'current' => max(1, get_query_var('paged')),
                'format' => '?paged=%#%&tab=' . $active_tab,
                'show_all' => false,
                'end_size' => 1,
                'mid_size' => 2,
                'prev_next' => true,
                'prev_text' => __('‹ Previous', 'cinema-booking'),
                'next_text' => __('Next ›', 'cinema-booking'),
                'type' => 'list'
            ]);
            ?>
        </div>
    <?php endif; ?>
</div>

<?php
/**
 * Render individual movie card content
 */
function render_movie_card_content($movie_id) {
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
?>