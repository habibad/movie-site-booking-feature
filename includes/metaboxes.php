<?php
/**
 * Admin Metaboxes for Cinema Booking Pro
 */

if (!defined('ABSPATH')) {
    exit;
}

class CB_Metaboxes {
    
    public function __construct() {
        add_action('add_meta_boxes', [$this, 'add_movie_metaboxes']);
        add_action('add_meta_boxes', [$this, 'add_product_metaboxes']);
        add_action('save_post_movies', [$this, 'save_movie_meta']);
        add_action('woocommerce_admin_process_product_object', [$this, 'save_product_meta']);
        add_filter('woocommerce_product_data_tabs', [$this, 'add_showtime_tab']);
        add_action('woocommerce_product_data_panels', [$this, 'showtime_tab_content']);
    }
    
    /**
     * Add movie metaboxes
     */
    public function add_movie_metaboxes() {
        add_meta_box(
            'cb_movie_details',
            __('Movie Details', 'cinema-booking'),
            [$this, 'movie_details_callback'],
            'movies',
            'normal',
            'high'
        );
        
        add_meta_box(
            'cb_movie_media',
            __('Movie Media', 'cinema-booking'),
            [$this, 'movie_media_callback'],
            'movies',
            'side',
            'default'
        );
        
        add_meta_box(
            'cb_movie_showtimes',
            __('Showtimes', 'cinema-booking'),
            [$this, 'movie_showtimes_callback'],
            'movies',
            'normal',
            'default'
        );
    }
    
    /**
     * Movie details metabox
     */
    public function movie_details_callback($post) {
        wp_nonce_field('cb_movie_meta', 'cb_movie_meta_nonce');
        
        $fields = [
            'runtime' => get_post_meta($post->ID, '_cb_runtime', true),
            'rating' => get_post_meta($post->ID, '_cb_rating', true),
            'release_date' => get_post_meta($post->ID, '_cb_release_date', true),
            'genre' => get_post_meta($post->ID, '_cb_genre', true),
            'director' => get_post_meta($post->ID, '_cb_director', true),
            'producer' => get_post_meta($post->ID, '_cb_producer', true),
            'cast' => get_post_meta($post->ID, '_cb_cast', true),
            'duration_minutes' => get_post_meta($post->ID, '_cb_duration_minutes', true),
            'imdb_rating' => get_post_meta($post->ID, '_cb_imdb_rating', true),
            'country' => get_post_meta($post->ID, '_cb_country', true),
            'year' => get_post_meta($post->ID, '_cb_year', true),
        ];
        ?>
        <style>
        .cb-field { margin-bottom: 15px; }
        .cb-field label { display: block; font-weight: 600; margin-bottom: 5px; }
        .cb-field input, .cb-field select, .cb-field textarea { width: 100%; max-width: 400px; }
        .cb-field textarea { height: 80px; }
        .cb-field-row { display: flex; gap: 20px; flex-wrap: wrap; }
        .cb-field-half { flex: 1; min-width: 250px; }
        </style>
        
        <div class="cb-field-row">
            <div class="cb-field cb-field-half">
                <label for="cb_runtime"><?php _e('Runtime (e.g. 2h 35m)', 'cinema-booking'); ?></label>
                <input type="text" id="cb_runtime" name="cb_runtime" value="<?php echo esc_attr($fields['runtime']); ?>" placeholder="2h 35m">
            </div>
            <div class="cb-field cb-field-half">
                <label for="cb_duration_minutes"><?php _e('Duration (minutes)', 'cinema-booking'); ?></label>
                <input type="number" id="cb_duration_minutes" name="cb_duration_minutes" value="<?php echo esc_attr($fields['duration_minutes']); ?>" placeholder="155" min="1">
            </div>
        </div>
        
        <div class="cb-field-row">
            <div class="cb-field cb-field-half">
                <label for="cb_rating"><?php _e('MPAA Rating', 'cinema-booking'); ?></label>
                <select id="cb_rating" name="cb_rating">
                    <option value=""><?php _e('Select Rating', 'cinema-booking'); ?></option>
                    <?php 
                    $ratings = ['G', 'PG', 'PG-13', 'R', 'NC-17', 'NR'];
                    foreach ($ratings as $rating) {
                        echo '<option value="' . esc_attr($rating) . '"' . selected($fields['rating'], $rating, false) . '>' . esc_html($rating) . '</option>';
                    }
                    ?>
                </select>
            </div>
            <div class="cb-field cb-field-half">
                <label for="cb_release_date"><?php _e('Release Date', 'cinema-booking'); ?></label>
                <input type="date" id="cb_release_date" name="cb_release_date" value="<?php echo esc_attr($fields['release_date']); ?>">
            </div>
        </div>
        
        <div class="cb-field-row">
            <div class="cb-field cb-field-half">
                <label for="cb_year"><?php _e('Year', 'cinema-booking'); ?></label>
                <input type="number" id="cb_year" name="cb_year" value="<?php echo esc_attr($fields['year']); ?>" placeholder="2025" min="1900" max="2030">
            </div>
            <div class="cb-field cb-field-half">
                <label for="cb_country"><?php _e('Country', 'cinema-booking'); ?></label>
                <input type="text" id="cb_country" name="cb_country" value="<?php echo esc_attr($fields['country']); ?>" placeholder="USA">
            </div>
        </div>
        
        <div class="cb-field">
            <label for="cb_genre"><?php _e('Genre', 'cinema-booking'); ?></label>
            <input type="text" id="cb_genre" name="cb_genre" value="<?php echo esc_attr($fields['genre']); ?>" placeholder="Action, Adventure, Animation">
        </div>
        
        <div class="cb-field">
            <label for="cb_director"><?php _e('Director', 'cinema-booking'); ?></label>
            <input type="text" id="cb_director" name="cb_director" value="<?php echo esc_attr($fields['director']); ?>" placeholder="John Doe">
        </div>
        
        <div class="cb-field">
            <label for="cb_producer"><?php _e('Producer', 'cinema-booking'); ?></label>
            <input type="text" id="cb_producer" name="cb_producer" value="<?php echo esc_attr($fields['producer']); ?>" placeholder="Jane Smith">
        </div>
        
        <div class="cb-field">
            <label for="cb_cast"><?php _e('Cast (comma separated)', 'cinema-booking'); ?></label>
            <textarea id="cb_cast" name="cb_cast" placeholder="Actor 1, Actor 2, Actor 3"><?php echo esc_textarea($fields['cast']); ?></textarea>
        </div>
        
        <div class="cb-field">
            <label for="cb_imdb_rating"><?php _e('IMDb Rating', 'cinema-booking'); ?></label>
            <input type="number" id="cb_imdb_rating" name="cb_imdb_rating" value="<?php echo esc_attr($fields['imdb_rating']); ?>" placeholder="8.5" min="0" max="10" step="0.1">
        </div>
        <?php
    }
    
