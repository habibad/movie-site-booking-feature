<?php
/**
 * WooCommerce Integration for Cinema Booking Pro
 */

if (!defined('ABSPATH')) {
    exit;
}

class CB_WooCommerce_Integration {
    
    public function __construct() {
        // Cart & Checkout hooks
        add_filter('woocommerce_add_cart_item_data', [$this, 'add_seat_to_cart'], 10, 2);
        add_filter('woocommerce_add_to_cart_validation', [$this, 'validate_seat_selection'], 10, 3);
        add_filter('woocommerce_get_item_data', [$this, 'display_seat_in_cart'], 10, 2);
        add_action('woocommerce_checkout_create_order_line_item', [$this, 'save_seat_to_order'], 10, 3);
        
        // Booking fees
        add_action('woocommerce_cart_calculate_fees', [$this, 'add_booking_fee']);
        
        // Order completion hooks
        add_action('woocommerce_order_status_processing', [$this, 'handle_booking_completion']);
        add_action('woocommerce_order_status_completed', [$this, 'handle_booking_completion']);
        add_action('woocommerce_order_status_cancelled', [$this, 'handle_booking_cancellation']);
        add_action('woocommerce_order_status_refunded', [$this, 'handle_booking_cancellation']);
        
        // Product display modifications
        add_action('woocommerce_single_product_summary', [$this, 'modify_product_display'], 5);
        add_filter('woocommerce_is_purchasable', [$this, 'hide_showtime_products'], 10, 2);
        
        // Cart modifications
        add_filter('woocommerce_cart_item_quantity', [$this, 'force_cart_quantity'], 10, 3);
        add_filter('woocommerce_cart_item_remove_link', [$this, 'modify_remove_link'], 10, 2);
        
        // Email customizations
        add_action('woocommerce_email_before_order_table', [$this, 'add_ticket_info_to_email'], 10, 4);
        
        // Account page customizations
        add_filter('woocommerce_account_menu_items', [$this, 'add_tickets_menu_item']);
        add_action('woocommerce_account_tickets_endpoint', [$this, 'tickets_endpoint_content']);
        
        // Prevent duplicate seat bookings
        add_action('woocommerce_before_calculate_totals', [$this, 'prevent_duplicate_seats']);
    }
    
    /**
     * Add seat data to cart item
     */
    public function add_seat_to_cart($cart_item_data, $product_id) {
        if (!empty($_REQUEST['cb_seat']) && !empty($_REQUEST['cb_ticket_type'])) {
            $cart_item_data['cb_seat'] = cb_sanitize_seat($_REQUEST['cb_seat']);
            $cart_item_data['cb_ticket_type'] = sanitize_text_field($_REQUEST['cb_ticket_type']);
            $cart_item_data['cb_booking_time'] = time();
            
            // Make each cart item unique
            $cart_item_data['unique_key'] = md5(microtime() . rand());
        }
        
        return $cart_item_data;
    }
    
    /**
     * Validate seat selection before adding to cart
     */
    public function validate_seat_selection($passed, $product_id, $quantity) {
        // Check if this is a showtime product
        $movie_id = get_post_meta($product_id, '_cb_movie_id', true);
        if (!$movie_id) {
            return $passed;
        }
        
        $seat = isset($_REQUEST['cb_seat']) ? cb_sanitize_seat($_REQUEST['cb_seat']) : '';
        
        if (empty($seat)) {
            wc_add_notice(__('Please select a seat before adding to cart.', 'cinema-booking'), 'error');
            return false;
        }
        
        if (!cb_validate_seat_format($seat)) {
            wc_add_notice(__('Invalid seat format. Please select a valid seat.', 'cinema-booking'), 'error');
            return false;
        }
        
        if (!cb_is_seat_available($seat, $product_id)) {
            wc_add_notice(__('This seat is no longer available. Please choose another seat.', 'cinema-booking'), 'error');
            return false;
        }
        
        // Check if seat is already in cart
        foreach (WC()->cart->get_cart() as $cart_item) {
            if ((int)$cart_item['product_id'] === (int)$product_id && 
                ($cart_item['cb_seat'] ?? '') === $seat) {
                wc_add_notice(__('This seat is already in your cart.', 'cinema-booking'), 'error');
                return false;
            }
        }
        
        // Validate ticket type
        if (empty($_REQUEST['cb_ticket_type'])) {
            wc_add_notice(__('Please select a ticket type.', 'cinema-booking'), 'error');
            return false;
        }
        
        return $passed;
    }
    
