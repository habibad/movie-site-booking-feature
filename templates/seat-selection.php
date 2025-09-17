<?php
/**
 * Seat Selection Template
 * Interactive seat map matching Cinépolis design from your images
 */

if (!defined('ABSPATH')) {
    exit;
}

$product_id = $GLOBALS['CB_SHOWTIME_ID'];
$product = wc_get_product($product_id);

if (!$product) {
    echo '<div class="cb-error"><p>' . __('Invalid showtime.', 'cinema-booking') . '</p></div>';
    return;
}

$movie_id = (int)$product->get_meta('_cb_movie_id');
$rows = max(1, (int)$product->get_meta('_cb_rows') ?: 8);
$cols = max(1, (int)$product->get_meta('_cb_cols') ?: 10);
$wheelchair = cb_parse_csv_ids($product->get_meta('_cb_wheelchair_seats'));
$companion = cb_parse_csv_ids($product->get_meta('_cb_companion_seats'));
$unavailable = cb_parse_csv_ids($product->get_meta('_cb_unavailable_seats'));
$booked = cb_get_booked_seats($product_id);

$movie_title = get_the_title($movie_id);
$poster = cb_get_movie_poster($movie_id, 'medium');
$datetime = $product->get_meta('_cb_show_datetime');
$language = $product->get_meta('_cb_language');
$subtitles = $product->get_meta('_cb_subtitles');
$screen_type = $product->get_meta('_cb_screen_type');
$available_count = get_post_meta($product_id, '_cb_available_seats', true);
?>

