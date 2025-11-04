<?php
// Exit if accessed directly
if (!defined('ABSPATH')) exit;

/**
 * Bangweulu Period Manager
 * Handles period detection and management
 */
class BangweuluPeriodManager {
    
    /**
     * Get current active period
     */
    public static function getCurrentPeriod() {
        global $wpdb;
        $table = $wpdb->prefix . 'bangweulu_periods';
        $current_time = current_time('mysql');
        
        $period = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$table} 
             WHERE is_active = 1 
             AND start_date <= %s 
             AND end_date >= %s 
             ORDER BY start_date ASC 
             LIMIT 1",
            $current_time,
            $current_time
        ));
        
        return $period ? $period->period_type : null;
    }
    
    /**
     * Check if currently in nomination period
     */
    public static function isNominationPeriod() {
        return self::getCurrentPeriod() === 'nomination';
    }
    
    /**
     * Check if currently in voting period
     */
    public static function isVotingPeriod() {
        return self::getCurrentPeriod() === 'voting';
    }
    
    /**
     * Get next period information
     */
    public static function getNextPeriodInfo() {
        global $wpdb;
        $table = $wpdb->prefix . 'bangweulu_periods';
        $current_time = current_time('mysql');
        
        $next_period = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$table} 
             WHERE is_active = 1 
             AND start_date > %s 
             ORDER BY start_date ASC 
             LIMIT 1",
            $current_time
        ));
        
        if (!$next_period) {
            return null;
        }
        
        return array(
            'type' => $next_period->period_type,
            'start_date' => $next_period->start_date,
            'end_date' => $next_period->end_date,
            'days_until' => self::getDaysUntil($next_period->start_date)
        );
    }
    
    /**
     * Get period by type
     */
    public static function getPeriod($type) {
        global $wpdb;
        $table = $wpdb->prefix . 'bangweulu_periods';
        
        return $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$table} WHERE period_type = %s AND is_active = 1",
            $type
        ));
    }
    
    /**
     * Get all periods
     */
    public static function getAllPeriods() {
        global $wpdb;
        $table = $wpdb->prefix . 'bangweulu_periods';
        
        return $wpdb->get_results(
            "SELECT * FROM {$table} WHERE is_active = 1 ORDER BY start_date ASC"
        );
    }
    
    /**
     * Update period dates
     */
    public static function updatePeriod($type, $start_date, $end_date) {
        global $wpdb;
        $table = $wpdb->prefix . 'bangweulu_periods';
        
        // Validate dates (exclude current period type from overlap check)
        if (!self::validatePeriodDates($start_date, $end_date, $type)) {
            return false;
        }
        
        return $wpdb->update(
            $table,
            array(
                'start_date' => $start_date,
                'end_date' => $end_date
            ),
            array('period_type' => $type),
            array('%s', '%s'),
            array('%s')
        );
    }
    
    /**
     * Validate period dates
     */
    public static function validatePeriodDates($start_date, $end_date, $exclude_type = null) {
        $start = new DateTime($start_date);
        $end = new DateTime($end_date);
        
        // End date must be after start date
        if ($end <= $start) {
            return false;
        }
        
        // Check for overlapping periods (excluding the current period type if specified)
        global $wpdb;
        $table = $wpdb->prefix . 'bangweulu_periods';
        
        $where_clause = "WHERE is_active = 1";
        $params = array($start_date, $start_date, $end_date, $end_date, $start_date, $end_date);
        
        if ($exclude_type) {
            $where_clause .= " AND period_type != %s";
            $params[] = $exclude_type;
        }
        
        $overlapping = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$table} 
             {$where_clause}
             AND (
                 (start_date <= %s AND end_date >= %s) OR
                 (start_date <= %s AND end_date >= %s) OR
                 (start_date >= %s AND end_date <= %s)
             )",
            ...$params
        ));
        
        return $overlapping == 0;
    }
    
    /**
     * Get days until a specific date
     */
    public static function getDaysUntil($target_date) {
        $now = new DateTime(current_time('mysql'));
        $target = new DateTime($target_date);
        
        if ($target <= $now) {
            return 0;
        }
        
        $diff = $now->diff($target);
        return $diff->days;
    }
    
    /**
     * Get period status message
     */
    public static function getPeriodStatusMessage() {
        $current_period = self::getCurrentPeriod();
        $current_time = current_time('mysql');
        
        // Debug: Check if we're before nomination period starts
        if ($current_time < '2025-11-08 00:00:00') {
            $days_until = self::getDaysUntil('2025-11-08 00:00:00');
            return array(
                'status' => 'waiting',
                'message' => "Nominations open in {$days_until} days (November 8th, 2025).",
                'action' => null,
                'action_text' => null
            );
        }
        
        if ($current_period === 'nomination') {
            $period = self::getPeriod('nomination');
            $days_left = self::getDaysUntil($period->end_date);
            return array(
                'status' => 'nomination',
                'message' => "Nominations are open! {$days_left} days remaining.",
                'action' => 'nominate',
                'action_text' => 'Nominate Now'
            );
        } elseif ($current_period === 'voting') {
            $period = self::getPeriod('voting');
            $days_left = self::getDaysUntil($period->end_date);
            return array(
                'status' => 'voting',
                'message' => "Voting is open! {$days_left} days remaining.",
                'action' => 'vote',
                'action_text' => 'Vote Now'
            );
        } else {
            // Check if we're between nomination and voting periods
            if ($current_time > '2025-11-25 23:59:59' && $current_time < '2025-11-27 00:00:00') {
                return array(
                    'status' => 'waiting',
                    'message' => 'Voting opens on November 27th, 2025.',
                    'action' => null,
                    'action_text' => null
                );
            }
            
            $next_period = self::getNextPeriodInfo();
            if ($next_period) {
                return array(
                    'status' => 'waiting',
                    'message' => ucfirst($next_period['type']) . " opens in {$next_period['days_until']} days.",
                    'action' => null,
                    'action_text' => null
                );
            } else {
                return array(
                    'status' => 'closed',
                    'message' => 'Awards period has ended. Thank you for participating!',
                    'action' => null,
                    'action_text' => null
                );
            }
        }
    }
    
    /**
     * Get countdown target date
     */
    public static function getCountdownTarget() {
        $current_period = self::getCurrentPeriod();
        
        if ($current_period === 'nomination') {
            $period = self::getPeriod('nomination');
            return $period->end_date;
        } elseif ($current_period === 'voting') {
            $period = self::getPeriod('voting');
            return $period->end_date;
        } else {
            $next_period = self::getNextPeriodInfo();
            if ($next_period) {
                return $next_period['start_date'];
            }
        }
        
        return null;
    }
    
    /**
     * Get appropriate redirect URL based on current period
     */
    public static function getRedirectUrl() {
        $current_period = self::getCurrentPeriod();
        
        if ($current_period === 'nomination') {
            return home_url('/nominate');
        } elseif ($current_period === 'voting') {
            return home_url('/vote');
        }
        
        return home_url('/categories');
    }
    
    /**
     * Create or update a period
     */
    public static function createOrUpdatePeriod($type, $start_date, $end_date) {
        global $wpdb;
        $table = $wpdb->prefix . 'bangweulu_periods';
        
        // Check if period exists
        $existing = self::getPeriod($type);
        
        if ($existing) {
            return self::updatePeriod($type, $start_date, $end_date);
        } else {
            // Create new period
            if (!self::validatePeriodDates($start_date, $end_date)) {
                return false;
            }
            
            return $wpdb->insert(
                $table,
                array(
                    'period_type' => $type,
                    'start_date' => $start_date,
                    'end_date' => $end_date,
                    'is_active' => 1
                ),
                array('%s', '%s', '%s', '%d')
            );
        }
    }
    
    /**
     * Get period duration in days
     */
    public static function getPeriodDuration($type) {
        $period = self::getPeriod($type);
        if (!$period) {
            return 0;
        }
        
        $start = new DateTime($period->start_date);
        $end = new DateTime($period->end_date);
        $diff = $start->diff($end);
        
        return $diff->days;
    }
    
    /**
     * Check if a period is currently active
     */
    public static function isPeriodActive($type) {
        return self::getCurrentPeriod() === $type;
    }
    
    /**
     * Get time remaining in current period (in seconds)
     */
    public static function getTimeRemainingInCurrentPeriod() {
        $current_period = self::getCurrentPeriod();
        if (!$current_period) {
            return 0;
        }
        
        $period = self::getPeriod($current_period);
        if (!$period) {
            return 0;
        }
        
        $now = new DateTime(current_time('mysql'));
        $end = new DateTime($period->end_date);
        
        if ($end <= $now) {
            return 0;
        }
        
        return $end->getTimestamp() - $now->getTimestamp();
    }
}