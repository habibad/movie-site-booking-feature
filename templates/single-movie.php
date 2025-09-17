<?php
/**
 * Single Movie Template
 * Displays detailed movie information and showtimes
 */

if (!defined('ABSPATH')) {
    exit;
}

// Get the movie ID from the global post
$movie_id = get_the_ID();

// Include the movie-single template
include CB_PATH . 'templates/movie-single.php';