<div class="cb-seat-selection">
    <!-- Progress Steps -->
    <div class="cb-booking-progress">
        <div class="cb-step active">
            <span class="cb-step-number">1</span>
            <span class="cb-step-label"><?php _e('Seats', 'cinema-booking'); ?></span>
        </div>
        <div class="cb-step">
            <span class="cb-step-number">2</span>
            <span class="cb-step-label"><?php _e('Cart', 'cinema-booking'); ?></span>
        </div>
        <div class="cb-step">
            <span class="cb-step-number">3</span>
            <span class="cb-step-label"><?php _e('Payment', 'cinema-booking'); ?></span>
        </div>
    </div>

    <div class="cb-seat-layout">
        <!-- Left Panel - Movie Info -->
        <div class="cb-movie-panel">
            <div class="cb-movie-card-seat">
                <div class="cb-movie-poster-small">
                    <img src="<?php echo esc_url($poster); ?>" alt="<?php echo esc_attr($movie_title); ?>">
                </div>
                
                <div class="cb-movie-info-small">
                    <h3 class="cb-movie-title-small"><?php echo esc_html($movie_title); ?></h3>
                    
                    <div class="cb-movie-meta-small">
                        <div class="cb-meta-line">
                            <?php if ($screen_type && $screen_type !== 'standard'): ?>
                                <span class="cb-screen-badge cb-<?php echo esc_attr($screen_type); ?>">
                                    <?php echo esc_html(ucfirst($screen_type)); ?>
                                </span>
                            <?php endif; ?>
                        </div>
                        <div class="cb-meta-line"><?php echo cb_human_datetime($datetime); ?></div>
                        <div class="cb-meta-line"><?php echo esc_html($language); ?></div>
                    </div>
                </div>
            </div>
            
            <!-- Available Showtimes -->
            <div class="cb-time-slots">
                <h4><?php printf(__('Today, %s', 'cinema-booking'), cb_human_date($datetime)); ?></h4>
                
                <?php
                // Get other showtimes for same date
                $current_date = date('Y-m-d', strtotime($datetime));
                $other_times = wc_get_products([
                    'limit' => -1,
                    'meta_query' => [
                        [
                            'key' => '_cb_movie_id',
                            'value' => $movie_id,
                        ],
                        [
                            'key' => '_cb_show_datetime',
                            'value' => $current_date,
                            'compare' => 'LIKE'
                        ]
                    ]
                ]);
                ?>
                
                <div class="cb-time-buttons">
                    <?php foreach ($other_times as $time_product): 
                        $time_datetime = $time_product->get_meta('_cb_show_datetime');
                        $is_current = ($time_product->get_id() == $product_id);
                    ?>
                        <a href="<?php echo esc_url(add_query_arg('showtime_id', $time_product->get_id())); ?>" 
                           class="cb-time-btn <?php echo $is_current ? 'active' : ''; ?>">
                            <?php echo cb_human_time($time_datetime); ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
            
            <div class="cb-theater-info">
                <h4><?php _e('San Mateo', 'cinema-booking'); ?></h4>
                <p><?php _e('Screen 2', 'cinema-booking'); ?></p>
            </div>
        </div>
        
        <!-- Center - Seat Map -->
        <div class="cb-seat-area">
            <!-- Seat Legend -->
            <div class="cb-seat-legend">
                <div class="cb-legend-item">
                    <span class="cb-seat-sample cb-recliner"></span>
                    <span><?php _e('Recliner', 'cinema-booking'); ?></span>
                </div>
                <div class="cb-legend-item">
                    <span class="cb-seat-sample cb-wheelchair"></span>
                    <span><?php _e('Wheelchair', 'cinema-booking'); ?></span>
                </div>
                <div class="cb-legend-item">
                    <span class="cb-seat-sample cb-companion"></span>
                    <span><?php _e('Companion', 'cinema-booking'); ?></span>
                </div>
                <div class="cb-legend-item">
                    <span class="cb-seat-sample cb-reserved"></span>
                    <span><?php _e('Reserved', 'cinema-booking'); ?></span>
                </div>
                <div class="cb-legend-item">
                    <span class="cb-seat-sample cb-unavailable"></span>
                    <span><?php _e('Unavailable', 'cinema-booking'); ?></span>
                </div>
                <div class="cb-legend-item">
                    <span class="cb-legend-icon">ℹ</span>
                    <span><?php _e('Seat Legend', 'cinema-booking'); ?></span>
                </div>
            </div>

            <!-- Screen -->
            <div class="cb-screen">
                <div class="cb-screen-label"><?php _e('Screen', 'cinema-booking'); ?></div>
            </div>

            <!-- Seat Grid -->
            <div class="cb-seat-map" data-product-id="<?php echo esc_attr($product_id); ?>">
                <?php for ($r = 0; $r < $rows; $r++): ?>
                    <div class="cb-seat-row" data-row="<?php echo chr(65 + $r); ?>">
                        <?php for ($c = 0; $c < $cols; $c++):
                            $seat_id = cb_seat_id($r, $c);
                            $classes = ['cb-seat'];
                            $disabled = false;
                            
                            // Determine seat type and status
                            if (in_array($seat_id, $wheelchair)) {
                                $classes[] = 'cb-wheelchair';
                            } elseif (in_array($seat_id, $companion)) {
                                $classes[] = 'cb-companion';
                            } else {
                                $classes[] = 'cb-recliner'; // Default to recliner for standard seats
                            }
                            
                            if (in_array($seat_id, $unavailable)) {
                                $classes[] = 'cb-unavailable';
                                $disabled = true;
                            }
                            
                            if (in_array($seat_id, $booked)) {
                                $classes[] = 'cb-reserved';
                                $disabled = true;
                            }
                            ?>
                            <button type="button" 
                                    class="<?php echo implode(' ', $classes); ?>"
                                    data-seat="<?php echo esc_attr($seat_id); ?>"
                                    <?php echo $disabled ? 'disabled' : ''; ?>>
                                <span class="cb-seat-label"><?php echo esc_html($seat_id); ?></span>
                            </button>
                        <?php endfor; ?>
                    </div>
                <?php endfor; ?>
                
                <!-- Special Seats Section (if any) -->
                <?php if (!empty($wheelchair) || !empty($companion)): ?>
                    <div class="cb-special-seats-note">
                        <p><?php _e('Wheelchair accessible and companion seats are available.', 'cinema-booking'); ?></p>
                    </div>
                <?php endif; ?>
            </div>
            
            <!-- Seat Selection Controls -->
            <div class="cb-seat-controls">
                <div class="cb-zoom-controls">
                    <button class="cb-zoom-btn" data-action="zoom-out">−</button>
                    <button class="cb-zoom-btn" data-action="zoom-in">+</button>
                    <button class="cb-zoom-btn" data-action="fullscreen">⛶</button>
                </div>
                
                <div class="cb-selected-seat-info">
                    <span id="cb-selected-seat-display"><?php _e('Select a seat to continue', 'cinema-booking'); ?></span>
                </div>
            </div>
        </div>
        
        <!-- Right Panel - Cart -->
        <div class="cb-cart-panel">
            <div class="cb-cart-header">
                <h3><?php _e('Your Cart is Empty', 'cinema-booking'); ?></h3>
            </div>
            
            <div class="cb-cart-content" id="cb-cart-content">
                <div class="cb-empty-cart">
                    <p><?php _e('1 ticket', 'cinema-booking'); ?> • <?php echo cb_format_currency($product->get_price()); ?></p>
                </div>
            </div>
            
            <div class="cb-promo-section">
                <div class="cb-promo-input">
                    <input type="text" placeholder="<?php _e('Add Gift Card, Voucher, Promo Code', 'cinema-booking'); ?>" class="cb-promo-field">
                    <button class="cb-promo-btn"><?php _e('Apply', 'cinema-booking'); ?></button>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Bottom Action Bar -->
    <div class="cb-action-bar" id="cb-action-bar">
        <div class="cb-selected-info">
            <span id="cb-seat-info"><?php _e('Seats • ', 'cinema-booking'); ?><span id="cb-selected-count">0</span></span>
        </div>
        
        <button class="cb-continue-btn" id="cb-continue-btn" disabled>
            <?php _e('Select a seat to continue', 'cinema-booking'); ?>
        </button>
    </div>