    /**
     * Display seat information in cart
     */
    public function display_seat_in_cart($item_data, $cart_item) {
        if (empty($cart_item['cb_seat'])) {
            return $item_data;
        }
        
        $product_id = $cart_item['product_id'];
        $movie_id = get_post_meta($product_id, '_cb_movie_id', true);
        
        if ($movie_id) {
            $movie_title = get_the_title($movie_id);
            $showtime = get_post_meta($product_id, '_cb_show_datetime', true);
            $language = get_post_meta($product_id, '_cb_language', true);
            $screen_type = get_post_meta($product_id, '_cb_screen_type', true);
            
            $item_data[] = [
                'name' => __('Movie', 'cinema-booking'),
                'value' => $movie_title
            ];
            
            $item_data[] = [
                'name' => __('Showtime', 'cinema-booking'),
                'value' => cb_human_datetime($showtime)
            ];
            
            if ($language) {
                $item_data[] = [
                    'name' => __('Language', 'cinema-booking'),
                    'value' => $language
                ];
            }
            
            if ($screen_type && $screen_type !== 'standard') {
                $item_data[] = [
                    'name' => __('Screen Type', 'cinema-booking'),
                    'value' => ucfirst($screen_type)
                ];
            }
            
            $item_data[] = [
                'name' => __('Seat', 'cinema-booking'),
                'value' => $cart_item['cb_seat']
            ];
            
            if (!empty($cart_item['cb_ticket_type'])) {
                $item_data[] = [
                    'name' => __('Ticket Type', 'cinema-booking'),
                    'value' => ucfirst(str_replace('_', ' ', $cart_item['cb_ticket_type']))
                ];
            }
        }
        
        return $item_data;
    }
    
    /**
     * Save seat information to order
     */
    public function save_seat_to_order($item, $cart_item_key, $values) {
        if (empty($values['cb_seat'])) {
            return;
        }
        
        $product_id = $values['product_id'];
        $movie_id = get_post_meta($product_id, '_cb_movie_id', true);
        
        if ($movie_id) {
            $movie_title = get_the_title($movie_id);
            $showtime = get_post_meta($product_id, '_cb_show_datetime', true);
            $language = get_post_meta($product_id, '_cb_language', true);
            $screen_type = get_post_meta($product_id, '_cb_screen_type', true);
            
            // Add order item meta
            $item->add_meta_data('Movie', $movie_title, true);
            $item->add_meta_data('Showtime', cb_human_datetime($showtime), true);
            $item->add_meta_data('Seat', $values['cb_seat'], true);
            
            if ($language) {
                $item->add_meta_data('Language', $language, true);
            }
            
            if ($screen_type && $screen_type !== 'standard') {
                $item->add_meta_data('Screen Type', ucfirst($screen_type), true);
            }
            
            if (!empty($values['cb_ticket_type'])) {
                $item->add_meta_data('Ticket Type', ucfirst(str_replace('_', ' ', $values['cb_ticket_type'])), true);
            }
            
            // Add internal meta for processing
            $item->add_meta_data('_cb_movie_id', $movie_id, true);
            $item->add_meta_data('_cb_seat', $values['cb_seat'], true);
            $item->add_meta_data('_cb_showtime_datetime', $showtime, true);
        }
    }
    
