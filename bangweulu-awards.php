<?php
/**
 * Plugin Name: Bangweulu Creative Arts Awards
 * Plugin URI: https://bangweuluawards.com
 * Description: Complete awards site with nominations, voting, and WooCommerce integration. One-click import for full site setup.
 * Version: 1.0.0
 * Author: Bangweulu Awards Team
 * Author URI: https://bangweuluawards.com
 * Text Domain: bangweulu-awards
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * License: GPL v2 or later
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

// Define plugin constants
define('BANGWEULU_VERSION', '1.0.0');
define('BANGWEULU_PATH', plugin_dir_path(__FILE__));
define('BANGWEULU_URL', plugin_dir_url(__FILE__));

// Check if WooCommerce is active
function bangweulu_check_woocommerce() {
    if (!class_exists('WooCommerce')) {
        add_action('admin_notices', function() {
            echo '<div class="error"><p><strong>Bangweulu Awards</strong> requires WooCommerce to be installed and activated.</p></div>';
        });
        return false;
    }
    return true;
}

// Plugin activation
register_activation_hook(__FILE__, 'bangweulu_activate');
function bangweulu_activate() {
    global $wpdb;
    
    // Create nominations table
    $nominations_table = $wpdb->prefix . 'bangweulu_nominations';
    $charset_collate = $wpdb->get_charset_collate();
    
    $sql_nominations = "CREATE TABLE IF NOT EXISTS $nominations_table (
        id bigint(20) NOT NULL AUTO_INCREMENT,
        category varchar(255) NOT NULL,
        artist_name varchar(255) NOT NULL,
        payment_method varchar(100) NOT NULL,
        mobile_number varchar(50) NOT NULL,
        payment_status varchar(50) DEFAULT 'pending',
        order_id bigint(20) NULL,
        created_at datetime DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        KEY category (category),
        KEY payment_status (payment_status),
        KEY order_id (order_id)
    ) $charset_collate;";
    
    // Create votes table
    $votes_table = $wpdb->prefix . 'bangweulu_votes';
    
    $sql_votes = "CREATE TABLE IF NOT EXISTS $votes_table (
        id bigint(20) NOT NULL AUTO_INCREMENT,
        category varchar(255) NOT NULL,
        artist_name varchar(255) NOT NULL,
        number_of_votes int(11) DEFAULT 1,
        payment_method varchar(100) NOT NULL,
        mobile_number varchar(50) NOT NULL,
        payment_status varchar(50) DEFAULT 'pending',
        total_amount decimal(10,2) DEFAULT 0,
        order_id bigint(20) NULL,
        created_at datetime DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        KEY category (category),
        KEY artist_name (artist_name),
        KEY payment_status (payment_status),
        KEY order_id (order_id)
    ) $charset_collate;";
    
    // Create categories table
    $categories_table = $wpdb->prefix . 'bangweulu_categories';
    
    $sql_categories = "CREATE TABLE IF NOT EXISTS $categories_table (
        id bigint(20) NOT NULL AUTO_INCREMENT,
        name varchar(255) NOT NULL,
        slug varchar(255) NOT NULL,
        domain varchar(100) NOT NULL,
        parent_id bigint(20) NULL,
        display_order int(11) DEFAULT 0,
        is_active tinyint(1) DEFAULT 1,
        created_at datetime DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        UNIQUE KEY slug (slug),
        KEY domain (domain),
        KEY parent_id (parent_id),
        KEY display_order (display_order)
    ) $charset_collate;";
    
    // Create periods table
    $periods_table = $wpdb->prefix . 'bangweulu_periods';
    
    $sql_periods = "CREATE TABLE IF NOT EXISTS $periods_table (
        id bigint(20) NOT NULL AUTO_INCREMENT,
        period_type varchar(50) NOT NULL,
        start_date datetime NOT NULL,
        end_date datetime NOT NULL,
        is_active tinyint(1) DEFAULT 1,
        created_at datetime DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        KEY period_type (period_type),
        KEY date_range (start_date, end_date)
    ) $charset_collate;";
    
    // Create sponsors table
    $sponsors_table = $wpdb->prefix . 'bangweulu_sponsors';
    
    $sql_sponsors = "CREATE TABLE IF NOT EXISTS $sponsors_table (
        id bigint(20) NOT NULL AUTO_INCREMENT,
        name varchar(255) NOT NULL,
        logo_url varchar(500) NOT NULL,
        website_url varchar(500) NULL,
        display_order int(11) DEFAULT 0,
        is_active tinyint(1) DEFAULT 1,
        created_at datetime DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        KEY display_order (display_order),
        KEY is_active (is_active)
    ) $charset_collate;";
    
    // Create sponsor inquiries table
    $sponsor_inquiries_table = $wpdb->prefix . 'bangweulu_sponsor_inquiries';
    
    $sql_sponsor_inquiries = "CREATE TABLE IF NOT EXISTS $sponsor_inquiries_table (
        id bigint(20) NOT NULL AUTO_INCREMENT,
        company_name varchar(255) NOT NULL,
        contact_person varchar(255) NOT NULL,
        email varchar(255) NOT NULL,
        phone varchar(50) NOT NULL,
        sponsorship_level varchar(100) NULL,
        message text NULL,
        status varchar(50) DEFAULT 'pending',
        created_at datetime DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        KEY status (status),
        KEY email (email)
    ) $charset_collate;";

    require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
    dbDelta($sql_nominations);
    dbDelta($sql_votes);
    dbDelta($sql_categories);
    dbDelta($sql_periods);
    dbDelta($sql_sponsors);
    dbDelta($sql_sponsor_inquiries);
    
    // Run database migration for existing installations
    bangweulu_migrate_database();
    
    // Populate initial data
    bangweulu_populate_initial_data();
    
    // Create WooCommerce products for all categories
    if (class_exists('WooCommerce')) {
        bangweulu_create_woocommerce_products();
    }
    
    // Set import needed flag
    update_option('bangweulu_import_needed', '1');
    
    // Flush rewrite rules
    flush_rewrite_rules();
}

// Database migration function for existing installations
function bangweulu_migrate_database() {
    global $wpdb;
    
    $current_version = get_option('bangweulu_db_version', '1.0.0');
    
    // Migration for version 1.1.0 - Add order_id columns
    if (version_compare($current_version, '1.1.0', '<')) {
        $nominations_table = $wpdb->prefix . 'bangweulu_nominations';
        $votes_table = $wpdb->prefix . 'bangweulu_votes';
        
        // Check if order_id column exists in nominations table
        $nominations_columns = $wpdb->get_col("DESCRIBE {$nominations_table}");
        if (!in_array('order_id', $nominations_columns)) {
            $wpdb->query("ALTER TABLE {$nominations_table} ADD COLUMN order_id bigint(20) NULL AFTER payment_status");
            $wpdb->query("ALTER TABLE {$nominations_table} ADD KEY order_id (order_id)");
        }
        
        // Check if order_id column exists in votes table
        $votes_columns = $wpdb->get_col("DESCRIBE {$votes_table}");
        if (!in_array('order_id', $votes_columns)) {
            $wpdb->query("ALTER TABLE {$votes_table} ADD COLUMN order_id bigint(20) NULL AFTER total_amount");
            $wpdb->query("ALTER TABLE {$votes_table} ADD KEY order_id (order_id)");
        }
        
        update_option('bangweulu_db_version', '1.1.0');
    }
    
    // Migration for version 1.2.0 - Add approval status to nominations
    if (version_compare($current_version, '1.2.0', '<')) {
        $nominations_table = $wpdb->prefix . 'bangweulu_nominations';
        
        // Check if approval_status column exists
        $nominations_columns = $wpdb->get_col("DESCRIBE {$nominations_table}");
        if (!in_array('approval_status', $nominations_columns)) {
            $wpdb->query("ALTER TABLE {$nominations_table} ADD COLUMN approval_status varchar(50) DEFAULT 'pending' AFTER payment_status");
            $wpdb->query("ALTER TABLE {$nominations_table} ADD KEY approval_status (approval_status)");
        }
        
        update_option('bangweulu_db_version', '1.2.0');
    }
    
    // Migration for version 1.3.0 - Enhanced approval system and sponsor management
    if (version_compare($current_version, '1.3.0', '<')) {
        $nominations_table = $wpdb->prefix . 'bangweulu_nominations';
        $sponsors_table = $wpdb->prefix . 'bangweulu_sponsors';
        $sponsor_inquiries_table = $wpdb->prefix . 'bangweulu_sponsor_inquiries';
        
        // Add enhanced approval fields to nominations
        $nominations_columns = $wpdb->get_col("DESCRIBE {$nominations_table}");
        
        if (!in_array('approved_by', $nominations_columns)) {
            $wpdb->query("ALTER TABLE {$nominations_table} ADD COLUMN approved_by bigint(20) NULL AFTER approval_status");
            $wpdb->query("ALTER TABLE {$nominations_table} ADD KEY approved_by (approved_by)");
        }
        
        if (!in_array('approved_at', $nominations_columns)) {
            $wpdb->query("ALTER TABLE {$nominations_table} ADD COLUMN approved_at datetime NULL AFTER approved_by");
        }
        
        if (!in_array('rejection_reason', $nominations_columns)) {
            $wpdb->query("ALTER TABLE {$nominations_table} ADD COLUMN rejection_reason text NULL AFTER approved_at");
        }
        
        if (!in_array('nominator_email', $nominations_columns)) {
            $wpdb->query("ALTER TABLE {$nominations_table} ADD COLUMN nominator_email varchar(255) NULL AFTER mobile_number");
            $wpdb->query("ALTER TABLE {$nominations_table} ADD KEY nominator_email (nominator_email)");
        }
        
        // Add enhanced fields to sponsors table
        $sponsors_columns = $wpdb->get_col("DESCRIBE {$sponsors_table}");
        
        if (!in_array('sponsorship_level', $sponsors_columns)) {
            $wpdb->query("ALTER TABLE {$sponsors_table} ADD COLUMN sponsorship_level varchar(100) NULL AFTER website_url");
            $wpdb->query("ALTER TABLE {$sponsors_table} ADD KEY sponsorship_level (sponsorship_level)");
        }
        
        if (!in_array('updated_at', $sponsors_columns)) {
            $wpdb->query("ALTER TABLE {$sponsors_table} ADD COLUMN updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER created_at");
        }
        
        // Add enhanced fields to sponsor inquiries table
        $inquiries_columns = $wpdb->get_col("DESCRIBE {$sponsor_inquiries_table}");
        
        if (!in_array('processed_by', $inquiries_columns)) {
            $wpdb->query("ALTER TABLE {$sponsor_inquiries_table} ADD COLUMN processed_by bigint(20) NULL AFTER status");
            $wpdb->query("ALTER TABLE {$sponsor_inquiries_table} ADD KEY processed_by (processed_by)");
        }
        
        if (!in_array('processed_at', $inquiries_columns)) {
            $wpdb->query("ALTER TABLE {$sponsor_inquiries_table} ADD COLUMN processed_at datetime NULL AFTER processed_by");
        }
        
        if (!in_array('notes', $inquiries_columns)) {
            $wpdb->query("ALTER TABLE {$sponsor_inquiries_table} ADD COLUMN notes text NULL AFTER processed_at");
        }
        
        update_option('bangweulu_db_version', '1.3.0');
    }
    
    // Migration for version 1.4.0 - Fix voting period date
    if (version_compare($current_version, '1.4.0', '<')) {
        $periods_table = $wpdb->prefix . 'bangweulu_periods';
        
        // Fix voting period end date from 2025-01-03 to 2026-01-03
        $wpdb->query($wpdb->prepare(
            "UPDATE {$periods_table} SET end_date = %s WHERE period_type = %s AND end_date = %s",
            '2026-01-03 23:59:59',
            'voting',
            '2025-01-03 23:59:59'
        ));
        
        // Update event date to 2026-01-15
        update_option('bangweulu_event_date', '2026-01-15');
        
        update_option('bangweulu_db_version', '1.4.0');
    }
}

// Populate initial data function
function bangweulu_populate_initial_data() {
    global $wpdb;
    
    // Check if categories already exist
    $categories_table = $wpdb->prefix . 'bangweulu_categories';
    $existing_categories = $wpdb->get_var("SELECT COUNT(*) FROM {$categories_table}");
    
    if ($existing_categories == 0) {
        // Define all categories with their domains
        $categories_data = array(
            // 1. Music
            array('name' => 'Best Male Artist', 'domain' => 'Music', 'display_order' => 1),
            array('name' => 'Best Female Artist', 'domain' => 'Music', 'display_order' => 2),
            array('name' => 'Song of the Year', 'domain' => 'Music', 'display_order' => 3),
            array('name' => 'Best Emerging Artist', 'domain' => 'Music', 'display_order' => 4),
            array('name' => 'Best Traditional/Folk Performance', 'domain' => 'Music', 'display_order' => 5),
            array('name' => 'Best Gospel Song of the Year', 'domain' => 'Music', 'display_order' => 6),
            array('name' => 'Best Producer of the Year', 'domain' => 'Music', 'display_order' => 7),
            array('name' => 'Best Club Dj', 'domain' => 'Music', 'display_order' => 8),
            array('name' => 'Best Choral School Choir of the Year (Colleges & Univesities)', 'domain' => 'Music', 'display_order' => 9),
            
            // 2. Provincial Awards
            array('name' => 'Best Male Artist (Luapula)', 'domain' => 'Provincial Awards', 'display_order' => 1),
            array('name' => 'Best Male Artist (Muchinga)', 'domain' => 'Provincial Awards', 'display_order' => 2),
            array('name' => 'Best Male Artist (Northern)', 'domain' => 'Provincial Awards', 'display_order' => 3),
            array('name' => 'Best Female Artist (Luapula)', 'domain' => 'Provincial Awards', 'display_order' => 4),
            array('name' => 'Best Female Artist (Muchinga)', 'domain' => 'Provincial Awards', 'display_order' => 5),
            array('name' => 'Best Female Artist (Northern)', 'domain' => 'Provincial Awards', 'display_order' => 6),
            
            // 3. Film & Television
            array('name' => 'Best Short Film', 'domain' => 'Film & Television', 'display_order' => 1),
            array('name' => 'Best Actor/Actress', 'domain' => 'Film & Television', 'display_order' => 2),
            array('name' => 'Best Director', 'domain' => 'Film & Television', 'display_order' => 3),
            array('name' => 'Best Documentary', 'domain' => 'Film & Television', 'display_order' => 4),
            array('name' => 'Best Cinematography', 'domain' => 'Film & Television', 'display_order' => 5),
            array('name' => 'Best Event Photographer', 'domain' => 'Film & Television', 'display_order' => 6),
            
            // 4. Visual ,Performing Arts & Events
            array('name' => 'Best Painter/Visual Artist', 'domain' => 'Visual ,Performing Arts & Events', 'display_order' => 1),
            array('name' => 'Best event of the Year', 'domain' => 'Visual ,Performing Arts & Events', 'display_order' => 2),
            array('name' => 'Best Fashion Designer', 'domain' => 'Visual ,Performing Arts & Events', 'display_order' => 3),
            array('name' => 'Best Model', 'domain' => 'Visual ,Performing Arts & Events', 'display_order' => 4),
            
            // 5. Literature & Media
            array('name' => 'Book of the Year', 'domain' => 'Literature & Media', 'display_order' => 1),
            array('name' => 'Best Radio Personality', 'domain' => 'Literature & Media', 'display_order' => 2),
            array('name' => 'Best TV Personality', 'domain' => 'Literature & Media', 'display_order' => 3),
            array('name' => 'Best Social Media Influencer', 'domain' => 'Literature & Media', 'display_order' => 4),
            
            // 6. Honorary Awards
            array('name' => 'Lifetime Achievement Award', 'domain' => 'Honorary Awards', 'display_order' => 1),
            array('name' => 'Cultural Heritage Award', 'domain' => 'Honorary Awards', 'display_order' => 2),
            array('name' => 'Humanitarian Award', 'domain' => 'Honorary Awards', 'display_order' => 3),
        );
        
        // Insert categories
        foreach ($categories_data as $category) {
            $slug = sanitize_title($category['name']);
            $wpdb->insert(
                $categories_table,
                array(
                    'name' => $category['name'],
                    'slug' => $slug,
                    'domain' => $category['domain'],
                    'display_order' => $category['display_order'],
                    'is_active' => 1
                ),
                array('%s', '%s', '%s', '%d', '%d')
            );
        }
    }
    
    // Check if periods already exist
    $periods_table = $wpdb->prefix . 'bangweulu_periods';
    $existing_periods = $wpdb->get_var("SELECT COUNT(*) FROM {$periods_table}");
    
    if ($existing_periods == 0) {
        // Insert default periods
        $periods_data = array(
            array(
                'period_type' => 'nomination',
                'start_date' => '2025-11-08 00:00:00',
                'end_date' => '2025-11-25 23:59:59',
                'is_active' => 1
            ),
            array(
                'period_type' => 'voting',
                'start_date' => '2025-11-27 00:00:00',
                'end_date' => '2026-01-03 23:59:59',
                'is_active' => 1
            )
        );
        
        foreach ($periods_data as $period) {
            $wpdb->insert(
                $periods_table,
                $period,
                array('%s', '%s', '%s', '%d')
            );
        }
        
        // Set event date option
        update_option('bangweulu_event_date', '2026-01-31');
    }
}

// Utility functions for order linking
function bangweulu_link_nomination_to_order($nomination_id, $order_id) {
    global $wpdb;
    $table = $wpdb->prefix . 'bangweulu_nominations';
    
    return $wpdb->update(
        $table,
        array('order_id' => $order_id),
        array('id' => $nomination_id),
        array('%d'),
        array('%d')
    );
}

function bangweulu_link_vote_to_order($vote_id, $order_id) {
    global $wpdb;
    $table = $wpdb->prefix . 'bangweulu_votes';
    
    return $wpdb->update(
        $table,
        array('order_id' => $order_id),
        array('id' => $vote_id),
        array('%d'),
        array('%d')
    );
}

function bangweulu_get_nominations_by_order($order_id) {
    global $wpdb;
    $table = $wpdb->prefix . 'bangweulu_nominations';
    
    return $wpdb->get_results($wpdb->prepare(
        "SELECT * FROM {$table} WHERE order_id = %d",
        $order_id
    ));
}

function bangweulu_get_votes_by_order($order_id) {
    global $wpdb;
    $table = $wpdb->prefix . 'bangweulu_votes';
    
    return $wpdb->get_results($wpdb->prepare(
        "SELECT * FROM {$table} WHERE order_id = %d",
        $order_id
    ));
}

// Plugin deactivation
register_deactivation_hook(__FILE__, 'bangweulu_deactivate');
function bangweulu_deactivate() {
    flush_rewrite_rules();
}

// Include files
require_once BANGWEULU_PATH . 'includes/category-manager.php';
require_once BANGWEULU_PATH . 'includes/period-manager.php';
require_once BANGWEULU_PATH . 'includes/nominee-approval-system.php';
require_once BANGWEULU_PATH . 'includes/sponsor-manager.php';
require_once BANGWEULU_PATH . 'includes/admin-menu.php';
require_once BANGWEULU_PATH . 'includes/import-handler.php';
require_once BANGWEULU_PATH . 'includes/woocommerce-products.php';
require_once BANGWEULU_PATH . 'includes/cart-metadata.php';
require_once BANGWEULU_PATH . 'includes/blocks.php';
require_once BANGWEULU_PATH . 'includes/ajax-handlers.php';
require_once BANGWEULU_PATH . 'includes/shortcodes.php';

// Enqueue styles and scripts
add_action('wp_enqueue_scripts', 'bangweulu_enqueue_assets');
function bangweulu_enqueue_assets() {
    wp_enqueue_style('bangweulu-styles', BANGWEULU_URL . 'assets/css/styles.css', array(), BANGWEULU_VERSION);
    wp_enqueue_script('bangweulu-scripts', BANGWEULU_URL . 'assets/js/scripts.js', array('jquery'), BANGWEULU_VERSION, true);
    
    wp_localize_script('bangweulu-scripts', 'bangweuluAjax', array(
        'ajaxurl' => admin_url('admin-ajax.php'),
        'nonce' => wp_create_nonce('bangweulu_nonce')
    ));
}

// Enqueue admin styles
add_action('admin_enqueue_scripts', 'bangweulu_enqueue_admin_assets');
function bangweulu_enqueue_admin_assets($hook) {
    if (strpos($hook, 'bangweulu') !== false) {
        wp_enqueue_style('bangweulu-admin', BANGWEULU_URL . 'assets/css/admin.css', array(), BANGWEULU_VERSION);
        wp_enqueue_script('bangweulu-admin', BANGWEULU_URL . 'assets/js/admin.js', array('jquery'), BANGWEULU_VERSION, true);
    }
}

// Show import notice
add_action('admin_notices', 'bangweulu_import_notice');
function bangweulu_import_notice() {
    if (get_option('bangweulu_import_needed') === '1' && current_user_can('manage_options')) {
        ?>
        <div class="notice notice-warning is-dismissible">
            <p><strong>Bangweulu Awards:</strong> Your plugin is activated! 
            <a href="<?php echo admin_url('admin.php?page=bangweulu-import'); ?>" class="button button-primary">Click here to import the full site template</a></p>
        </div>
        <?php
    }
}