</div>

<!-- Ticket Selection Modal -->
<div class="cb-modal-overlay" id="cb-ticket-modal">
    <div class="cb-modal">
        <div class="cb-modal-header">
            <h3><?php _e('Select your ticket', 'cinema-booking'); ?></h3>
            <button class="cb-modal-close">&times;</button>
        </div>
        
        <div class="cb-modal-content">
            <div class="cb-selected-seat-info">
                <p><?php _e('Seats Selected:', 'cinema-booking'); ?> <span id="cb-modal-seat"></span></p>
            </div>
            
            <div class="cb-ticket-types" id="cb-ticket-types">
                <!-- Ticket types will be loaded via AJAX -->
            </div>
            
            <div class="cb-member-options">
                <h4><?php _e('Would you like to purchase tickets for other members?', 'cinema-booking'); ?></h4>
                
                <div class="cb-member-buttons">
                    <button class="cb-member-btn" data-action="link">
                        <span class="cb-icon">🔗</span>
                        <?php _e('Link', 'cinema-booking'); ?>
                    </button>
                    <button class="cb-member-btn" data-action="card">
                        <span class="cb-icon">💳</span>
                        <?php _e('Card', 'cinema-booking'); ?>
                    </button>
                    <button class="cb-member-btn" data-action="email">
                        <span class="cb-icon">✉</span>
                        <?php _e('Email', 'cinema-booking'); ?>
                    </button>
                </div>
            </div>
        </div>
        
        <div class="cb-modal-footer">
            <button class="cb-btn cb-btn-secondary" id="cb-modal-cancel">
                <?php _e('Cancel', 'cinema-booking'); ?>
            </button>
            <button class="cb-btn cb-btn-primary" id="cb-add-to-cart" disabled>
                <?php _e('Add', 'cinema-booking'); ?>
            </button>
        </div>
    </div>
</div>

