<?php
// Exit if accessed directly
if (!defined('ABSPATH')) exit;

// Handle import AJAX
add_action('wp_ajax_bangweulu_run_import', 'bangweulu_run_full_import');
function bangweulu_run_full_import() {
    check_ajax_referer('bangweulu_import', 'nonce');
    
    if (!current_user_can('manage_options')) {
        wp_send_json_error(array('message' => 'Insufficient permissions'));
    }
    
    // Check WooCommerce
    if (!bangweulu_check_woocommerce()) {
        wp_send_json_error(array('message' => 'WooCommerce is not active'));
    }
    
    try {
        // 1. Reset all data first
        bangweulu_reset_all_data();
        
        // 2. Repopulate initial data
        bangweulu_populate_initial_data();
        
        // 3. Create WooCommerce products
        bangweulu_create_woocommerce_products();
        
        // 4. Create pages
        bangweulu_create_pages();
        
        // 5. Set up navigation menu
        bangweulu_create_navigation_menu();
        
        // 6. Configure Astra theme
        bangweulu_configure_astra_theme();
        
        // 7. Set homepage
        bangweulu_set_homepage();
        
        // Mark import as completed
        update_option('bangweulu_import_completed', '1');
        update_option('bangweulu_import_needed', '0');
        
        wp_send_json_success(array(
            'message' => 'Full site imported successfully! Your awards website is ready.'
        ));
        
    } catch (Exception $e) {
        wp_send_json_error(array('message' => $e->getMessage()));
    }
}

// Reset all plugin data
function bangweulu_reset_all_data() {
    global $wpdb;
    
    // Clear all plugin tables
    $tables = array(
        $wpdb->prefix . 'bangweulu_nominations',
        $wpdb->prefix . 'bangweulu_votes',
        $wpdb->prefix . 'bangweulu_categories',
        $wpdb->prefix . 'bangweulu_periods',
        $wpdb->prefix . 'bangweulu_sponsors',
        $wpdb->prefix . 'bangweulu_sponsor_inquiries'
    );
    
    foreach ($tables as $table) {
        $wpdb->query("DELETE FROM {$table}");
    }
    
    // Delete existing pages
    $page_ids = array(
        get_option('bangweulu_page_home'),
        get_option('bangweulu_page_categories'),
        get_option('bangweulu_page_nominate'),
        get_option('bangweulu_page_vote'),
        get_option('bangweulu_page_sponsor')
    );
    
    foreach ($page_ids as $page_id) {
        if ($page_id) {
            wp_delete_post($page_id, true);
        }
    }
    
    // Delete WooCommerce products
    $products = get_posts(array(
        'post_type' => 'product',
        'meta_key' => '_bangweulu_awards_product',
        'meta_value' => '1',
        'posts_per_page' => -1
    ));
    
    foreach ($products as $product) {
        wp_delete_post($product->ID, true);
    }
    
    // Reset options
    delete_option('bangweulu_page_home');
    delete_option('bangweulu_page_categories');
    delete_option('bangweulu_page_nominate');
    delete_option('bangweulu_page_vote');
    delete_option('bangweulu_page_sponsor');
    delete_option('bangweulu_event_date');
}

