<?php
// Exit if accessed directly
if (!defined('ABSPATH')) exit;

/**
 * Bangweulu Category Manager
 * Handles category operations and database interactions
 */
class BangweuluCategoryManager {
    
    /**
     * Get all categories grouped by domain
     */
    public static function get_categories_by_domain() {
        global $wpdb;
        $table = $wpdb->prefix . 'bangweulu_categories';
        
        $categories = $wpdb->get_results(
            "SELECT * FROM {$table} WHERE is_active = 1 ORDER BY domain, display_order ASC"
        );
        
        $grouped = array();
        foreach ($categories as $category) {
            if (!isset($grouped[$category->domain])) {
                $grouped[$category->domain] = array();
            }
            $grouped[$category->domain][] = $category;
        }
        
        return $grouped;
    }
    
    /**
     * Get all active categories as flat array
     */
    public static function get_all_categories() {
        global $wpdb;
        $table = $wpdb->prefix . 'bangweulu_categories';
        
        return $wpdb->get_results(
            "SELECT * FROM {$table} WHERE is_active = 1 ORDER BY domain, display_order ASC"
        );
    }
    
    /**
     * Get category by name
     */
    public static function get_category_by_name($name) {
        global $wpdb;
        $table = $wpdb->prefix . 'bangweulu_categories';
        
        return $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$table} WHERE name = %s AND is_active = 1",
            $name
        ));
    }
    
    /**
     * Get categories for dropdown
     */
    public static function get_categories_for_dropdown() {
        $categories = self::get_all_categories();
        $options = array();
        
        foreach ($categories as $category) {
            $options[] = array(
                'value' => $category->name,
                'label' => $category->name,
                'domain' => $category->domain
            );
        }
        
        return $options;
    }
    
    /**
     * Get domain icon mapping
     */
    public static function get_domain_icons() {
        return array(
            'Music' => '🎵',
            'Provincial Awards' => '🏆',
            'Film & Television' => '🎬',
            'Visual ,Performing Arts & Events' => '🎨',
            'Literature & Media' => '📚',
            'Honorary Awards' => '⭐'
        );
    }
    
    /**
     * Get category icon
     */
    public static function get_category_icon($domain) {
        $icons = self::get_domain_icons();
        return isset($icons[$domain]) ? $icons[$domain] : '🏆';
    }
    
    /**
     * Add new category
     */
    public static function add_category($name, $domain, $display_order = 0, $description = '') {
        global $wpdb;
        $table = $wpdb->prefix . 'bangweulu_categories';
        
        $slug = sanitize_title($name);
        
        return $wpdb->insert(
            $table,
            array(
                'name' => $name,
                'slug' => $slug,
                'domain' => $domain,
                'display_order' => $display_order,
                'description' => $description,
                'is_active' => 1
            ),
            array('%s', '%s', '%s', '%d', '%s', '%d')
        );
    }
    
    /**
     * Update category
     */
    public static function update_category($id, $data) {
        global $wpdb;
        $table = $wpdb->prefix . 'bangweulu_categories';
        
        if (isset($data['name'])) {
            $data['slug'] = sanitize_title($data['name']);
        }
        
        return $wpdb->update(
            $table,
            $data,
            array('id' => $id),
            null,
            array('%d')
        );
    }
    
    /**
     * Delete category (soft delete)
     */
    public static function delete_category($id) {
        return self::update_category($id, array('is_active' => 0));
    }
    
    /**
     * Get category statistics
     */
    public static function get_category_stats() {
        global $wpdb;
        $categories_table = $wpdb->prefix . 'bangweulu_categories';
        $nominations_table = $wpdb->prefix . 'bangweulu_nominations';
        $votes_table = $wpdb->prefix . 'bangweulu_votes';
        
        $stats = array();
        $categories = self::get_all_categories();
        
        foreach ($categories as $category) {
            $nomination_count = $wpdb->get_var($wpdb->prepare(
                "SELECT COUNT(*) FROM {$nominations_table} WHERE category = %s",
                $category->name
            ));
            
            $vote_count = $wpdb->get_var($wpdb->prepare(
                "SELECT COALESCE(SUM(number_of_votes), 0) FROM {$votes_table} WHERE category = %s",
                $category->name
            ));
            
            $stats[] = array(
                'category' => $category,
                'nominations' => intval($nomination_count),
                'votes' => intval($vote_count)
            );
        }
        
        return $stats;
    }
}