<?php
// Exit if accessed directly
if (!defined('ABSPATH')) exit;

/**
 * Bangweulu Nominee Approval System
 * Handles nomination approval workflow
 */
class BangweuluNomineeApprovalSystem {
    
    /**
     * Get nominations by status
     */
    public static function getNominationsByStatus($status = 'pending', $limit = 100, $offset = 0) {
        global $wpdb;
        $table = $wpdb->prefix . 'bangweulu_nominations';
        
        return $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM {$table} WHERE approval_status = %s 
             ORDER BY created_at DESC LIMIT %d OFFSET %d",
            $status, $limit, $offset
        ));
    }
    
    /**
     * Get all nominations with pagination
     */
    public static function getAllNominations($limit = 100, $offset = 0, $search = '') {
        global $wpdb;
        $table = $wpdb->prefix . 'bangweulu_nominations';
        
        $where_clause = '';
        $params = array();
        
        if (!empty($search)) {
            $where_clause = "WHERE (artist_name LIKE %s OR category LIKE %s OR nominator_email LIKE %s)";
            $search_term = '%' . $wpdb->esc_like($search) . '%';
            $params = array($search_term, $search_term, $search_term);
        }
        
        $query = "SELECT * FROM {$table} {$where_clause} ORDER BY created_at DESC LIMIT %d OFFSET %d";
        $params[] = $limit;
        $params[] = $offset;
        
        return $wpdb->get_results($wpdb->prepare($query, $params));
    }
    
    /**
     * Get nomination by ID
     */
    public static function getNomination($id) {
        global $wpdb;
        $table = $wpdb->prefix . 'bangweulu_nominations';
        
        return $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$table} WHERE id = %d",
            $id
        ));
    }
    
    /**
     * Approve nomination
     */
    public static function approveNomination($id, $admin_id) {
        global $wpdb;
        $table = $wpdb->prefix . 'bangweulu_nominations';
        
        $result = $wpdb->update(
            $table,
            array(
                'approval_status' => 'approved',
                'approved_by' => $admin_id,
                'approved_at' => current_time('mysql'),
                'rejection_reason' => null
            ),
            array('id' => $id),
            array('%s', '%d', '%s', '%s'),
            array('%d')
        );
        
        if ($result) {
            // Send approval notification
            self::sendApprovalNotification($id);
        }
        
        return $result !== false;
    }
    
    /**
     * Reject nomination
     */
    public static function rejectNomination($id, $admin_id, $reason = '') {
        global $wpdb;
        $table = $wpdb->prefix . 'bangweulu_nominations';
        
        $result = $wpdb->update(
            $table,
            array(
                'approval_status' => 'rejected',
                'approved_by' => $admin_id,
                'approved_at' => current_time('mysql'),
                'rejection_reason' => $reason
            ),
            array('id' => $id),
            array('%s', '%d', '%s', '%s'),
            array('%d')
        );
        
        if ($result) {
            // Send rejection notification
            self::sendRejectionNotification($id, $reason);
        }
        
        return $result !== false;
    }
    
    /**
     * Bulk approve nominations
     */
    public static function bulkApprove($nomination_ids, $admin_id) {
        $results = array();
        
        foreach ($nomination_ids as $id) {
            $results[$id] = self::approveNomination($id, $admin_id);
        }
        
        return $results;
    }
    
    /**
     * Bulk reject nominations
     */
    public static function bulkReject($nomination_ids, $admin_id, $reason = '') {
        $results = array();
        
        foreach ($nomination_ids as $id) {
            $results[$id] = self::rejectNomination($id, $admin_id, $reason);
        }
        
        return $results;
    }
    
    /**
     * Get approved nominees for a category
     */
    public static function getApprovedNominees($category) {
        global $wpdb;
        $table = $wpdb->prefix . 'bangweulu_nominations';
        
        return $wpdb->get_results($wpdb->prepare(
            "SELECT DISTINCT artist_name FROM {$table} 
             WHERE category = %s AND approval_status = 'approved' 
             ORDER BY artist_name ASC",
            $category
        ));
    }
    
    /**
     * Get approval statistics
     */
    public static function getApprovalStats() {
        global $wpdb;
        $table = $wpdb->prefix . 'bangweulu_nominations';
        
        $stats = array();
        
        $stats['pending'] = $wpdb->get_var(
            "SELECT COUNT(*) FROM {$table} WHERE approval_status = 'pending'"
        );
        
        $stats['approved'] = $wpdb->get_var(
            "SELECT COUNT(*) FROM {$table} WHERE approval_status = 'approved'"
        );
        
        $stats['rejected'] = $wpdb->get_var(
            "SELECT COUNT(*) FROM {$table} WHERE approval_status = 'rejected'"
        );
        
        $stats['total'] = $wpdb->get_var(
            "SELECT COUNT(*) FROM {$table}"
        );
        
        return $stats;
    }
    
    /**
     * Send approval notification email
     */
    public static function sendApprovalNotification($nomination_id) {
        $nomination = self::getNomination($nomination_id);
        
        if (!$nomination || empty($nomination->nominator_email)) {
            return false;
        }
        
        $subject = 'Your nomination has been approved - Bangweulu Awards';
        $message = "Dear Nominator,\n\n";
        $message .= "Great news! Your nomination has been approved:\n\n";
        $message .= "Category: {$nomination->category}\n";
        $message .= "Artist: {$nomination->artist_name}\n\n";
        $message .= "The nominated artist is now eligible for voting when the voting period opens.\n\n";
        $message .= "Thank you for your participation in the Bangweulu Creative Arts Awards!\n\n";
        $message .= "Best regards,\n";
        $message .= "Bangweulu Awards Team";
        
        return wp_mail($nomination->nominator_email, $subject, $message);
    }
    
    /**
     * Send rejection notification email
     */
    public static function sendRejectionNotification($nomination_id, $reason = '') {
        $nomination = self::getNomination($nomination_id);
        
        if (!$nomination || empty($nomination->nominator_email)) {
            return false;
        }
        
        $subject = 'Update on your nomination - Bangweulu Awards';
        $message = "Dear Nominator,\n\n";
        $message .= "Thank you for your nomination submission:\n\n";
        $message .= "Category: {$nomination->category}\n";
        $message .= "Artist: {$nomination->artist_name}\n\n";
        $message .= "After review, we were unable to approve this nomination";
        
        if (!empty($reason)) {
            $message .= " for the following reason:\n\n{$reason}\n\n";
        } else {
            $message .= ".\n\n";
        }
        
        $message .= "We encourage you to submit other nominations that meet our criteria.\n\n";
        $message .= "Thank you for your interest in the Bangweulu Creative Arts Awards!\n\n";
        $message .= "Best regards,\n";
        $message .= "Bangweulu Awards Team";
        
        return wp_mail($nomination->nominator_email, $subject, $message);
    }
    
    /**
     * Get nominations count by category
     */
    public static function getNominationCountsByCategory() {
        global $wpdb;
        $table = $wpdb->prefix . 'bangweulu_nominations';
        
        return $wpdb->get_results(
            "SELECT category, 
                    COUNT(*) as total,
                    SUM(CASE WHEN approval_status = 'pending' THEN 1 ELSE 0 END) as pending,
                    SUM(CASE WHEN approval_status = 'approved' THEN 1 ELSE 0 END) as approved,
                    SUM(CASE WHEN approval_status = 'rejected' THEN 1 ELSE 0 END) as rejected
             FROM {$table} 
             GROUP BY category 
             ORDER BY category"
        );
    }
    
    /**
     * Check if nomination exists for artist in category
     */
    public static function nominationExists($category, $artist_name, $status = null) {
        global $wpdb;
        $table = $wpdb->prefix . 'bangweulu_nominations';
        
        $where_clause = "WHERE category = %s AND artist_name = %s";
        $params = array($category, $artist_name);
        
        if ($status) {
            $where_clause .= " AND approval_status = %s";
            $params[] = $status;
        }
        
        $count = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$table} {$where_clause}",
            $params
        ));
        
        return $count > 0;
    }
}