// Create pages
function bangweulu_create_pages() {
    // Check if pages already exist to avoid duplicates
    $pages_to_create = array(
        'home' => array(
            'title' => 'Home',
            'content' => bangweulu_get_home_content(),
            'option' => 'bangweulu_page_home'
        ),
        'categories' => array(
            'title' => 'Categories',
            'content' => bangweulu_get_categories_content(),
            'option' => 'bangweulu_page_categories'
        ),
        'nominate' => array(
            'title' => 'Nominate',
            'content' => bangweulu_get_nominate_content(),
            'option' => 'bangweulu_page_nominate'
        ),
        'vote' => array(
            'title' => 'Vote',
            'content' => bangweulu_get_vote_content(),
            'option' => 'bangweulu_page_vote'
        ),
        'sponsor' => array(
            'title' => 'Become a Sponsor',
            'content' => bangweulu_get_sponsor_content(),
            'option' => 'bangweulu_page_sponsor'
        )
    );
    
    foreach ($pages_to_create as $slug => $page_data) {
        // Check if page already exists
        $existing_page = get_page_by_path($slug);
        
        if (!$existing_page) {
            // Create new page
            $page_id = wp_insert_post(array(
                'post_title' => $page_data['title'],
                'post_content' => $page_data['content'],
                'post_status' => 'publish',
                'post_type' => 'page',
                'post_name' => $slug
            ));
            
            if ($page_id && !is_wp_error($page_id)) {
                update_option($page_data['option'], $page_id);
            }
        } else {
            // Update existing page content
            wp_update_post(array(
                'ID' => $existing_page->ID,
                'post_content' => $page_data['content']
            ));
            update_option($page_data['option'], $existing_page->ID);
        }
    }
}

// Get home page content
function bangweulu_get_home_content() {
    ob_start();
    ?>
<!-- wp:group {"className":"bangweulu-hero-section"} -->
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
<!-- /wp:group -->

<!-- wp:group {"className":"bangweulu-about-section"} -->
<div class="wp-block-group bangweulu-about-section">
    <div class="section-icon">🏆</div>
    <h2>About Our Mission</h2>
    <p>Celebrating outstanding achievements in African music and creative arts. The Bangweulu Creative Arts Awards recognizes and honors exceptional talent across the Northern Circuit of Zambia, fostering creativity and cultural expression in our communities.</p>
</div>
<!-- /wp:group -->

<!-- wp:group {"className":"bangweulu-calendar-section"} -->
<div class="wp-block-group bangweulu-calendar-section">
    <h2>Event Calendar</h2>
    <p class="section-subtitle">Important dates for BTCA Awards 2025</p>
    <div class="calendar-grid">
        <div class="calendar-card">
            <div class="calendar-number">01</div>
            <h3>Award Launch</h3>
            <p>1st November, 2025</p>
        </div>
        <div class="calendar-card">
            <div class="calendar-number">02</div>
            <h3>Nominations</h3>
            <p>8th November - 25th November, 2025</p>
        </div>
        <div class="calendar-card">
            <div class="calendar-number">03</div>
            <h3>Voting</h3>
            <p>27th November - 3rd January, 2026</p>
        </div>
        <div class="calendar-card">
            <div class="calendar-number">04</div>
            <h3>Award Event</h3>
            <p>31st January, 2026</p>
        </div>
    </div>
</div>
<!-- /wp:group -->

<!-- wp:group {"className":"bangweulu-stats-section"} -->
<div class="wp-block-group bangweulu-stats-section">
    <div class="stats-grid">
        <div class="stat-item">
            <div class="stat-icon">🏆</div>
            <div class="stat-number">20+</div>
            <div class="stat-label">Award Categories</div>
        </div>
        <div class="stat-item">
            <div class="stat-icon">👥</div>
            <div class="stat-number">1000+</div>
            <div class="stat-label">Talented Artists</div>
        </div>
        <div class="stat-item">
            <div class="stat-icon">📍</div>
            <div class="stat-number">3</div>
            <div class="stat-label">Provinces</div>
        </div>
    </div>
</div>
<!-- /wp:group -->

<!-- wp:group {"className":"bangweulu-cta-section"} -->
<div class="wp-block-group bangweulu-cta-section">
    <h2>Ready to Nominate Your Favorite Artist?</h2>
    <p>Don't miss the opportunity to support exceptional talent in our community</p>
    <a href="/nominate" class="btn btn-cta">Start Nominating</a>
</div>
<!-- /wp:group -->

<!-- wp:shortcode -->[bangweulu_sponsors]<!-- /wp:shortcode -->
    <?php
    return ob_get_clean();
}

// Get categories content
function bangweulu_get_categories_content() {
    return '<!-- wp:shortcode -->[bangweulu_categories]<!-- /wp:shortcode -->';
}