    /**
     * Movie media metabox
     */
    public function movie_media_callback($post) {
        $trailer_url = get_post_meta($post->ID, '_cb_trailer_url', true);
        $banner_image = get_post_meta($post->ID, '_cb_banner_image', true);
        ?>
        <div class="cb-field">
            <label for="cb_trailer_url"><?php _e('Trailer URL', 'cinema-booking'); ?></label>
            <input type="url" id="cb_trailer_url" name="cb_trailer_url" value="<?php echo esc_attr($trailer_url); ?>" placeholder="https://youtube.com/watch?v=...">
        </div>
        
        <div class="cb-field">
            <label for="cb_banner_image"><?php _e('Banner Image ID', 'cinema-booking'); ?></label>
            <input type="number" id="cb_banner_image" name="cb_banner_image" value="<?php echo esc_attr($banner_image); ?>" placeholder="Media ID">
            <p class="description"><?php _e('Upload banner image to Media Library and enter the attachment ID here.', 'cinema-booking'); ?></p>
        </div>
        <?php
    }
    
    /**
     * Movie showtimes metabox
     */
    public function movie_showtimes_callback($post) {
        $showtimes = cb_get_movie_showtimes($post->ID);
        ?>
        <div class="cb-showtimes-list">
            <?php if ($showtimes): ?>
                <table class="wp-list-table widefat fixed striped">
                    <thead>
                        <tr>
                            <th><?php _e('Date & Time', 'cinema-booking'); ?></th>
                            <th><?php _e('Language', 'cinema-booking'); ?></th>
                            <th><?php _e('Available Seats', 'cinema-booking'); ?></th>
                            <th><?php _e('Actions', 'cinema-booking'); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($showtimes as $showtime): 
                            $datetime = get_post_meta($showtime->ID, '_cb_show_datetime', true);
                            $language = get_post_meta($showtime->ID, '_cb_language', true);
                            $available = get_post_meta($showtime->ID, '_cb_available_seats', true);
                        ?>
                        <tr>
                            <td><?php echo esc_html(cb_human_datetime($datetime)); ?></td>
                            <td><?php echo esc_html($language); ?></td>
                            <td><?php echo esc_html($available ?: '0'); ?></td>
                            <td>
                                <a href="<?php echo get_edit_post_link($showtime->ID); ?>" class="button button-small">
                                    <?php _e('Edit', 'cinema-booking'); ?>
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p><?php _e('No showtimes created yet. Create products and assign them to this movie.', 'cinema-booking'); ?></p>
            <?php endif; ?>
            
            <p style="margin-top: 15px;">
                <a href="<?php echo admin_url('post-new.php?post_type=product'); ?>" class="button button-primary">
                    <?php _e('Add New Showtime', 'cinema-booking'); ?>
                </a>
            </p>
        </div>
        <?php
    }
    