    /**
     * Add booking fee to cart
     */
    public function add_booking_fee($cart) {
        if (is_admin() && !defined('DOING_AJAX')) {
            return;
        }
        
        $cinema_items = 0;
        
        foreach ($cart->get_cart() as $cart_item) {
            $product_id = $cart_item['product_id'];
            if (get_post_meta($product_id, '_cb_movie_id', true)) {
                $cinema_items += (int)$cart_item['quantity'];
            }
        }
        
        if ($cinema_items > 0) {
            $booking_fee = cb_get_booking_fee();
            $total_fee = $booking_fee * $cinema_items;
            
            $cart->add_fee(
                sprintf(__('Booking Fee (%d × %s)', 'cinema-booking'), 
                    $cinema_items, 
                    cb_format_currency($booking_fee)
                ),
                $total_fee,
                true
            );
        }
    }
    
    /**
     * Handle booking completion
     */
    public function handle_booking_completion($order_id) {
        $order = wc_get_order($order_id);
        if (!$order) {
            return;
        }
        
        foreach ($order->get_items() as $item_id => $item) {
            $seat = $item->get_meta('_cb_seat');
            $product_id = $item->get_product_id();
            
            if ($seat && $product_id) {
                // Mark seat as booked
                cb_mark_seats_booked($product_id, [$seat]);
                
                // Generate ticket data
                $this->generate_ticket_data($order_id, $item_id, $item);
                
                // Send confirmation email (handled by WooCommerce)
                // Add any custom notification logic here
            }
        }
        
        // Update order note
        $order->add_order_note(__('Seats have been booked and tickets generated.', 'cinema-booking'));
    }
    
    /**
     * Handle booking cancellation
     */
    public function handle_booking_cancellation($order_id) {
        $order = wc_get_order($order_id);
        if (!$order) {
            return;
        }
        
        foreach ($order->get_items() as $item) {
            $seat = $item->get_meta('_cb_seat');
            $product_id = $item->get_product_id();
            
            if ($seat && $product_id) {
                // Remove seat from booked list
                $booked_seats = cb_get_booked_seats($product_id);
                $booked_seats = array_diff($booked_seats, [$seat]);
                update_post_meta($product_id, '_cb_booked_seats', array_values($booked_seats));
                
                // Update seat counts
                cb_update_seat_counts($product_id);
            }
        }
        
        // Update order note
        $order->add_order_note(__('Seat bookings have been cancelled and seats released.', 'cinema-booking'));
    }
    
    /**
     * Generate ticket data
     */
    private function generate_ticket_data($order_id, $item_id, $item) {
        $ticket_data = [
            'order_id' => $order_id,
            'item_id' => $item_id,
            'movie' => $item->get_meta('Movie'),
            'showtime' => $item->get_meta('Showtime'),
            'seat' => $item->get_meta('Seat'),
            'ticket_type' => $item->get_meta('Ticket Type'),
            'qr_code' => cb_generate_ticket_qr($order_id, $item_id),
            'generated_at' => current_time('mysql')
        ];
        
        // Save ticket data to order item meta
        wc_update_order_item_meta($item_id, '_cb_ticket_data', $ticket_data);
        
        return $ticket_data;
    }
    
    /**
     * Modify product display for showtime products
     */
    public function modify_product_display() {
        global $product;
        
        if (!$product) {
            return;
        }
        
        $movie_id = $product->get_meta('_cb_movie_id');
        if ($movie_id) {
            // Redirect to seat selection instead of showing product page
            $seat_url = add_query_arg('showtime_id', $product->get_id(), get_permalink(get_page_by_path('seat-selection')));
            wp_redirect($seat_url);
            exit;
        }
    }
    
    /**
     * Hide showtime products from shop
     */
    public function hide_showtime_products($is_purchasable, $product) {
        $movie_id = $product->get_meta('_cb_movie_id');
        if ($movie_id) {
            // Only purchasable through seat selection
            return false;
        }
        
        return $is_purchasable;
    }
    
    /**
     * Force quantity to 1 for cinema tickets
     */
    public function force_cart_quantity($product_quantity, $cart_item_key, $cart_item) {
        $product_id = $cart_item['product_id'];
        if (get_post_meta($product_id, '_cb_movie_id', true)) {
            return 1; // Force quantity to 1 for movie tickets
        }
        
        return $product_quantity;
    }
    