<script>
jQuery(document).ready(function($) {
    let selectedSeat = null;
    let selectedTicketType = null;
    
    // Seat selection
    $('.cb-seat:not(:disabled)').on('click', function() {
        const seat = $(this).data('seat');
        
        // Remove previous selection
        $('.cb-seat').removeClass('cb-selected');
        
        // Select new seat
        $(this).addClass('cb-selected');
        selectedSeat = seat;
        
        // Update UI
        updateSelectedSeatInfo(seat);
        enableContinueButton();
    });
    
    // Continue button
    $('#cb-continue-btn').on('click', function() {
        if (selectedSeat) {
            showTicketModal(selectedSeat);
        }
    });
    
    // Modal functionality
    function showTicketModal(seat) {
        $('#cb-modal-seat').text(seat);
        loadTicketTypes(seat);
        $('#cb-ticket-modal').addClass('active');
        $('body').addClass('cb-modal-open');
    }
    
    $('.cb-modal-close, #cb-modal-cancel').on('click', function() {
        $('#cb-ticket-modal').removeClass('active');
        $('body').removeClass('cb-modal-open');
    });
    
    // Load ticket types via AJAX
    function loadTicketTypes(seat) {
        $.post(cb_ajax.ajax_url, {
            action: 'cb_get_ticket_types',
            nonce: cb_ajax.nonce,
            product_id: <?php echo $product_id; ?>,
            seat_id: seat
        }, function(response) {
            if (response.success) {
                renderTicketTypes(response.data.ticket_types, response.data.booking_fee);
            }
        });
    }
    
    function renderTicketTypes(ticketTypes, bookingFee) {
        let html = '';
        
        for (let [key, type] of Object.entries(ticketTypes)) {
            html += `
                <div class="cb-ticket-option" data-type="${key}">
                    <div class="cb-ticket-info">
                        <div class="cb-ticket-name">${type.name}</div>
                        <div class="cb-ticket-details">${type.special ? '<?php _e('Cinepolis Rewards Member', 'cinema-booking'); ?>' : '<?php _e('Seat', 'cinema-booking'); ?> ' + selectedSeat}</div>
                    </div>
                    <div class="cb-ticket-pricing">
                        <div class="cb-base-price">${type.formatted_total}</div>
                        <div class="cb-price-breakdown">(${type.formatted_price} + ${cb_ajax.formatted_booking_fee})</div>
                    </div>
                    <button class="cb-add-ticket-btn" data-type="${key}"><?php _e('Add', 'cinema-booking'); ?></button>
                </div>
            `;
        }
        
        $('#cb-ticket-types').html(html);
    }
    
    // Ticket type selection
    $(document).on('click', '.cb-add-ticket-btn', function() {
        const ticketType = $(this).data('type');
        selectedTicketType = ticketType;
        
        $('.cb-ticket-option').removeClass('selected');
        $(this).closest('.cb-ticket-option').addClass('selected');
        
        $('#cb-add-to-cart').prop('disabled', false);
    });
    
    // Add to cart
    $('#cb-add-to-cart').on('click', function() {
        if (selectedSeat && selectedTicketType) {
            addToCart(selectedSeat, selectedTicketType);
        }
    });
    
    function addToCart(seat, ticketType) {
        const form = $('<form>', {
            method: 'POST',
            action: '<?php echo esc_url(wc_get_cart_url()); ?>'
        });
        
        form.append($('<input>', {
            type: 'hidden',
            name: 'add-to-cart',
            value: <?php echo $product_id; ?>
        }));
        
        form.append($('<input>', {
            type: 'hidden',
            name: 'cb_seat',
            value: seat
        }));
        
        form.append($('<input>', {
            type: 'hidden',
            name: 'cb_ticket_type',
            value: ticketType
        }));
        
        $('body').append(form);
        form.submit();
    }
    
    function updateSelectedSeatInfo(seat) {
        $('#cb-selected-seat-display').text('<?php _e('Seat Selected:', 'cinema-booking'); ?> ' + seat);
        $('#cb-selected-count').text('1');
        $('#cb-seat-info').show();
        
        // Update cart panel
        $('#cb-cart-content').html(`
            <div class="cb-cart-item">
                <div class="cb-cart-movie">
                    <img src="<?php echo esc_url($poster); ?>" alt="">
                    <div class="cb-cart-details">
                        <h4><?php echo esc_js($movie_title); ?></h4>
                        <p><?php echo esc_js(cb_human_datetime($datetime)); ?></p>
                        <p><?php _e('San Mateo • Screen 2', 'cinema-booking'); ?></p>
                    </div>
                </div>
                <div class="cb-cart-seat">
                    <div class="cb-ticket-type"><?php _e('Member Ticket', 'cinema-booking'); ?> (<?php _e('Tuesday All Day', 'cinema-booking'); ?>)</div>
                    <div class="cb-seat-number"><?php _e('Seat', 'cinema-booking'); ?> ${seat}</div>
                    <div class="cb-price"><?php echo cb_format_currency($product->get_price() + cb_get_booking_fee()); ?></div>
                </div>
            </div>
        `);
        
        $('.cb-cart-header h3').text('<?php _e('Tickets', 'cinema-booking'); ?>');
    }
    
    function enableContinueButton() {
        $('#cb-continue-btn')
            .prop('disabled', false)
            .text('<?php _e('Next: Cart', 'cinema-booking'); ?>');
        
        $('#cb-action-bar').addClass('active');
    }
    
    // Zoom controls
    let zoomLevel = 1;
    
    $('.cb-zoom-btn').on('click', function() {
        const action = $(this).data('action');
        const $seatMap = $('.cb-seat-map');
        
        switch(action) {
            case 'zoom-in':
                zoomLevel = Math.min(zoomLevel + 0.2, 2);
                break;
            case 'zoom-out':
                zoomLevel = Math.max(zoomLevel - 0.2, 0.6);
                break;
            case 'fullscreen':
                $('.cb-seat-area').toggleClass('fullscreen');
                return;
        }
        
        $seatMap.css('transform', `scale(${zoomLevel})`);
    });
    
    // Mobile responsiveness
    function handleResize() {
        if ($(window).width() < 768) {
            $('.cb-seat-layout').addClass('mobile-view');
        } else {
            $('.cb-seat-layout').removeClass('mobile-view');
        }
    }
    
    $(window).on('resize', handleResize);
    handleResize();
});
</script>