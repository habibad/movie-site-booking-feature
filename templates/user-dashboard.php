<?php
/**
 * User Dashboard Template
 * Display user's ticket bookings and history
 */

if (!defined('ABSPATH')) {
    exit;
}

$atts = $GLOBALS['CB_DASHBOARD_ATTS'] ?? [];
$bookings = cb_get_user_bookings(null, $atts['limit'] ?? 20);
?>

<div class="cb-user-dashboard">
    <div class="cb-dashboard-header">
        <h2><?php _e('My Tickets', 'cinema-booking'); ?></h2>
        <p class="cb-dashboard-subtitle"><?php _e('View and manage your movie ticket bookings', 'cinema-booking'); ?></p>
    </div>
    
    <?php if (!empty($bookings)): ?>
        <div class="cb-bookings-list">
            <?php foreach ($bookings as $booking): ?>
                <div class="cb-booking-card">
                    <div class="cb-booking-header">
                        <div class="cb-booking-movie">
                            <h3><?php echo esc_html($booking['movie_title']); ?></h3>
                            <div class="cb-booking-meta">
                                <span class="cb-booking-time"><?php echo esc_html($booking['showtime']); ?></span>
                                <span class="cb-booking-seat"><?php _e('Seat', 'cinema-booking'); ?> <?php echo esc_html($booking['seat']); ?></span>
                            </div>
                        </div>
                        
                        <div class="cb-booking-status">
                            <?php
                            $status_class = 'cb-status-' . $booking['status'];
                            $status_text = ucfirst($booking['status']);
                            ?>
                            <span class="cb-status-badge <?php echo $status_class; ?>">
                                <?php echo esc_html($status_text); ?>
                            </span>
                        </div>
                    </div>
                    
                    <div class="cb-booking-details">
                        <div class="cb-booking-info">
                            <div class="cb-info-item">
                                <span class="cb-info-label"><?php _e('Order ID', 'cinema-booking'); ?></span>
                                <span class="cb-info-value">#<?php echo esc_html($booking['order_id']); ?></span>
                            </div>
                            
                            <div class="cb-info-item">
                                <span class="cb-info-label"><?php _e('Booking Date', 'cinema-booking'); ?></span>
                                <span class="cb-info-value"><?php echo esc_html($booking['date']->date_i18n(get_option('date_format'))); ?></span>
                            </div>
                            
                            <div class="cb-info-item">
                                <span class="cb-info-label"><?php _e('Total', 'cinema-booking'); ?></span>
                                <span class="cb-info-value"><?php echo cb_format_currency($booking['total']); ?></span>
                            </div>
                        </div>
                        
                        <div class="cb-booking-actions">
                            <?php if ($booking['status'] === 'completed'): ?>
                                <a href="<?php echo esc_url(add_query_arg(['cb_ticket' => $booking['order_id'], 'item_id' => $booking['item_id']], home_url('/'))); ?>" 
                                   target="_blank" class="cb-btn cb-btn-primary cb-btn-small">
                                    <span class="cb-icon">🎫</span>
                                    <?php _e('View Ticket', 'cinema-booking'); ?>
                                </a>
                                
                                <button class="cb-btn cb-btn-secondary cb-btn-small cb-download-ticket" 
                                        data-order="<?php echo esc_attr($booking['order_id']); ?>"
                                        data-item="<?php echo esc_attr($booking['item_id']); ?>">
                                    <span class="cb-icon">📱</span>
                                    <?php _e('Download', 'cinema-booking'); ?>
                                </button>
                            <?php endif; ?>
                            
                            <a href="<?php echo esc_url(wc_get_order($booking['order_id'])->get_view_order_url()); ?>" 
                               class="cb-btn cb-btn-outline cb-btn-small">
                                <?php _e('Order Details', 'cinema-booking'); ?>
                            </a>
                        </div>
                    </div>
                    
                    <?php if ($booking['status'] === 'completed'): ?>
                        <div class="cb-qr-section">
                            <div class="cb-qr-code">
                                <img src="<?php echo esc_url(cb_generate_ticket_qr($booking['order_id'], $booking['item_id'])); ?>" 
                                     alt="<?php _e('Ticket QR Code', 'cinema-booking'); ?>">
                            </div>
                            <div class="cb-qr-instructions">
                                <p><?php _e('Show this QR code at the theater entrance', 'cinema-booking'); ?></p>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
        
        <div class="cb-dashboard-footer">
            <p class="cb-help-text">
                <?php _e('Need help with your booking?', 'cinema-booking'); ?>
                <a href="<?php echo esc_url(get_permalink(get_page_by_path('contact'))); ?>">
                    <?php _e('Contact Support', 'cinema-booking'); ?>
                </a>
            </p>
        </div>
    <?php else: ?>
        <div class="cb-empty-dashboard">
            <div class="cb-empty-state">
                <div class="cb-empty-icon">🎬</div>
                <h3><?php _e('No tickets yet', 'cinema-booking'); ?></h3>
                <p><?php _e('You haven\'t booked any movie tickets yet. Start by browsing our current movies.', 'cinema-booking'); ?></p>
                <a href="<?php echo esc_url(get_permalink(get_page_by_path('movies'))); ?>" class="cb-btn cb-btn-primary">
                    <?php _e('Browse Movies', 'cinema-booking'); ?>
                </a>
            </div>
        </div>
    <?php endif; ?>
</div>

<script>
jQuery(document).ready(function($) {
    // Download ticket functionality
    $('.cb-download-ticket').on('click', function() {
        const orderId = $(this).data('order');
        const itemId = $(this).data('item');
        
        // Create download link for mobile wallet
        const ticketData = {
            movieTitle: $(this).closest('.cb-booking-card').find('h3').text(),
            showtime: $(this).closest('.cb-booking-card').find('.cb-booking-time').text(),
            seat: $(this).closest('.cb-booking-card').find('.cb-booking-seat').text(),
            orderId: orderId
        };
        
        // Generate wallet pass or PDF download
        window.open(`${cb_ajax.ajax_url}?action=cb_download_ticket&order=${orderId}&item=${itemId}&nonce=${cb_ajax.nonce}`, '_blank');
    });
});
</script>