    /**
     * Modify remove link for cinema items
     */
    public function modify_remove_link($remove_link, $cart_item_key) {
        $cart_item = WC()->cart->get_cart()[$cart_item_key] ?? null;
        if (!$cart_item) {
            return $remove_link;
        }
        
        $product_id = $cart_item['product_id'];
        if (get_post_meta($product_id, '_cb_movie_id', true)) {
            // Add confirmation for removing cinema tickets
            $remove_link = str_replace('class="remove"', 'class="remove cb-ticket-remove" onclick="return confirm(\'' . 
                esc_js(__('Are you sure you want to remove this ticket from your cart?', 'cinema-booking')) . '\')"', $remove_link);
        }
        
        return $remove_link;
    }
    
    /**
     * Add ticket information to email
     */
    public function add_ticket_info_to_email($order, $sent_to_admin, $plain_text, $email) {
        if ($email->id !== 'customer_completed_order' && $email->id !== 'customer_processing_order') {
            return;
        }
        
        $has_tickets = false;
        foreach ($order->get_items() as $item) {
            if ($item->get_meta('_cb_movie_id')) {
                $has_tickets = true;
                break;
            }
        }
        
        if (!$has_tickets) {
            return;
        }
        
        if ($plain_text) {
            echo "\n" . __('CINEMA TICKETS', 'cinema-booking') . "\n";
            echo str_repeat('=', 50) . "\n";
            echo __('Your cinema tickets are ready! You can view and print them from your account dashboard.', 'cinema-booking') . "\n";
            echo __('Dashboard URL:', 'cinema-booking') . ' ' . wc_get_account_endpoint_url('tickets') . "\n\n";
        } else {
            ?>
            <div class="cb-email-tickets" style="margin: 20px 0; padding: 20px; background: #f8f9fa; border: 1px solid #dee2e6; border-radius: 5px;">
                <h3 style="color: #0a3d66; margin-top: 0;"><?php _e('🎬 Cinema Tickets', 'cinema-booking'); ?></h3>
                <p><?php _e('Your cinema tickets are ready! You can view and print them from your account dashboard.', 'cinema-booking'); ?></p>
                <p><a href="<?php echo esc_url(wc_get_account_endpoint_url('tickets')); ?>" 
                     style="background: #0a3d66; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; display: inline-block;">
                    <?php _e('View My Tickets', 'cinema-booking'); ?>
                </a></p>
            </div>
            <?php
        }
    }
    
    /**
     * Add tickets menu item to account
     */
    public function add_tickets_menu_item($items) {
        $new_items = [];
        
        foreach ($items as $key => $item) {
            $new_items[$key] = $item;
            
            // Add tickets after orders
            if ($key === 'orders') {
                $new_items['tickets'] = __('My Tickets', 'cinema-booking');
            }
        }
        
        return $new_items;
    }
    
    /**
     * Tickets endpoint content
     */
    public function tickets_endpoint_content() {
        echo do_shortcode('[cb_user_dashboard]');
    }
    
    /**
     * Prevent duplicate seats in cart
     */
    public function prevent_duplicate_seats($cart) {
        $seat_check = [];
        
        foreach ($cart->get_cart() as $cart_item_key => $cart_item) {
            $product_id = $cart_item['product_id'];
            $seat = $cart_item['cb_seat'] ?? '';
            
            if ($seat && get_post_meta($product_id, '_cb_movie_id', true)) {
                $seat_key = $product_id . '_' . $seat;
                
                if (isset($seat_check[$seat_key])) {
                    // Remove duplicate
                    $cart->remove_cart_item($cart_item_key);
                    wc_add_notice(__('Duplicate seat removed from cart.', 'cinema-booking'), 'notice');
                } else {
                    $seat_check[$seat_key] = true;
                }
            }
        }
    }
}

// Initialize WooCommerce endpoint for tickets
add_action('init', function() {
    add_rewrite_endpoint('tickets', EP_ROOT | EP_PAGES);
});

// Flush rewrite rules on plugin activation
register_activation_hook(__FILE__, function() {
    add_rewrite_endpoint('tickets', EP_ROOT | EP_PAGES);
    flush_rewrite_rules();
});