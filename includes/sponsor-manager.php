<?php
// Exit if accessed directly
if (!defined('ABSPATH')) exit;

/**
 * Bangweulu Sponsor Manager
 * Handles sponsor operations and database interactions
 */
class BangweuluSponsorManager {
    
    /**
     * Get all active sponsor logos
     */
    public static function getActiveSponsorLogos() {
        global $wpdb;
        $table = $wpdb->prefix . 'bangweulu_sponsors';
        
        return $wpdb->get_results(
            "SELECT * FROM {$table} WHERE is_active = 1 ORDER BY display_order ASC, name ASC"
        );
    }
    
    /**
     * Get all sponsors (including inactive)
     */
    public static function getAllSponsors() {
        global $wpdb;
        $table = $wpdb->prefix . 'bangweulu_sponsors';
        
        return $wpdb->get_results(
            "SELECT * FROM {$table} ORDER BY display_order ASC, name ASC"
        );
    }
    
    /**
     * Get sponsor by ID
     */
    public static function getSponsor($id) {
        global $wpdb;
        $table = $wpdb->prefix . 'bangweulu_sponsors';
        
        return $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$table} WHERE id = %d",
            $id
        ));
    }
    
    /**
     * Add new sponsor
     */
    public static function addSponsor($data) {
        global $wpdb;
        $table = $wpdb->prefix . 'bangweulu_sponsors';
        
        $defaults = array(
            'display_order' => 0,
            'is_active' => 1
        );
        
        $data = wp_parse_args($data, $defaults);
        
        return $wpdb->insert(
            $table,
            $data,
            array('%s', '%s', '%s', '%s', '%d', '%d')
        );
    }
    
    /**
     * Update sponsor
     */
    public static function updateSponsor($id, $data) {
        global $wpdb;
        $table = $wpdb->prefix . 'bangweulu_sponsors';
        
        return $wpdb->update(
            $table,
            $data,
            array('id' => $id),
            null,
            array('%d')
        );
    }
    
    /**
     * Delete sponsor (soft delete)
     */
    public static function deleteSponsor($id) {
        return self::updateSponsor($id, array('is_active' => 0));
    }
    
    /**
     * Update display order for multiple sponsors
     */
    public static function updateDisplayOrder($order_data) {
        global $wpdb;
        $table = $wpdb->prefix . 'bangweulu_sponsors';
        
        $success = true;
        
        foreach ($order_data as $id => $order) {
            $result = $wpdb->update(
                $table,
                array('display_order' => intval($order)),
                array('id' => intval($id)),
                array('%d'),
                array('%d')
            );
            
            if ($result === false) {
                $success = false;
            }
        }
        
        return $success;
    }
    
    /**
     * Toggle sponsor active status
     */
    public static function toggleSponsorStatus($id) {
        $sponsor = self::getSponsor($id);
        
        if (!$sponsor) {
            return false;
        }
        
        $new_status = $sponsor->is_active ? 0 : 1;
        
        return self::updateSponsor($id, array('is_active' => $new_status));
    }
    
    /**
     * Get sponsor inquiries
     */
    public static function getSponsorInquiries($status = null, $limit = 100, $offset = 0) {
        global $wpdb;
        $table = $wpdb->prefix . 'bangweulu_sponsor_inquiries';
        
        $where_clause = '';
        $params = array();
        
        if ($status) {
            $where_clause = 'WHERE status = %s';
            $params[] = $status;
        }
        
        $query = "SELECT * FROM {$table} {$where_clause} ORDER BY created_at DESC LIMIT %d OFFSET %d";
        $params[] = $limit;
        $params[] = $offset;
        
        return $wpdb->get_results($wpdb->prepare($query, $params));
    }
    
    /**
     * Get sponsor inquiry by ID
     */
    public static function getSponsorInquiry($id) {
        global $wpdb;
        $table = $wpdb->prefix . 'bangweulu_sponsor_inquiries';
        
        return $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$table} WHERE id = %d",
            $id
        ));
    }
    
    /**
     * Update sponsor inquiry status
     */
    public static function updateInquiryStatus($id, $status, $admin_id, $notes = '') {
        global $wpdb;
        $table = $wpdb->prefix . 'bangweulu_sponsor_inquiries';
        
        return $wpdb->update(
            $table,
            array(
                'status' => $status,
                'processed_by' => $admin_id,
                'processed_at' => current_time('mysql'),
                'notes' => $notes
            ),
            array('id' => $id),
            array('%s', '%d', '%s', '%s'),
            array('%d')
        );
    }
    
    /**
     * Get sponsor inquiry statistics
     */
    public static function getInquiryStats() {
        global $wpdb;
        $table = $wpdb->prefix . 'bangweulu_sponsor_inquiries';
        
        $stats = array();
        
        $stats['pending'] = $wpdb->get_var(
            "SELECT COUNT(*) FROM {$table} WHERE status = 'pending'"
        );
        
        $stats['approved'] = $wpdb->get_var(
            "SELECT COUNT(*) FROM {$table} WHERE status = 'approved'"
        );
        
        $stats['rejected'] = $wpdb->get_var(
            "SELECT COUNT(*) FROM {$table} WHERE status = 'rejected'"
        );
        
        $stats['total'] = $wpdb->get_var(
            "SELECT COUNT(*) FROM {$table}"
        );
        
        return $stats;
    }
    
    /**
     * Render sponsor grid for frontend
     */
    public static function renderSponsorGrid() {
        $sponsors = self::getActiveSponsorLogos();
        
        if (empty($sponsors)) {
            return '';
        }
        
        ob_start();
        ?>
        <div class="bangweulu-sponsors-section">
            <div class="sponsors-header">
                <h2>Our Sponsors</h2>
                <p>Thank you to our amazing sponsors who make this event possible</p>
            </div>
            
            <div class="sponsors-grid">
                <?php foreach ($sponsors as $sponsor): ?>
                    <div class="sponsor-item">
                        <?php if ($sponsor->website_url): ?>
                            <a href="<?php echo esc_url($sponsor->website_url); ?>" target="_blank" rel="noopener">
                        <?php endif; ?>
                        
                        <img src="<?php echo esc_url($sponsor->logo_url); ?>" 
                             alt="<?php echo esc_attr($sponsor->name); ?>" 
                             title="<?php echo esc_attr($sponsor->name); ?>">
                        
                        <?php if ($sponsor->website_url): ?>
                            </a>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        
        <style>
        .bangweulu-sponsors-section {
            padding: 50px 20px;
            background: #f8f9fa;
            text-align: center;
        }
        
        .sponsors-header {
            margin-bottom: 40px;
        }
        
        .sponsors-header h2 {
            margin-bottom: 10px;
            color: #333;
        }
        
        .sponsors-header p {
            color: #666;
            font-size: 1.1em;
        }
        
        .sponsors-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 30px;
            max-width: 1200px;
            margin: 0 auto;
        }
        
        .sponsor-item {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            transition: transform 0.3s ease;
        }
        
        .sponsor-item:hover {
            transform: translateY(-5px);
        }
        
        .sponsor-item img {
            max-width: 100%;
            height: auto;
            max-height: 80px;
            object-fit: contain;
        }
        
        .sponsor-item a {
            display: block;
            text-decoration: none;
        }
        </style>
        <?php
        return ob_get_clean();
    }
}