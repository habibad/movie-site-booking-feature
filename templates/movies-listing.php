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
                        <?php cb_render_movie_card_content(get_the_ID()); ?>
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