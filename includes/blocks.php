<?php
// Exit if accessed directly
if (!defined('ABSPATH')) exit;

// Register custom blocks
add_action('init', 'bangweulu_register_blocks');
function bangweulu_register_blocks() {
    // Register hero block for easy editing
    register_block_pattern(
        'bangweulu/hero-section',
        array(
            'title' => 'Bangweulu Hero Section',
            'description' => 'Main hero section with countdown timer',
            'content' => bangweulu_get_hero_block_content(),
            'categories' => array('featured')
        )
    );
}

function bangweulu_get_hero_block_content() {
    return '<!-- wp:group {"className":"bangweulu-hero-section"} -->
<div class="wp-block-group bangweulu-hero-section">
    <div class="hero-content">
        <h1 class="hero-title">
            <span class="text-gold">BANGWEULU</span><br>
            <span class="text-white">CREATIVE ARTS AWARDS</span>
        </h1>
        <p class="hero-description">Join us as we celebrate talent in the Northern Circuit, all the way from Luapula, Muchinga and Northern Province at the BTCA AWARDS 2025</p>
        
        <div class="countdown-timer" id="countdown-timer"></div>
        
        <div class="hero-buttons">
            <a href="/nominate" class="btn btn-primary">Nominate Now</a>
            <a href="/categories" class="btn btn-outline">View Categories</a>
        </div>
        
        <div class="venue-info">
            <span class="venue-icon">📍</span>
            <span>Samfya Beach, Luapula Province</span>
        </div>
    </div>
</div>
<!-- /wp:group -->';
}