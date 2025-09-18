/**
 * Cinema Booking Pro - JavaScript Functionality
 */

(function($) {
    'use strict';

    // Global variables
    let selectedSeat = null;
    let selectedTicketType = null;
    let isLoading = false;

    /**
     * Initialize the cinema booking system
     */
    $(document).ready(function() {
        initSeatSelection();
        initMovieSearch();
        initShowtimeFilters();
        initWishlist();
        initShareFunctionality();
        initResponsiveFeatures();
    });

    /**
     * Seat Selection Functionality
     */
    function initSeatSelection() {
        if (!$('.cb-seat-selection').length) return;

        // Seat click handler
        $(document).on('click', '.cb-seat:not(:disabled)', function(e) {
            e.preventDefault();
            const seat = $(this).data('seat');
            
            if (seat) {
                selectSeat(seat, $(this));
            }
        });

        // Continue button handler
        $(document).on('click', '#cb-continue-btn', function() {
            if (selectedSeat && !isLoading) {
                showTicketModal();
            }
        });

        // Modal handlers
        $(document).on('click', '.cb-modal-close, #cb-modal-cancel', function() {
            closeModal();
        });

        $(document).on('click', '.cb-modal-overlay', function(e) {
            if (e.target === this) {
                closeModal();
            }
        });

        // Ticket type selection
        $(document).on('click', '.cb-add-ticket-btn', function() {
            const ticketType = $(this).data('type');
            selectTicketType(ticketType, $(this));
        });

        // Add to cart handler
        $(document).on('click', '#cb-add-to-cart', function() {
            if (selectedSeat && selectedTicketType && !isLoading) {
                addToCart();
            }
        });

        // Zoom controls
        initZoomControls();
    }

    /**
     * Select a seat
     */
    function selectSeat(seatId, $element) {
        // Check seat availability first
        const productId = $('.cb-seat-map').data('product-id');
        
        if (isLoading) return;
        
        isLoading = true;
        showLoading();

        $.post(cb_ajax.ajax_url, {
            action: 'cb_check_seat_availability',
            nonce: cb_ajax.nonce,
            product_id: productId,
            seat_id: seatId
        })
        .done(function(response) {
            if (response.success && response.data.available) {
                // Remove previous selection
                $('.cb-seat').removeClass('cb-selected');
                
                // Select new seat
                $element.addClass('cb-selected');
                selectedSeat = seatId;
                
                // Update UI
                updateSeatSelection(seatId);
                enableContinueButton();
                updateCartPreview(seatId);
                
                // Add visual feedback
                $element.addClass('cb-fade-in');
                
            } else {
                showNotification('error', cb_ajax.messages.seat_unavailable);
                $element.addClass('cb-reserved').prop('disabled', true);
            }
        })
        .fail(function() {
            showNotification('error', cb_ajax.messages.booking_error);
        })
        .always(function() {
            isLoading = false;
            hideLoading();
        });
    }

    /**
     * Update seat selection display
     */
    function updateSeatSelection(seatId) {
        $('#cb-selected-seat-display').text(`${cb_ajax.messages.seat_selected || 'Seat Selected'}: ${seatId}`);
        $('#cb-selected-count').text('1');
        $('#cb-seat-info').show();
        
        // Update action bar
        $('#cb-action-bar').addClass('active');
    }

    /**
     * Enable continue button
     */
    function enableContinueButton() {
        const $btn = $('#cb-continue-btn');
        $btn.prop('disabled', false)
            .text('Next: Cart')
            .addClass('cb-btn-primary')
            .removeClass('cb-btn-disabled');
    }

    /**
     * Show ticket selection modal
     */
    function showTicketModal() {
        if (!selectedSeat) return;

        $('#cb-modal-seat').text(selectedSeat);
        $('#cb-ticket-modal').addClass('active');
        $('body').addClass('cb-modal-open');
        
        loadTicketTypes();
    }

    /**
     * Load ticket types via AJAX
     */
    function loadTicketTypes() {
        const productId = $('.cb-seat-map').data('product-id');
        
        $.post(cb_ajax.ajax_url, {
            action: 'cb_get_ticket_types',
            nonce: cb_ajax.nonce,
            product_id: productId,
            seat_id: selectedSeat
        })
        .done(function(response) {
            if (response.success) {
                renderTicketTypes(response.data);
            }
        })
        .fail(function() {
            showNotification('error', cb_ajax.messages.booking_error);
        });
    }

    /**
     * Render ticket types in modal
     */
    function renderTicketTypes(data) {
        const { ticket_types, booking_fee, formatted_booking_fee } = data;
        let html = '';

        for (const [key, type] of Object.entries(ticket_types)) {
            html += `
                <div class="cb-ticket-option" data-type="${key}">
                    <div class="cb-ticket-info">
                        <div class="cb-ticket-name">${type.name}</div>
                        <div class="cb-ticket-details">${type.special ? 'Cinépolis Rewards Member' : 'Seat ' + selectedSeat}</div>
                    </div>
                    <div class="cb-ticket-pricing">
                        <div class="cb-base-price">${type.formatted_total}</div>
                        <div class="cb-price-breakdown">(${type.formatted_price} + ${formatted_booking_fee} Booking Fee)</div>
                    </div>
                    <button class="cb-add-ticket-btn" data-type="${key}">Add</button>
                </div>
            `;
        }

        $('#cb-ticket-types').html(html);
    }

    /**
     * Select ticket type
     */
    function selectTicketType(type, $element) {
        selectedTicketType = type;
        
        $('.cb-ticket-option').removeClass('selected');
        $element.closest('.cb-ticket-option').addClass('selected');
        
        $('#cb-add-to-cart').prop('disabled', false);
    }

    /**
     * Add to cart
     */
    function addToCart() {
        if (isLoading) return;
        
        isLoading = true;
        showLoading();

        const productId = $('.cb-seat-map').data('product-id');
        
        // Create form and submit
        const $form = $('<form>', {
            method: 'POST',
            action: cb_ajax.cart_url || (window.wc_cart_fragments_params ? window.wc_cart_fragments_params.wc_ajax_url.toString().replace('%%endpoint%%', 'add_to_cart') : '/cart/')
        });

        $form.append($('<input>', {
            type: 'hidden',
            name: 'add-to-cart',
            value: productId
        }));

        $form.append($('<input>', {
            type: 'hidden',
            name: 'cb_ticket_type',
            value: selectedTicketType
        }));

        $('body').append($form);
        
        // Add success animation before redirect
        showNotification('success', 'Ticket added to cart!');
        
        setTimeout(function() {
            $form.submit();
        }, 500);
    }

    /**
     * Close modal
     */
    function closeModal() {
        $('#cb-ticket-modal').removeClass('active');
        $('body').removeClass('cb-modal-open');
        selectedTicketType = null;
        
        // Reset modal content
        $('.cb-ticket-option').removeClass('selected');
        $('#cb-add-to-cart').prop('disabled', true);
    }

    /**
     * Update cart preview
     */
    function updateCartPreview(seatId) {
        const movieTitle = $('.cb-movie-title-small').text();
        const showtime = $('.cb-meta-line').first().text();
        const poster = $('.cb-movie-poster-small img').attr('src');
        
        const cartHtml = `
            <div class="cb-cart-item">
                <div class="cb-cart-movie">
                    <img src="${poster}" alt="">
                    <div class="cb-cart-details">
                        <h4>${movieTitle}</h4>
                        <p>${showtime}</p>
                        <p>San Mateo • Screen 2</p>
                    </div>
                </div>
                <div class="cb-cart-seat">
                    <div class="cb-ticket-type">Member Ticket (Tuesday All Day)</div>
                    <div class="cb-seat-number">Seat ${seatId}</div>
                    <div class="cb-price">$10.75</div>
                </div>
            </div>
        `;
        
        $('#cb-cart-content').html(cartHtml);
        $('.cb-cart-header h3').text('Tickets');
    }

    /**
     * Initialize zoom controls
     */
    function initZoomControls() {
        let zoomLevel = 1;
        const $seatMap = $('.cb-seat-map');
        
        $('.cb-zoom-btn').on('click', function() {
            const action = $(this).data('action');
            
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
    }

    /**
     * Movie Search Functionality
     */
    function initMovieSearch() {
        const $searchForm = $('.cb-search-form');
        const $searchInput = $('.cb-search-field');
        let searchTimeout;

        // Live search
        $searchInput.on('input', function() {
            const query = $(this).val().trim();
            
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(function() {
                if (query.length >= 2) {
                    performSearch(query);
                }
            }, 300);
        });

        // Form submit
        $searchForm.on('submit', function(e) {
            e.preventDefault();
            const query = $searchInput.val().trim();
            if (query) {
                performSearch(query);
            }
        });
    }

    /**
     * Perform movie search
     */
    function performSearch(query) {
        $.post(cb_ajax.ajax_url, {
            action: 'cb_search_movies',
            nonce: cb_ajax.nonce,
            search: query,
            limit: 10
        })
        .done(function(response) {
            if (response.success) {
                displaySearchResults(response.data.movies);
            }
        })
        .fail(function() {
            showNotification('error', 'Search failed. Please try again.');
        });
    }

    /**
     * Display search results
     */
    function displaySearchResults(movies) {
        if (!movies.length) {
            $('.cb-search-results').html('<p class="cb-no-results">No movies found.</p>');
            return;
        }

        let html = '<div class="cb-search-results-grid">';
        
        movies.forEach(movie => {
            html += `
                <div class="cb-search-result-item">
                    <a href="${movie.permalink}" class="cb-result-poster">
                        <img src="${movie.poster}" alt="${movie.title}" loading="lazy">
                    </a>
                    <div class="cb-result-info">
                        <h4><a href="${movie.permalink}">${movie.title}</a></h4>
                        <div class="cb-result-meta">
                            ${movie.rating} • ${movie.year} • ${movie.runtime}
                        </div>
                        <p class="cb-result-excerpt">${movie.excerpt}</p>
                    </div>
                </div>
            `;
        });
        
        html += '</div>';
        $('.cb-search-results').html(html);
    }

    /**
     * Initialize showtime filters
     */
    function initShowtimeFilters() {
        $('.cb-filter-btn').on('click', function() {
            const filter = $(this).data('filter');
            
            $('.cb-filter-btn').removeClass('active');
            $(this).addClass('active');
            
            filterShowtimes(filter);
        });
    }

    /**
     * Filter showtimes
     */
    function filterShowtimes(filter) {
        const $dates = $('.cb-showtime-date');
        
        $dates.show();
        
        switch(filter) {
            case 'today':
                $dates.not('.today').hide();
                break;
            case 'tomorrow':
                $dates.not('.tomorrow').hide();
                break;
            // 'all' shows everything
        }
    }

    /**
     * Initialize wishlist functionality
     */
    function initWishlist() {
        $(document).on('click', '.cb-btn-wishlist', function() {
            const $btn = $(this);
            const movieId = $btn.data('movie-id');
            
            // Toggle wishlist status
            const isAdded = $btn.hasClass('added');
            
            if (isAdded) {
                $btn.removeClass('added')
                    .find('.cb-heart-icon').text('♡');
                $btn.contents().filter(function() {
                    return this.nodeType === 3;
                }).first().replaceWith(' Add to Wishlist');
            } else {
                $btn.addClass('added')
                    .find('.cb-heart-icon').text('♥');
                $btn.contents().filter(function() {
                    return this.nodeType === 3;
                }).first().replaceWith(' Added to Wishlist');
            }
            
            // Here you would typically make an AJAX call to save the wishlist status
            showNotification('success', isAdded ? 'Removed from wishlist' : 'Added to wishlist');
        });
    }

    /**
     * Initialize share functionality
     */
    function initShareFunctionality() {
        $(document).on('click', '.cb-btn-share', function() {
            const url = $(this).data('url') || window.location.href;
            const title = document.title;
            
            if (navigator.share) {
                navigator.share({
                    title: title,
                    url: url
                }).catch(err => console.log('Error sharing:', err));
            } else {
                // Fallback - copy to clipboard
                navigator.clipboard.writeText(url).then(function() {
                    showNotification('success', 'Link copied to clipboard!');
                }).catch(function() {
                    // Fallback for older browsers
                    const textArea = document.createElement('textarea');
                    textArea.value = url;
                    document.body.appendChild(textArea);
                    textArea.select();
                    document.execCommand('copy');
                    document.body.removeChild(textArea);
                    showNotification('success', 'Link copied to clipboard!');
                });
            }
        });
    }

    /**
     * Initialize responsive features
     */
    function initResponsiveFeatures() {
        function handleResize() {
            const isMobile = $(window).width() < 768;
            
            if (isMobile) {
                $('.cb-seat-layout').addClass('mobile-view');
                // Adjust seat map scale for mobile
                $('.cb-seat-map').css('transform', 'scale(0.7)');
            } else {
                $('.cb-seat-layout').removeClass('mobile-view');
                $('.cb-seat-map').css('transform', 'scale(1)');
            }
        }
        
        $(window).on('resize', debounce(handleResize, 250));
        handleResize();
    }

    /**
     * Show notification
     */
    function showNotification(type, message) {
        const $notification = $(`
            <div class="cb-notification cb-${type}">
                ${message}
            </div>
        `);
        
        $('body').append($notification);
        
        setTimeout(() => {
            $notification.addClass('show');
        }, 100);
        
        setTimeout(() => {
            $notification.removeClass('show');
            setTimeout(() => $notification.remove(), 300);
        }, 3000);
    }

    /**
     * Show loading state
     */
    function showLoading() {
        if (!$('.cb-loading').length) {
            $('body').append('<div class="cb-loading"><div class="cb-spinner"></div></div>');
        }
    }

    /**
     * Hide loading state
     */
    function hideLoading() {
        $('.cb-loading').remove();
    }

    /**
     * Debounce function
     */
    function debounce(func, wait) {
        let timeout;
        return function executedFunction(...args) {
            const later = () => {
                clearTimeout(timeout);
                func(...args);
            };
            clearTimeout(timeout);
            timeout = setTimeout(later, wait);
        };
    }

    /**
     * Format currency (simple version)
     */
    function formatCurrency(amount) {
        return '$' + parseFloat(amount).toFixed(2);
    }

    /**
     * Validate email format
     */
    function isValidEmail(email) {
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        return emailRegex.test(email);
    }

    /**
     * Handle form validation
     */
    function validateForm($form) {
        let isValid = true;
        
        $form.find('[required]').each(function() {
            const $field = $(this);
            const value = $field.val().trim();
            
            if (!value) {
                $field.addClass('error');
                isValid = false;
            } else {
                $field.removeClass('error');
                
                // Additional email validation
                if ($field.attr('type') === 'email' && !isValidEmail(value)) {
                    $field.addClass('error');
                    isValid = false;
                }
            }
        });
        
        return isValid;
    }

    /**
     * Auto-refresh seat availability
     */
    function initSeatRefresh() {
        if (!$('.cb-seat-map').length) return;
        
        const productId = $('.cb-seat-map').data('product-id');
        
        setInterval(function() {
            $.post(cb_ajax.ajax_url, {
                action: 'cb_get_seat_map',
                nonce: cb_ajax.nonce,
                product_id: productId
            })
            .done(function(response) {
                if (response.success) {
                    updateSeatAvailability(response.data.seat_map);
                }
            });
        }, 30000); // Refresh every 30 seconds
    }

    /**
     * Update seat availability without full page reload
     */
    function updateSeatAvailability(seatMap) {
        seatMap.forEach(function(row, rowIndex) {
            row.forEach(function(seat, colIndex) {
                const $seatElement = $(`.cb-seat[data-seat="${seat.id}"]`);
                
                if (!seat.available && !$seatElement.hasClass('cb-reserved')) {
                    $seatElement.addClass('cb-reserved')
                               .prop('disabled', true)
                               .removeClass('cb-selected');
                    
                    // If this was the selected seat, clear selection
                    if (selectedSeat === seat.id) {
                        selectedSeat = null;
                        resetSelection();
                    }
                }
            });
        });
    }

    /**
     * Reset seat selection
     */
    function resetSelection() {
        $('.cb-seat').removeClass('cb-selected');
        $('#cb-continue-btn').prop('disabled', true).removeClass('cb-btn-primary').addClass('cb-btn-disabled');
        $('#cb-action-bar').removeClass('active');
        selectedSeat = null;
        selectedTicketType = null;
    }

    /**
     * Initialize keyboard navigation
     */
    function initKeyboardNavigation() {
        $(document).on('keydown', function(e) {
            if ($('#cb-ticket-modal').hasClass('active')) {
                if (e.key === 'Escape') {
                    closeModal();
                }
            }
            
            // Arrow key navigation for seat selection
            if ($('.cb-seat-map').is(':focus-within') && selectedSeat) {
                const $currentSeat = $(`.cb-seat[data-seat="${selectedSeat}"]`);
                let $nextSeat = null;
                
                switch(e.key) {
                    case 'ArrowLeft':
                        $nextSeat = $currentSeat.prev('.cb-seat:not(:disabled)');
                        break;
                    case 'ArrowRight':
                        $nextSeat = $currentSeat.next('.cb-seat:not(:disabled)');
                        break;
                    case 'ArrowUp':
                        $nextSeat = $currentSeat.closest('.cb-seat-row').prev().find(`.cb-seat:not(:disabled)`).eq($currentSeat.index());
                        break;
                    case 'ArrowDown':
                        $nextSeat = $currentSeat.closest('.cb-seat-row').next().find(`.cb-seat:not(:disabled)`).eq($currentSeat.index());
                        break;
                }
                
                if ($nextSeat && $nextSeat.length) {
                    e.preventDefault();
                    $nextSeat.click().focus();
                }
            }
        });
    }

    // Initialize all functionality
    $(document).ready(function() {
        initSeatRefresh();
        initKeyboardNavigation();
    });

    // Add styles for notifications and loading
    $('<style>').prop('type', 'text/css').html(`
        .cb-notification {
            position: fixed;
            top: 20px;
            right: 20px;
            padding: 12px 20px;
            border-radius: 8px;
            color: white;
            font-weight: 500;
            z-index: 10000;
            transform: translateX(100%);
            transition: transform 0.3s ease;
        }
        .cb-notification.show {
            transform: translateX(0);
        }
        .cb-notification.cb-success {
            background: #28a745;
        }
        .cb-notification.cb-error {
            background: #dc3545;
        }
        .cb-loading {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0,0,0,0.5);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 9999;
        }
        .cb-spinner {
            width: 40px;
            height: 40px;
            border: 4px solid #f3f3f3;
            border-top: 4px solid #0a3d66;
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
    `).appendTo('head');

})(jQuery);