    /**
     * Save movie meta
     */
    public function save_movie_meta($post_id) {
        if (!isset($_POST['cb_movie_meta_nonce']) || !wp_verify_nonce($_POST['cb_movie_meta_nonce'], 'cb_movie_meta')) {
            return;
        }
        
        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
            return;
        }
        
        if (!current_user_can('edit_post', $post_id)) {
            return;
        }
        
        $fields = [
            '_cb_runtime' => sanitize_text_field($_POST['cb_runtime'] ?? ''),
            '_cb_rating' => sanitize_text_field($_POST['cb_rating'] ?? ''),
            '_cb_release_date' => sanitize_text_field($_POST['cb_release_date'] ?? ''),
            '_cb_genre' => sanitize_text_field($_POST['cb_genre'] ?? ''),
            '_cb_director' => sanitize_text_field($_POST['cb_director'] ?? ''),
            '_cb_producer' => sanitize_text_field($_POST['cb_producer'] ?? ''),
            '_cb_cast' => sanitize_textarea_field($_POST['cb_cast'] ?? ''),
            '_cb_duration_minutes' => absint($_POST['cb_duration_minutes'] ?? 0),
            '_cb_imdb_rating' => floatval($_POST['cb_imdb_rating'] ?? 0),
            '_cb_country' => sanitize_text_field($_POST['cb_country'] ?? ''),
            '_cb_year' => absint($_POST['cb_year'] ?? 0),
            '_cb_trailer_url' => esc_url_raw($_POST['cb_trailer_url'] ?? ''),
            '_cb_banner_image' => absint($_POST['cb_banner_image'] ?? 0),
        ];
        