// Get nominate content
function bangweulu_get_nominate_content() {
    return '<!-- wp:shortcode -->[bangweulu_nominate_form]<!-- /wp:shortcode -->';
}

// Get vote content
function bangweulu_get_vote_content() {
    return '<!-- wp:shortcode -->[bangweulu_vote_form]<!-- /wp:shortcode -->';
}

// Get sponsor content
function bangweulu_get_sponsor_content() {
    return '<!-- wp:shortcode -->[bangweulu_sponsor_form]<!-- /wp:shortcode -->';
}

// Create navigation menu
function bangweulu_create_navigation_menu() {
    $menu_name = 'Bangweulu Main Menu';
    $menu_exists = wp_get_nav_menu_object($menu_name);
    
    if (!$menu_exists) {
        $menu_id = wp_create_nav_menu($menu_name);
        
        // Add menu items
        wp_update_nav_menu_item($menu_id, 0, array(
            'menu-item-title' => 'Home',
            'menu-item-url' => home_url('/'),
            'menu-item-status' => 'publish'
        ));
        
        wp_update_nav_menu_item($menu_id, 0, array(
            'menu-item-title' => 'Categories',
            'menu-item-url' => home_url('/categories'),
            'menu-item-status' => 'publish'
        ));
        
        wp_update_nav_menu_item($menu_id, 0, array(
            'menu-item-title' => 'Nominate',
            'menu-item-url' => home_url('/nominate'),
            'menu-item-status' => 'publish'
        ));
        
        wp_update_nav_menu_item($menu_id, 0, array(
            'menu-item-title' => 'Vote',
            'menu-item-url' => home_url('/vote'),
            'menu-item-status' => 'publish'
        ));
        
        wp_update_nav_menu_item($menu_id, 0, array(
            'menu-item-title' => 'Become a Sponsor',
            'menu-item-url' => home_url('/sponsor'),
            'menu-item-status' => 'publish'
        ));
        
        // Set menu location
        $locations = get_theme_mod('nav_menu_locations');
        $locations['primary'] = $menu_id;
        set_theme_mod('nav_menu_locations', $locations);
    }
}

// Configure Astra theme
function bangweulu_configure_astra_theme() {
    // Only configure if Astra theme is active
    if (get_template() !== 'astra') {
        return;
    }
    
    // Get existing Astra settings to preserve user customizations
    $existing_settings = get_option('astra-settings', array());
    
    // Only set essential colors that work with the plugin, preserve other settings
    $bangweulu_settings = array(
        'theme-color' => '#fbbf24',
        'link-color' => '#fbbf24',
        'theme-btn-bg-color' => '#fbbf24',
    );
    
    // Merge with existing settings to avoid overriding user customizations
    $merged_settings = array_merge($existing_settings, $bangweulu_settings);
    
    update_option('astra-settings', $merged_settings);
}

// Set homepage
function bangweulu_set_homepage() {
    $home_id = get_option('bangweulu_page_home');
    if ($home_id) {
        update_option('show_on_front', 'page');
        update_option('page_on_front', $home_id);
    }
}

// Debug function to check database state
function bangweulu_debug_database_state() {
    global $wpdb;
    
    $debug_info = array();
    
    // Check periods
    $periods_table = $wpdb->prefix . 'bangweulu_periods';
    $periods = $wpdb->get_results("SELECT * FROM {$periods_table}");
    $debug_info['periods'] = $periods;
    
    // Check categories count
    $categories_table = $wpdb->prefix . 'bangweulu_categories';
    $categories_count = $wpdb->get_var("SELECT COUNT(*) FROM {$categories_table}");
    $debug_info['categories_count'] = $categories_count;
    
    // Check current time
    $debug_info['current_time'] = current_time('mysql');
    
    // Check current period
    $debug_info['current_period'] = BangweuluPeriodManager::getCurrentPeriod();
    
    // Check period status
    $debug_info['period_status'] = BangweuluPeriodManager::getPeriodStatusMessage();
    
    return $debug_info;
}