        foreach ($fields as $key => $value) {
            if ($value !== '') {
                update_post_meta($post_id, $key, $value);
            } else {
                delete_post_meta($post_id, $key);
            }
        }
    }
    
    /**
     * Add product metaboxes
     */
    public function add_product_metaboxes() {
        add_meta_box(
            'cb_seat_map_preview',
            __('Seat Map Preview', 'cinema-booking'),
            [$this, 'seat_map_preview_callback'],
            'product',
            'normal',
            'default'
        );
    }
    
    /**
     * Add showtime tab to product data
     */
    public function add_showtime_tab($tabs) {
        $tabs['cb_showtime'] = [
            'label' => __('Showtime', 'cinema-booking'),
            'target' => 'cb_showtime_data',
            'class' => ['show_if_simple', 'show_if_virtual', 'show_if_downloadable'],
            'priority' => 25,
        ];
        return $tabs;
    }
    
    /**
     * Showtime tab content
     */
    public function showtime_tab_content() {
        global $post;
        
        $movies = get_posts([
            'post_type' => 'movies',
            'numberposts' => -1,
            'orderby' => 'title',
            'order' => 'ASC'
        ]);
        
        $movie_options = ['' => __('— Select Movie —', 'cinema-booking')];
        foreach ($movies as $movie) {
            $movie_options[$movie->ID] = $movie->post_title;
        }
        ?>
        <div id="cb_showtime_data" class="panel woocommerce_options_panel hidden">
            <div class="options_group">
                <h3><?php _e('Movie & Schedule', 'cinema-booking'); ?></h3>
                
                <?php
                woocommerce_wp_select([
                    'id' => '_cb_movie_id',
                    'label' => __('Movie', 'cinema-booking'),
                    'description' => __('Select the movie for this showtime.', 'cinema-booking'),
                    'options' => $movie_options,
                ]);
                
                woocommerce_wp_text_input([
                    'id' => '_cb_show_datetime',
                    'label' => __('Show Date & Time', 'cinema-booking'),
                    'description' => __('Format: YYYY-MM-DD HH:MM (e.g. 2025-09-16 14:30)', 'cinema-booking'),
                    'placeholder' => '2025-09-16 14:30',
                    'type' => 'datetime-local',
                    'custom_attributes' => [
                        'step' => '900' // 15 minute intervals
                    ]
                ]);
                
                woocommerce_wp_text_input([
                    'id' => '_cb_language',
                    'label' => __('Language', 'cinema-booking'),
                    'description' => __('e.g. English Dubbed, Japanese with Subtitles', 'cinema-booking'),
                    'placeholder' => 'English Dubbed',
                ]);
                
                woocommerce_wp_text_input([
                    'id' => '_cb_subtitles',
                    'label' => __('Subtitles', 'cinema-booking'),
                    'description' => __('e.g. English Subtitles, No Subtitles', 'cinema-booking'),
                    'placeholder' => 'English Subtitles',
                ]);
                
                woocommerce_wp_select([
                    'id' => '_cb_screen_type',
                    'label' => __('Screen Type', 'cinema-booking'),
                    'options' => [
                        'standard' => __('Standard', 'cinema-booking'),
                        'imax' => __('IMAX', 'cinema-booking'),
                        '3d' => __('3D', 'cinema-booking'),
                        'vip' => __('VIP', 'cinema-booking'),
                    ]
                ]);
                ?>
            </div>
            
            <div class="options_group">
                <h3><?php _e('Seat Configuration', 'cinema-booking'); ?></h3>
                
                <?php
                woocommerce_wp_text_input([
                    'id' => '_cb_rows',
                    'label' => __('Seat Rows', 'cinema-booking'),
                    'description' => __('Number of seat rows (e.g. 8)', 'cinema-booking'),
                    'type' => 'number',
                    'custom_attributes' => ['min' => '1', 'max' => '20'],
                    'value' => get_post_meta($post->ID, '_cb_rows', true) ?: '8'
                ]);
                
                woocommerce_wp_text_input([
                    'id' => '_cb_cols',
                    'label' => __('Seat Columns', 'cinema-booking'),
                    'description' => __('Number of seats per row (e.g. 12)', 'cinema-booking'),
                    'type' => 'number',
                    'custom_attributes' => ['min' => '1', 'max' => '30'],
                    'value' => get_post_meta($post->ID, '_cb_cols', true) ?: '12'
                ]);
                
                woocommerce_wp_textarea_input([
                    'id' => '_cb_wheelchair_seats',
                    'label' => __('Wheelchair Accessible Seats', 'cinema-booking'),
                    'description' => __('Comma-separated seat IDs (e.g. C5,C6,D5,D6)', 'cinema-booking'),
                    'placeholder' => 'C5,C6,D5,D6',
                ]);
                
                woocommerce_wp_textarea_input([
                    'id' => '_cb_companion_seats',
                    'label' => __('Companion Seats', 'cinema-booking'),
                    'description' => __('Seats adjacent to wheelchair seats (e.g. C4,C7,D4,D7)', 'cinema-booking'),
                    'placeholder' => 'C4,C7,D4,D7',
                ]);
                
                woocommerce_wp_textarea_input([
                    'id' => '_cb_unavailable_seats',
                    'label' => __('Unavailable Seats', 'cinema-booking'),
                    'description' => __('Permanently unavailable seats (e.g. A1,A2,H11,H12)', 'cinema-booking'),
                    'placeholder' => 'A1,A2,H11,H12',
                ]);
                ?>
                
                <p class="form-field">
                    <span class="description">
                        <?php _e('Booked seats are automatically managed when orders are completed.', 'cinema-booking'); ?>
                    </span>
                </p>
            </div>
        </div>
        <?php
    }
    
    /**
     * Seat map preview metabox
     */
    public function seat_map_preview_callback($post) {
        $movie_id = get_post_meta($post->ID, '_cb_movie_id', true);
        if (!$movie_id) {
            echo '<p>' . __('Select a movie in the Showtime tab to preview the seat map.', 'cinema-booking') . '</p>';
            return;
        }
        
        $rows = max(1, (int)get_post_meta($post->ID, '_cb_rows', true) ?: 8);
        $cols = max(1, (int)get_post_meta($post->ID, '_cb_cols', true) ?: 12);
        $wheelchair = cb_parse_csv_ids(get_post_meta($post->ID, '_cb_wheelchair_seats', true));
        $companion = cb_parse_csv_ids(get_post_meta($post->ID, '_cb_companion_seats', true));
        $unavailable = cb_parse_csv_ids(get_post_meta($post->ID, '_cb_unavailable_seats', true));
        $booked = cb_get_booked_seats($post->ID);
        ?>
        <div class="cb-seat-preview">
            <h4><?php _e('Seat Layout Preview', 'cinema-booking'); ?></h4>
            <div class="cb-preview-legend">
                <span class="legend-item"><span class="seat-sample standard"></span> <?php _e('Standard', 'cinema-booking'); ?></span>
                <span class="legend-item"><span class="seat-sample wheelchair"></span> <?php _e('Wheelchair', 'cinema-booking'); ?></span>
                <span class="legend-item"><span class="seat-sample companion"></span> <?php _e('Companion', 'cinema-booking'); ?></span>
                <span class="legend-item"><span class="seat-sample unavailable"></span> <?php _e('Unavailable', 'cinema-booking'); ?></span>
                <span class="legend-item"><span class="seat-sample booked"></span> <?php _e('Booked', 'cinema-booking'); ?></span>
            </div>
            <div class="cb-seat-grid-preview">
                <?php for ($r = 0; $r < $rows; $r++): ?>
                    <div class="seat-row">
                        <?php for ($c = 0; $c < $cols; $c++):
                            $seat_id = cb_seat_id($r, $c);
                            $classes = ['seat-preview'];
                            
                            if (in_array($seat_id, $wheelchair)) $classes[] = 'wheelchair';
                            elseif (in_array($seat_id, $companion)) $classes[] = 'companion';
                            elseif (in_array($seat_id, $unavailable)) $classes[] = 'unavailable';
                            elseif (in_array($seat_id, $booked)) $classes[] = 'booked';
                            else $classes[] = 'standard';
                            ?>
                            <span class="<?php echo implode(' ', $classes); ?>" title="<?php echo esc_attr($seat_id); ?>">
                                <?php echo esc_html($seat_id); ?>
                            </span>
                        <?php endfor; ?>
                    </div>
                <?php endfor; ?>
            </div>
            <p class="description">
                <?php printf(__('Total Seats: %d | Available: %d | Booked: %d', 'cinema-booking'), 
                    $rows * $cols, 
                    ($rows * $cols) - count($unavailable) - count($booked), 
                    count($booked)); ?>
            </p>
        </div>
        
        <style>
        .cb-preview-legend { margin: 10px 0; }
        .legend-item { display: inline-block; margin-right: 15px; font-size: 12px; }
        .seat-sample { display: inline-block; width: 12px; height: 12px; border: 1px solid #333; margin-right: 5px; }
        .seat-sample.standard { background: #fff; border-color: #0073aa; }
        .seat-sample.wheelchair { background: #ddd; border-color: #666; }
        .seat-sample.companion { background: #f0f0f0; border-color: #666; }
        .seat-sample.unavailable { background: #fff; border: 1px dashed #999; }
        .seat-sample.booked { background: #dc3545; border-color: #dc3545; }
        .cb-seat-grid-preview { background: #f9f9f9; padding: 15px; border: 1px solid #ddd; border-radius: 5px; }
        .seat-row { display: flex; gap: 3px; justify-content: center; margin: 5px 0; }
        .seat-preview { display: inline-block; width: 24px; height: 20px; border: 1px solid; text-align: center; font-size: 8px; line-height: 20px; border-radius: 3px; }
        .seat-preview.standard { background: #fff; border-color: #0073aa; color: #0073aa; }
        .seat-preview.wheelchair { background: #ddd; border-color: #666; color: #666; }
        .seat-preview.companion { background: #f0f0f0; border-color: #666; color: #666; }
        .seat-preview.unavailable { background: #fff; border: 1px dashed #999; color: #999; }
        .seat-preview.booked { background: #dc3545; border-color: #dc3545; color: #fff; }
        </style>
        <?php
    }
    
    /**
     * Save product meta
     */
    public function save_product_meta($product) {
        $fields = [
            '_cb_movie_id', '_cb_show_datetime', '_cb_language', '_cb_subtitles',
            '_cb_screen_type', '_cb_rows', '_cb_cols', '_cb_wheelchair_seats',
            '_cb_companion_seats', '_cb_unavailable_seats'
        ];
        
        foreach ($fields as $key) {
            $value = isset($_POST[$key]) ? wc_clean($_POST[$key]) : '';
            $product->update_meta_data($key, $value);
        }
        
        // Update seat counts after saving
        if ($product->get_id()) {
            cb_update_seat_counts($product->get_id());
        }
    }
}