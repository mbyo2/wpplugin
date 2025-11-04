<?php
// Exit if accessed directly
if (!defined('ABSPATH')) exit;

// Enqueue admin scripts and styles
add_action('admin_enqueue_scripts', 'bangweulu_admin_enqueue_scripts');
function bangweulu_admin_enqueue_scripts($hook) {
    // Only load on our admin pages
    if (strpos($hook, 'bangweulu') === false) {
        return;
    }
    
    // Enqueue WordPress media library
    wp_enqueue_media();
    
    // Enqueue jQuery UI for sortable functionality
    wp_enqueue_script('jquery-ui-sortable');
    
    // Enqueue admin styles
    wp_enqueue_style('bangweulu-admin', plugin_dir_url(__FILE__) . '../assets/css/admin.css', array(), '1.0.0');
    
    // Enqueue admin scripts
    wp_enqueue_script('bangweulu-admin', plugin_dir_url(__FILE__) . '../assets/js/admin.js', array('jquery', 'jquery-ui-sortable'), '1.0.0', true);
    
    // Localize script for AJAX
    wp_localize_script('bangweulu-admin', 'bangweulu_admin', array(
        'ajax_url' => admin_url('admin-ajax.php'),
        'nonce' => wp_create_nonce('bangweulu_admin_nonce')
    ));
}

// Add admin menu
add_action('admin_menu', 'bangweulu_admin_menu');
function bangweulu_admin_menu() {
    add_menu_page(
        'Bangweulu Awards',
        'Bangweulu Awards',
        'manage_options',
        'bangweulu-dashboard',
        'bangweulu_dashboard_page',
        'dashicons-awards',
        30
    );
    
    add_submenu_page(
        'bangweulu-dashboard',
        'Import Full Site',
        'Import Full Site',
        'manage_options',
        'bangweulu-import',
        'bangweulu_import_page'
    );
    
    add_submenu_page(
        'bangweulu-dashboard',
        'Nominations',
        'Nominations',
        'manage_options',
        'bangweulu-nominations',
        'bangweulu_nominations_page'
    );
    
    add_submenu_page(
        'bangweulu-dashboard',
        'Votes',
        'Votes',
        'manage_options',
        'bangweulu-votes',
        'bangweulu_votes_page'
    );
    
    add_submenu_page(
        'bangweulu-dashboard',
        'Sponsors',
        'Sponsors',
        'manage_options',
        'bangweulu-sponsors',
        'bangweulu_sponsors_page'
    );
    
    add_submenu_page(
        'bangweulu-dashboard',
        'Periods',
        'Periods',
        'manage_options',
        'bangweulu-periods',
        'bangweulu_periods_page'
    );
    
    add_submenu_page(
        'bangweulu-dashboard',
        'Settings',
        'Settings',
        'manage_options',
        'bangweulu-settings',
        'bangweulu_settings_page'
    );
}

// Dashboard page
function bangweulu_dashboard_page() {
    // Get comprehensive statistics
    $approval_stats = BangweuluNomineeApprovalSystem::getApprovalStats();
    $sponsor_stats = BangweuluSponsorManager::getInquiryStats();
    $period_status = BangweuluPeriodManager::getPeriodStatusMessage();
    $category_stats = BangweuluCategoryManager::get_category_stats();
    
    global $wpdb;
    $votes_count = $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}bangweulu_votes");
    $total_vote_amount = $wpdb->get_var("SELECT COALESCE(SUM(number_of_votes), 0) FROM {$wpdb->prefix}bangweulu_votes WHERE payment_status = 'completed'");
    
    ?>
    <div class="wrap bangweulu-admin">
        <h1>Bangweulu Creative Arts Awards Dashboard</h1>
        
        <!-- Period Status -->
        <div class="bangweulu-period-status">
            <div class="period-card">
                <h3>Current Period Status</h3>
                <p class="period-message"><?php echo esc_html($period_status['message']); ?></p>
                <span class="period-badge period-<?php echo esc_attr($period_status['status']); ?>">
                    <?php echo esc_html(ucfirst($period_status['status'])); ?>
                </span>
            </div>
        </div>
        
        <!-- Main Statistics -->
        <div class="bangweulu-stats-grid">
            <div class="stat-card">
                <div class="stat-icon">📝</div>
                <h2><?php echo esc_html($approval_stats['total']); ?></h2>
                <p>Total Nominations</p>
                <div class="stat-breakdown">
                    <span class="pending"><?php echo esc_html($approval_stats['pending']); ?> Pending</span>
                    <span class="approved"><?php echo esc_html($approval_stats['approved']); ?> Approved</span>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">🗳️</div>
                <h2><?php echo esc_html($votes_count); ?></h2>
                <p>Total Vote Transactions</p>
                <div class="stat-breakdown">
                    <span class="votes"><?php echo esc_html($total_vote_amount); ?> Total Votes Cast</span>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">🤝</div>
                <h2><?php echo esc_html($sponsor_stats['total']); ?></h2>
                <p>Sponsor Inquiries</p>
                <div class="stat-breakdown">
                    <span class="pending"><?php echo esc_html($sponsor_stats['pending']); ?> Pending</span>
                    <span class="approved"><?php echo esc_html($sponsor_stats['approved']); ?> Approved</span>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">🏆</div>
                <h2><?php echo count($category_stats); ?></h2>
                <p>Award Categories</p>
                <div class="stat-breakdown">
                    <span class="categories">Across 6 Domains</span>
                </div>
            </div>
        </div>
        
        <!-- Category Performance -->
        <div class="bangweulu-category-performance">
            <h2>Category Performance</h2>
            <div class="category-stats-table">
                <table class="wp-list-table widefat fixed striped">
                    <thead>
                        <tr>
                            <th>Category</th>
                            <th>Nominations</th>
                            <th>Total Votes</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach (array_slice($category_stats, 0, 10) as $stat): ?>
                        <tr>
                            <td><strong><?php echo esc_html($stat['category']->name); ?></strong></td>
                            <td><?php echo esc_html($stat['nominations']); ?></td>
                            <td><?php echo esc_html($stat['votes']); ?></td>
                            <td>
                                <?php if ($stat['nominations'] > 0): ?>
                                    <span class="status-badge status-approved">Active</span>
                                <?php else: ?>
                                    <span class="status-badge status-pending">No Nominations</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    
    <style>
    .bangweulu-admin {
        max-width: 1200px;
    }
    
    .bangweulu-period-status {
        margin: 20px 0;
    }
    
    .period-card {
        background: #fff;
        border: 1px solid #ccd0d4;
        border-radius: 8px;
        padding: 20px;
        text-align: center;
    }
    
    .period-message {
        font-size: 1.1em;
        margin: 10px 0;
    }
    
    .period-badge {
        display: inline-block;
        padding: 6px 12px;
        border-radius: 4px;
        font-size: 12px;
        font-weight: 600;
        text-transform: uppercase;
    }
    
    .period-nomination { background: #46b450; color: white; }
    .period-voting { background: #0073aa; color: white; }
    .period-waiting { background: #f56e28; color: white; }
    .period-closed { background: #dc3232; color: white; }
    
    .bangweulu-stats-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
        gap: 20px;
        margin: 20px 0;
    }
    
    .stat-card {
        background: #fff;
        border: 1px solid #ccd0d4;
        border-radius: 8px;
        padding: 20px;
        text-align: center;
    }
    
    .stat-icon {
        font-size: 2.5em;
        margin-bottom: 10px;
    }
    
    .stat-card h2 {
        font-size: 2.5em;
        margin: 10px 0;
        color: #23282d;
    }
    
    .stat-card p {
        font-size: 1.1em;
        color: #666;
        margin-bottom: 10px;
    }
    
    .stat-breakdown {
        display: flex;
        justify-content: space-around;
        font-size: 0.9em;
    }
    
    .stat-breakdown .pending { color: #f56e28; }
    .stat-breakdown .approved { color: #46b450; }
    .stat-breakdown .votes { color: #0073aa; }
    .stat-breakdown .categories { color: #666; }
    
    .bangweulu-category-performance {
        background: #fff;
        border: 1px solid #ccd0d4;
        border-radius: 8px;
        padding: 20px;
        margin: 20px 0;
    }
    
    .bangweulu-category-performance h2 {
        margin-top: 0;
        border-bottom: 1px solid #eee;
        padding-bottom: 10px;
    }
    </style>
    <?php
}

// Import page
function bangweulu_import_page() {
    ?>
    <div class="wrap bangweulu-import-page">
        <h1>Import Full Site Template</h1>
        
        <?php if (get_option('bangweulu_import_completed') === '1'): ?>
            <div class="notice notice-success">
                <p><strong>Site already imported!</strong> You can re-import if needed, but this will reset all content.</p>
            </div>
        <?php endif; ?>
        
        <div class="bangweulu-import-card">
            <h2>🎯 One-Click Full Site Import</h2>
            <p>This will import:</p>
            <ul>
                <li>✓ All pages (Home, Categories, Nominate, Vote)</li>
                <li>✓ WooCommerce products for each category</li>
                <li>✓ Custom blocks and templates</li>
                <li>✓ Design system and styles</li>
                <li>✓ Navigation menus</li>
                <li>✓ Theme configuration for Astra</li>
            </ul>
            
            <div class="import-actions">
                <button id="bangweulu-import-btn" class="button button-primary button-hero">
                    🚀 Import Full Site Now
                </button>
                <div id="import-progress" style="display:none;">
                    <div class="import-spinner"></div>
                    <p id="import-status">Importing...</p>
                </div>
            </div>
        </div>
        
        <div id="import-result"></div>
    </div>
    
    <script>
    jQuery(document).ready(function($) {
        $('#bangweulu-import-btn').on('click', function() {
            if (!confirm('This will import the full site. Continue?')) return;
            
            var $btn = $(this);
            $btn.prop('disabled', true);
            $('#import-progress').show();
            
            $.ajax({
                url: ajaxurl,
                type: 'POST',
                data: {
                    action: 'bangweulu_run_import',
                    nonce: '<?php echo wp_create_nonce('bangweulu_import'); ?>'
                },
                success: function(response) {
                    $('#import-progress').hide();
                    if (response.success) {
                        $('#import-result').html('<div class="notice notice-success"><p><strong>Success!</strong> ' + response.data.message + '</p></div>');
                        setTimeout(function() {
                            window.location.reload();
                        }, 2000);
                    } else {
                        $('#import-result').html('<div class="notice notice-error"><p><strong>Error:</strong> ' + response.data.message + '</p></div>');
                        $btn.prop('disabled', false);
                    }
                },
                error: function() {
                    $('#import-progress').hide();
                    $('#import-result').html('<div class="notice notice-error"><p>Import failed. Please try again.</p></div>');
                    $btn.prop('disabled', false);
                }
            });
        });
    });
    </script>
    <?php
}

// Nominations page
function bangweulu_nominations_page() {
    // Handle bulk actions
    if (isset($_POST['bulk_action']) && isset($_POST['nomination_ids'])) {
        check_admin_referer('bangweulu_nominations_bulk');
        
        $action = sanitize_text_field($_POST['bulk_action']);
        $nomination_ids = array_map('intval', $_POST['nomination_ids']);
        $admin_id = get_current_user_id();
        
        if ($action === 'approve') {
            BangweuluNomineeApprovalSystem::bulkApprove($nomination_ids, $admin_id);
            echo '<div class="notice notice-success"><p>Selected nominations have been approved.</p></div>';
        } elseif ($action === 'reject') {
            $reason = sanitize_textarea_field($_POST['rejection_reason'] ?? '');
            BangweuluNomineeApprovalSystem::bulkReject($nomination_ids, $admin_id, $reason);
            echo '<div class="notice notice-success"><p>Selected nominations have been rejected.</p></div>';
        }
    }
    
    // Handle individual actions
    if (isset($_GET['action']) && isset($_GET['nomination_id'])) {
        $action = sanitize_text_field($_GET['action']);
        $nomination_id = intval($_GET['nomination_id']);
        $admin_id = get_current_user_id();
        
        if ($action === 'approve') {
            BangweuluNomineeApprovalSystem::approveNomination($nomination_id, $admin_id);
            echo '<div class="notice notice-success"><p>Nomination approved successfully.</p></div>';
        } elseif ($action === 'reject') {
            $reason = sanitize_textarea_field($_GET['reason'] ?? '');
            BangweuluNomineeApprovalSystem::rejectNomination($nomination_id, $admin_id, $reason);
            echo '<div class="notice notice-success"><p>Nomination rejected successfully.</p></div>';
        }
    }
    
    // Get filter parameters
    $status_filter = isset($_GET['status']) ? sanitize_text_field($_GET['status']) : '';
    $search = isset($_GET['s']) ? sanitize_text_field($_GET['s']) : '';
    
    // Get nominations
    if ($status_filter) {
        $nominations = BangweuluNomineeApprovalSystem::getNominationsByStatus($status_filter);
    } else {
        $nominations = BangweuluNomineeApprovalSystem::getAllNominations(100, 0, $search);
    }
    
    // Get approval statistics
    $stats = BangweuluNomineeApprovalSystem::getApprovalStats();
    ?>
    <div class="wrap">
        <h1>Nominations Management</h1>
        
        <!-- Statistics -->
        <div class="bangweulu-stats-row">
            <div class="stat-box">
                <h3><?php echo esc_html($stats['total']); ?></h3>
                <p>Total Nominations</p>
            </div>
            <div class="stat-box pending">
                <h3><?php echo esc_html($stats['pending']); ?></h3>
                <p>Pending Review</p>
            </div>
            <div class="stat-box approved">
                <h3><?php echo esc_html($stats['approved']); ?></h3>
                <p>Approved</p>
            </div>
            <div class="stat-box rejected">
                <h3><?php echo esc_html($stats['rejected']); ?></h3>
                <p>Rejected</p>
            </div>
        </div>
        
        <!-- Filters -->
        <div class="tablenav top">
            <div class="alignleft actions">
                <form method="get">
                    <input type="hidden" name="page" value="bangweulu-nominations">
                    <select name="status">
                        <option value="">All Statuses</option>
                        <option value="pending" <?php selected($status_filter, 'pending'); ?>>Pending</option>
                        <option value="approved" <?php selected($status_filter, 'approved'); ?>>Approved</option>
                        <option value="rejected" <?php selected($status_filter, 'rejected'); ?>>Rejected</option>
                    </select>
                    <input type="search" name="s" value="<?php echo esc_attr($search); ?>" placeholder="Search nominations...">
                    <input type="submit" class="button" value="Filter">
                </form>
            </div>
        </div>
        
        <!-- Nominations Table -->
        <form method="post">
            <?php wp_nonce_field('bangweulu_nominations_bulk'); ?>
            <table class="wp-list-table widefat fixed striped">
                <thead>
                    <tr>
                        <td class="manage-column column-cb check-column">
                            <input type="checkbox" id="cb-select-all-1">
                        </td>
                        <th>Category</th>
                        <th>Artist</th>
                        <th>Nominator Email</th>
                        <th>Status</th>
                        <th>Payment Status</th>
                        <th>Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($nominations)): ?>
                        <tr>
                            <td colspan="8">No nominations found.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($nominations as $nom): ?>
                        <tr>
                            <th class="check-column">
                                <input type="checkbox" name="nomination_ids[]" value="<?php echo esc_attr($nom->id); ?>">
                            </th>
                            <td><?php echo esc_html($nom->category); ?></td>
                            <td><strong><?php echo esc_html($nom->artist_name); ?></strong></td>
                            <td><?php echo esc_html($nom->nominator_email ?: 'N/A'); ?></td>
                            <td>
                                <span class="status-badge status-<?php echo esc_attr($nom->approval_status); ?>">
                                    <?php echo esc_html(ucfirst($nom->approval_status)); ?>
                                </span>
                            </td>
                            <td><?php echo esc_html(ucfirst($nom->payment_status)); ?></td>
                            <td><?php echo esc_html(date('M j, Y', strtotime($nom->created_at))); ?></td>
                            <td>
                                <?php if ($nom->approval_status === 'pending'): ?>
                                    <a href="<?php echo esc_url(add_query_arg(array('action' => 'approve', 'nomination_id' => $nom->id))); ?>" 
                                       class="button button-small button-primary">Approve</a>
                                    <a href="<?php echo esc_url(add_query_arg(array('action' => 'reject', 'nomination_id' => $nom->id))); ?>" 
                                       class="button button-small">Reject</a>
                                <?php else: ?>
                                    <span class="description">
                                        <?php echo esc_html(ucfirst($nom->approval_status)); ?>
                                        <?php if ($nom->approved_at): ?>
                                            on <?php echo esc_html(date('M j, Y', strtotime($nom->approved_at))); ?>
                                        <?php endif; ?>
                                    </span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
            
            <!-- Bulk Actions -->
            <div class="tablenav bottom">
                <div class="alignleft actions">
                    <select name="bulk_action">
                        <option value="">Bulk Actions</option>
                        <option value="approve">Approve</option>
                        <option value="reject">Reject</option>
                    </select>
                    <input type="text" name="rejection_reason" placeholder="Rejection reason (optional)" style="display:none;">
                    <input type="submit" class="button" value="Apply">
                </div>
            </div>
        </form>
    </div>
    
    <style>
    .bangweulu-stats-row {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 20px;
        margin: 20px 0;
    }
    
    .stat-box {
        background: #fff;
        border: 1px solid #ccd0d4;
        border-radius: 4px;
        padding: 20px;
        text-align: center;
    }
    
    .stat-box h3 {
        font-size: 2em;
        margin: 0 0 10px 0;
        color: #23282d;
    }
    
    .stat-box.pending h3 { color: #f56e28; }
    .stat-box.approved h3 { color: #46b450; }
    .stat-box.rejected h3 { color: #dc3232; }
    
    .status-badge {
        padding: 4px 8px;
        border-radius: 3px;
        font-size: 11px;
        font-weight: 600;
        text-transform: uppercase;
    }
    
    .status-pending { background: #f56e28; color: white; }
    .status-approved { background: #46b450; color: white; }
    .status-rejected { background: #dc3232; color: white; }
    </style>
    
    <script>
    jQuery(document).ready(function($) {
        // Show/hide rejection reason field
        $('select[name="bulk_action"]').on('change', function() {
            if ($(this).val() === 'reject') {
                $('input[name="rejection_reason"]').show();
            } else {
                $('input[name="rejection_reason"]').hide();
            }
        });
        
        // Select all checkbox functionality
        $('#cb-select-all-1').on('change', function() {
            $('input[name="nomination_ids[]"]').prop('checked', this.checked);
        });
    });
    </script>
    <?php
}

// Votes page
function bangweulu_votes_page() {
    global $wpdb;
    $table = $wpdb->prefix . 'bangweulu_votes';
    $votes = $wpdb->get_results("SELECT * FROM $table ORDER BY created_at DESC LIMIT 100");
    ?>
    <div class="wrap">
        <h1>Votes</h1>
        <table class="wp-list-table widefat fixed striped">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Category</th>
                    <th>Artist</th>
                    <th>Votes</th>
                    <th>Amount</th>
                    <th>Mobile</th>
                    <th>Status</th>
                    <th>Date</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($votes as $vote): ?>
                <tr>
                    <td><?php echo esc_html($vote->id); ?></td>
                    <td><?php echo esc_html($vote->category); ?></td>
                    <td><?php echo esc_html($vote->artist_name); ?></td>
                    <td><?php echo esc_html($vote->number_of_votes); ?></td>
                    <td>K<?php echo esc_html($vote->total_amount); ?></td>
                    <td><?php echo esc_html($vote->mobile_number); ?></td>
                    <td><?php echo esc_html($vote->payment_status); ?></td>
                    <td><?php echo esc_html($vote->created_at); ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php
}

// Sponsors page
function bangweulu_sponsors_page() {
    // Handle sponsor actions
    if (isset($_POST['add_sponsor'])) {
        check_admin_referer('bangweulu_add_sponsor');
        
        $sponsor_data = array(
            'name' => sanitize_text_field($_POST['sponsor_name']),
            'logo_url' => esc_url_raw($_POST['logo_url']),
            'website_url' => esc_url_raw($_POST['website_url']),
            'sponsorship_level' => sanitize_text_field($_POST['sponsorship_level']),
            'display_order' => intval($_POST['display_order'])
        );
        
        if (BangweuluSponsorManager::addSponsor($sponsor_data)) {
            echo '<div class="notice notice-success"><p>Sponsor added successfully!</p></div>';
        } else {
            echo '<div class="notice notice-error"><p>Failed to add sponsor.</p></div>';
        }
    }
    
    // Handle sponsor inquiry status updates
    if (isset($_POST['update_inquiry_status']) && isset($_POST['inquiry_id'])) {
        check_admin_referer('bangweulu_update_inquiry');
        
        $inquiry_id = intval($_POST['inquiry_id']);
        $status = sanitize_text_field($_POST['status']);
        $notes = sanitize_textarea_field($_POST['notes']);
        $admin_id = get_current_user_id();
        
        if (BangweuluSponsorManager::updateInquiryStatus($inquiry_id, $status, $admin_id, $notes)) {
            echo '<div class="notice notice-success"><p>Inquiry status updated successfully!</p></div>';
        } else {
            echo '<div class="notice notice-error"><p>Failed to update inquiry status.</p></div>';
        }
    }
    
    // Handle sponsor toggle
    if (isset($_GET['action']) && $_GET['action'] === 'toggle' && isset($_GET['sponsor_id'])) {
        $sponsor_id = intval($_GET['sponsor_id']);
        if (BangweuluSponsorManager::toggleSponsorStatus($sponsor_id)) {
            echo '<div class="notice notice-success"><p>Sponsor status updated!</p></div>';
        }
    }
    
    // Handle sponsor deletion
    if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['sponsor_id'])) {
        check_admin_referer('bangweulu_delete_sponsor_' . $_GET['sponsor_id']);
        $sponsor_id = intval($_GET['sponsor_id']);
        if (BangweuluSponsorManager::deleteSponsor($sponsor_id)) {
            echo '<div class="notice notice-success"><p>Sponsor deleted successfully!</p></div>';
        }
    }
    
    // Handle display order updates via AJAX
    if (isset($_POST['update_sponsor_order'])) {
        check_admin_referer('bangweulu_update_sponsor_order');
        
        $order_data = array();
        if (isset($_POST['sponsor_order']) && is_array($_POST['sponsor_order'])) {
            foreach ($_POST['sponsor_order'] as $index => $sponsor_id) {
                $order_data[intval($sponsor_id)] = $index + 1;
            }
            
            if (BangweuluSponsorManager::updateDisplayOrder($order_data)) {
                wp_send_json_success('Display order updated successfully!');
            } else {
                wp_send_json_error('Failed to update display order.');
            }
        }
        wp_send_json_error('Invalid order data.');
    }
    
    // Get data
    $sponsors = BangweuluSponsorManager::getAllSponsors();
    $inquiries = BangweuluSponsorManager::getSponsorInquiries();
    $inquiry_stats = BangweuluSponsorManager::getInquiryStats();
    
    ?>
    <div class="wrap">
        <h1>Sponsors Management</h1>
        
        <!-- Statistics -->
        <div class="bangweulu-stats-row">
            <div class="stat-box">
                <h3><?php echo count($sponsors); ?></h3>
                <p>Total Sponsors</p>
            </div>
            <div class="stat-box pending">
                <h3><?php echo esc_html($inquiry_stats['pending']); ?></h3>
                <p>Pending Inquiries</p>
            </div>
            <div class="stat-box approved">
                <h3><?php echo esc_html($inquiry_stats['approved']); ?></h3>
                <p>Approved Inquiries</p>
            </div>
            <div class="stat-box">
                <h3><?php echo count(array_filter($sponsors, function($s) { return $s->is_active; })); ?></h3>
                <p>Active Sponsors</p>
            </div>
        </div>
        
        <!-- Add New Sponsor -->
        <div class="bangweulu-admin-section">
            <h2>Add New Sponsor</h2>
            <form method="post" class="bangweulu-sponsor-form">
                <?php wp_nonce_field('bangweulu_add_sponsor'); ?>
                <table class="form-table">
                    <tr>
                        <th><label for="sponsor_name">Sponsor Name *</label></th>
                        <td><input type="text" name="sponsor_name" id="sponsor_name" required class="regular-text"></td>
                    </tr>
                    <tr>
                        <th><label for="logo_url">Logo *</label></th>
                        <td>
                            <input type="url" name="logo_url" id="logo_url" required class="regular-text" placeholder="Logo URL">
                            <button type="button" class="button" id="upload_logo_button">Upload Logo</button>
                            <div id="logo_preview" style="margin-top: 10px;"></div>
                        </td>
                    </tr>
                    <tr>
                        <th><label for="website_url">Website URL</label></th>
                        <td><input type="url" name="website_url" id="website_url" class="regular-text"></td>
                    </tr>
                    <tr>
                        <th><label for="sponsorship_level">Sponsorship Level</label></th>
                        <td>
                            <select name="sponsorship_level" id="sponsorship_level">
                                <option value="">Select level (optional)</option>
                                <option value="Title Sponsor">Title Sponsor</option>
                                <option value="Platinum Sponsor">Platinum Sponsor</option>
                                <option value="Gold Sponsor">Gold Sponsor</option>
                                <option value="Silver Sponsor">Silver Sponsor</option>
                                <option value="Bronze Sponsor">Bronze Sponsor</option>
                                <option value="Category Sponsor">Category Sponsor</option>
                                <option value="Media Partner">Media Partner</option>
                            </select>
                        </td>
                    </tr>
                    <tr>
                        <th><label for="display_order">Display Order</label></th>
                        <td><input type="number" name="display_order" id="display_order" value="0" class="small-text"></td>
                    </tr>
                </table>
                <p><input type="submit" name="add_sponsor" class="button button-primary" value="Add Sponsor"></p>
            </form>
        </div>
        
        <!-- Current Sponsors -->
        <div class="bangweulu-admin-section">
            <h2>Current Sponsors 
                <span class="description">(Drag to reorder)</span>
            </h2>
            <div id="sponsors-sortable-container">
                <table class="wp-list-table widefat fixed striped" id="sponsors-table">
                    <thead>
                        <tr>
                            <th width="50">Drag</th>
                            <th width="80">Logo</th>
                            <th>Name</th>
                            <th>Level</th>
                            <th width="60">Order</th>
                            <th width="80">Status</th>
                            <th width="150">Actions</th>
                        </tr>
                    </thead>
                    <tbody id="sponsors-sortable">
                        <?php if (empty($sponsors)): ?>
                            <tr><td colspan="7">No sponsors found.</td></tr>
                        <?php else: ?>
                            <?php foreach ($sponsors as $sponsor): ?>
                            <tr data-sponsor-id="<?php echo esc_attr($sponsor->id); ?>" class="sponsor-row">
                                <td class="drag-handle">
                                    <span class="dashicons dashicons-menu" title="Drag to reorder"></span>
                                </td>
                                <td>
                                    <img src="<?php echo esc_url($sponsor->logo_url); ?>" 
                                         alt="<?php echo esc_attr($sponsor->name); ?>" 
                                         style="max-width: 60px; max-height: 40px; object-fit: contain; border-radius: 4px;">
                                </td>
                                <td>
                                    <strong><?php echo esc_html($sponsor->name); ?></strong>
                                    <?php if ($sponsor->website_url): ?>
                                        <br><a href="<?php echo esc_url($sponsor->website_url); ?>" target="_blank" class="row-title">
                                            <span class="dashicons dashicons-external" style="font-size: 12px;"></span> Visit Website
                                        </a>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="sponsorship-level-badge level-<?php echo esc_attr(strtolower(str_replace(' ', '-', $sponsor->sponsorship_level ?: 'none'))); ?>">
                                        <?php echo esc_html($sponsor->sponsorship_level ?: 'General'); ?>
                                    </span>
                                </td>
                                <td class="display-order"><?php echo esc_html($sponsor->display_order); ?></td>
                                <td>
                                    <label class="toggle-switch">
                                        <input type="checkbox" 
                                               class="sponsor-toggle" 
                                               data-sponsor-id="<?php echo esc_attr($sponsor->id); ?>"
                                               <?php checked($sponsor->is_active, 1); ?>>
                                        <span class="toggle-slider"></span>
                                    </label>
                                </td>
                                <td>
                                    <div class="row-actions">
                                        <button type="button" class="button button-small edit-sponsor-btn" 
                                                data-sponsor-id="<?php echo esc_attr($sponsor->id); ?>"
                                                title="Edit Sponsor">
                                            <span class="dashicons dashicons-edit"></span>
                                        </button>
                                        <a href="<?php echo esc_url(wp_nonce_url(add_query_arg(array('action' => 'delete', 'sponsor_id' => $sponsor->id)), 'bangweulu_delete_sponsor_' . $sponsor->id)); ?>" 
                                           class="button button-small button-link-delete"
                                           onclick="return confirm('Are you sure you want to delete this sponsor?')"
                                           title="Delete Sponsor">
                                            <span class="dashicons dashicons-trash"></span>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
        
        <!-- Sponsor Inquiries -->
        <div class="bangweulu-admin-section">
            <h2>Sponsor Inquiries 
                <span class="description">(<?php echo count($inquiries); ?> total)</span>
            </h2>
            
            <!-- Inquiry Filters -->
            <div class="tablenav top">
                <div class="alignleft actions">
                    <form method="get" style="display: inline-flex; gap: 10px; align-items: center;">
                        <input type="hidden" name="page" value="bangweulu-sponsors">
                        <select name="inquiry_status" onchange="this.form.submit()">
                            <option value="">All Statuses</option>
                            <option value="pending" <?php selected(isset($_GET['inquiry_status']) ? $_GET['inquiry_status'] : '', 'pending'); ?>>Pending</option>
                            <option value="approved" <?php selected(isset($_GET['inquiry_status']) ? $_GET['inquiry_status'] : '', 'approved'); ?>>Approved</option>
                            <option value="rejected" <?php selected(isset($_GET['inquiry_status']) ? $_GET['inquiry_status'] : '', 'rejected'); ?>>Rejected</option>
                        </select>
                        <input type="search" name="inquiry_search" value="<?php echo esc_attr(isset($_GET['inquiry_search']) ? $_GET['inquiry_search'] : ''); ?>" placeholder="Search inquiries...">
                        <input type="submit" class="button" value="Filter">
                    </form>
                </div>
            </div>
            
            <table class="wp-list-table widefat fixed striped">
                <thead>
                    <tr>
                        <th width="20%">Company</th>
                        <th width="15%">Contact</th>
                        <th width="20%">Email & Phone</th>
                        <th width="12%">Level Interest</th>
                        <th width="10%">Status</th>
                        <th width="10%">Date</th>
                        <th width="13%">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($inquiries)): ?>
                        <tr><td colspan="7" style="text-align: center; padding: 40px;">
                            <div style="color: #666;">
                                <span class="dashicons dashicons-businessman" style="font-size: 48px; margin-bottom: 10px;"></span>
                                <p>No sponsor inquiries found.</p>
                            </div>
                        </td></tr>
                    <?php else: ?>
                        <?php foreach ($inquiries as $inquiry): ?>
                        <tr class="inquiry-row" data-inquiry-id="<?php echo esc_attr($inquiry->id); ?>">
                            <td>
                                <strong><?php echo esc_html($inquiry->company_name); ?></strong>
                                <?php if ($inquiry->message): ?>
                                    <br><small class="description" title="<?php echo esc_attr($inquiry->message); ?>">
                                        <?php echo esc_html(wp_trim_words($inquiry->message, 8)); ?>
                                    </small>
                                <?php endif; ?>
                            </td>
                            <td><?php echo esc_html($inquiry->contact_person); ?></td>
                            <td>
                                <a href="mailto:<?php echo esc_attr($inquiry->email); ?>" title="Send Email">
                                    <span class="dashicons dashicons-email-alt"></span> <?php echo esc_html($inquiry->email); ?>
                                </a>
                                <br>
                                <a href="tel:<?php echo esc_attr($inquiry->phone); ?>" title="Call">
                                    <span class="dashicons dashicons-phone"></span> <?php echo esc_html($inquiry->phone); ?>
                                </a>
                            </td>
                            <td>
                                <?php if ($inquiry->sponsorship_level): ?>
                                    <span class="sponsorship-level-badge level-<?php echo esc_attr(strtolower(str_replace(' ', '-', $inquiry->sponsorship_level))); ?>">
                                        <?php echo esc_html($inquiry->sponsorship_level); ?>
                                    </span>
                                <?php else: ?>
                                    <span class="description">Not specified</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="status-badge status-<?php echo esc_attr($inquiry->status); ?>">
                                    <?php echo esc_html(ucfirst($inquiry->status)); ?>
                                </span>
                            </td>
                            <td>
                                <?php echo esc_html(date('M j, Y', strtotime($inquiry->created_at))); ?>
                                <br><small class="description"><?php echo esc_html(date('g:i A', strtotime($inquiry->created_at))); ?></small>
                            </td>
                            <td>
                                <div class="row-actions">
                                    <?php if ($inquiry->status === 'pending'): ?>
                                        <button type="button" class="button button-small button-primary update-inquiry-btn" 
                                                data-inquiry-id="<?php echo esc_attr($inquiry->id); ?>"
                                                data-company="<?php echo esc_attr($inquiry->company_name); ?>"
                                                title="Update Status">
                                            <span class="dashicons dashicons-edit"></span>
                                        </button>
                                        <button type="button" class="button button-small quick-approve-btn" 
                                                data-inquiry-id="<?php echo esc_attr($inquiry->id); ?>"
                                                title="Quick Approve">
                                            <span class="dashicons dashicons-yes-alt"></span>
                                        </button>
                                    <?php else: ?>
                                        <span class="description">
                                            Processed
                                            <?php if ($inquiry->processed_at): ?>
                                                <br><small><?php echo esc_html(date('M j, Y', strtotime($inquiry->processed_at))); ?></small>
                                            <?php endif; ?>
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <!-- Update Inquiry Modal -->
    <div id="inquiry-modal" style="display:none;">
        <div class="modal-content">
            <h3>Update Sponsor Inquiry Status</h3>
            <form method="post" id="inquiry-status-form">
                <?php wp_nonce_field('bangweulu_update_inquiry'); ?>
                <input type="hidden" name="inquiry_id" id="modal-inquiry-id">
                
                <div class="inquiry-details" id="inquiry-details">
                    <!-- Inquiry details will be populated via JavaScript -->
                </div>
                
                <table class="form-table">
                    <tr>
                        <th><label for="modal-status">New Status *</label></th>
                        <td>
                            <select name="status" id="modal-status" required>
                                <option value="">Select Status</option>
                                <option value="approved">✅ Approved</option>
                                <option value="rejected">❌ Rejected</option>
                            </select>
                        </td>
                    </tr>
                    <tr>
                        <th><label for="modal-notes">Admin Notes</label></th>
                        <td>
                            <textarea name="notes" id="modal-notes" rows="4" class="large-text" 
                                      placeholder="Add any notes about this decision..."></textarea>
                            <p class="description">These notes are for internal use and will not be sent to the sponsor.</p>
                        </td>
                    </tr>
                </table>
                
                <div class="modal-actions">
                    <input type="submit" name="update_inquiry_status" class="button button-primary" value="Update Status">
                    <button type="button" class="button modal-close">Cancel</button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Quick Approve Confirmation Modal -->
    <div id="quick-approve-modal" style="display:none;">
        <div class="modal-content">
            <h3>Quick Approve Sponsor</h3>
            <p>Are you sure you want to approve this sponsor inquiry?</p>
            <div class="sponsor-quick-details" id="sponsor-quick-details">
                <!-- Details will be populated via JavaScript -->
            </div>
            <div class="modal-actions">
                <button type="button" class="button button-primary" id="confirm-quick-approve">Yes, Approve</button>
                <button type="button" class="button modal-close">Cancel</button>
            </div>
        </div>
    </div>
    
    <style>
    .bangweulu-admin-section {
        background: #fff;
        border: 1px solid #ccd0d4;
        border-radius: 4px;
        padding: 20px;
        margin: 20px 0;
    }
    
    .bangweulu-admin-section h2 {
        margin-top: 0;
        border-bottom: 1px solid #eee;
        padding-bottom: 10px;
    }
    
    /* Drag and Drop Styles */
    .drag-handle {
        cursor: move;
        text-align: center;
        color: #666;
    }
    
    .drag-handle:hover {
        color: #0073aa;
    }
    
    .sponsor-row.ui-sortable-helper {
        background: #f0f8ff;
        box-shadow: 0 2px 8px rgba(0,0,0,0.2);
    }
    
    .sponsor-row.ui-sortable-placeholder {
        background: #e8f4f8;
        border: 2px dashed #0073aa;
        visibility: visible !important;
    }
    
    /* Toggle Switch Styles */
    .toggle-switch {
        position: relative;
        display: inline-block;
        width: 50px;
        height: 24px;
    }
    
    .toggle-switch input {
        opacity: 0;
        width: 0;
        height: 0;
    }
    
    .toggle-slider {
        position: absolute;
        cursor: pointer;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background-color: #ccc;
        transition: .4s;
        border-radius: 24px;
    }
    
    .toggle-slider:before {
        position: absolute;
        content: "";
        height: 18px;
        width: 18px;
        left: 3px;
        bottom: 3px;
        background-color: white;
        transition: .4s;
        border-radius: 50%;
    }
    
    input:checked + .toggle-slider {
        background-color: #46b450;
    }
    
    input:checked + .toggle-slider:before {
        transform: translateX(26px);
    }
    
    /* Sponsorship Level Badges */
    .sponsorship-level-badge {
        display: inline-block;
        padding: 4px 8px;
        border-radius: 12px;
        font-size: 11px;
        font-weight: 600;
        text-transform: uppercase;
    }
    
    .level-title-sponsor { background: #8e44ad; color: white; }
    .level-platinum-sponsor { background: #95a5a6; color: white; }
    .level-gold-sponsor { background: #f39c12; color: white; }
    .level-silver-sponsor { background: #bdc3c7; color: #2c3e50; }
    .level-bronze-sponsor { background: #d35400; color: white; }
    .level-category-sponsor { background: #3498db; color: white; }
    .level-media-partner { background: #e74c3c; color: white; }
    .level-none, .level-general { background: #ecf0f1; color: #2c3e50; }
    
    /* Row Actions */
    .row-actions {
        display: flex;
        gap: 5px;
    }
    
    .row-actions .button {
        padding: 4px 8px;
        min-height: auto;
    }
    
    /* Modal Styles */
    #inquiry-modal {
        position: fixed;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%);
        background: white;
        border: 1px solid #ccd0d4;
        border-radius: 4px;
        padding: 20px;
        box-shadow: 0 5px 15px rgba(0,0,0,0.3);
        z-index: 9999;
        min-width: 400px;
    }
    
    #inquiry-modal::backdrop {
        background: rgba(0,0,0,0.5);
    }
    
    /* Media Library Integration */
    #logo_preview img {
        max-width: 150px;
        max-height: 100px;
        object-fit: contain;
        border: 1px solid #ddd;
        border-radius: 4px;
        padding: 5px;
    }
    
    /* Loading States */
    .loading {
        opacity: 0.6;
        pointer-events: none;
    }
    
    .spinner {
        display: inline-block;
        width: 16px;
        height: 16px;
        border: 2px solid #f3f3f3;
        border-top: 2px solid #0073aa;
        border-radius: 50%;
        animation: spin 1s linear infinite;
    }
    
    @keyframes spin {
        0% { transform: rotate(0deg); }
        100% { transform: rotate(360deg); }
    }
    </style>
    
    <script>
    jQuery(document).ready(function($) {
        // Media Library Integration
        var mediaUploader;
        
        $('#upload_logo_button').on('click', function(e) {
            e.preventDefault();
            
            if (mediaUploader) {
                mediaUploader.open();
                return;
            }
            
            mediaUploader = wp.media.frames.file_frame = wp.media({
                title: 'Choose Logo',
                button: {
                    text: 'Choose Logo'
                },
                multiple: false,
                library: {
                    type: 'image'
                }
            });
            
            mediaUploader.on('select', function() {
                var attachment = mediaUploader.state().get('selection').first().toJSON();
                $('#logo_url').val(attachment.url);
                $('#logo_preview').html('<img src="' + attachment.url + '" alt="Logo Preview">');
            });
            
            mediaUploader.open();
        });
        
        // Logo URL input change handler
        $('#logo_url').on('change', function() {
            var url = $(this).val();
            if (url) {
                $('#logo_preview').html('<img src="' + url + '" alt="Logo Preview">');
            } else {
                $('#logo_preview').empty();
            }
        });
        
        // Drag and Drop Functionality
        if ($('#sponsors-sortable').length) {
            $('#sponsors-sortable').sortable({
                handle: '.drag-handle',
                placeholder: 'ui-sortable-placeholder',
                helper: function(e, tr) {
                    var $originals = tr.children();
                    var $helper = tr.clone();
                    $helper.children().each(function(index) {
                        $(this).width($originals.eq(index).width());
                    });
                    return $helper;
                },
                update: function(event, ui) {
                    var order = [];
                    $('#sponsors-sortable tr').each(function(index) {
                        var sponsorId = $(this).data('sponsor-id');
                        if (sponsorId) {
                            order.push(sponsorId);
                            $(this).find('.display-order').text(index + 1);
                        }
                    });
                    
                    // Update display order via AJAX
                    $.ajax({
                        url: ajaxurl,
                        type: 'POST',
                        data: {
                            action: 'bangweulu_update_sponsor_order',
                            sponsor_order: order,
                            nonce: '<?php echo wp_create_nonce('bangweulu_update_sponsor_order'); ?>'
                        },
                        success: function(response) {
                            if (response.success) {
                                showNotice('Display order updated successfully!', 'success');
                            } else {
                                showNotice('Failed to update display order.', 'error');
                            }
                        },
                        error: function() {
                            showNotice('Error updating display order.', 'error');
                        }
                    });
                }
            });
        }
        
        // Toggle Switch Functionality
        $('.sponsor-toggle').on('change', function() {
            var $toggle = $(this);
            var sponsorId = $toggle.data('sponsor-id');
            var $row = $toggle.closest('tr');
            
            $row.addClass('loading');
            
            $.ajax({
                url: ajaxurl,
                type: 'POST',
                data: {
                    action: 'bangweulu_toggle_sponsor',
                    sponsor_id: sponsorId,
                    nonce: '<?php echo wp_create_nonce('bangweulu_toggle_sponsor'); ?>'
                },
                success: function(response) {
                    $row.removeClass('loading');
                    if (response.success) {
                        showNotice('Sponsor status updated!', 'success');
                    } else {
                        // Revert toggle if failed
                        $toggle.prop('checked', !$toggle.prop('checked'));
                        showNotice('Failed to update sponsor status.', 'error');
                    }
                },
                error: function() {
                    $row.removeClass('loading');
                    $toggle.prop('checked', !$toggle.prop('checked'));
                    showNotice('Error updating sponsor status.', 'error');
                }
            });
        });
        
        // Inquiry Modal Functionality
        $('.update-inquiry-btn').on('click', function() {
            var inquiryId = $(this).data('inquiry-id');
            var company = $(this).data('company');
            
            $('#modal-inquiry-id').val(inquiryId);
            $('#inquiry-modal').show();
        });
        
        // Edit Sponsor Functionality (placeholder for future enhancement)
        $('.edit-sponsor-btn').on('click', function() {
            var sponsorId = $(this).data('sponsor-id');
            showNotice('Edit functionality coming soon!', 'info');
        });
        
        // Helper function to show notices
        function showNotice(message, type) {
            var noticeClass = 'notice-' + type;
            var $notice = $('<div class="notice ' + noticeClass + ' is-dismissible"><p>' + message + '</p></div>');
            $('.wrap h1').after($notice);
            
            setTimeout(function() {
                $notice.fadeOut(function() {
                    $(this).remove();
                });
            }, 3000);
        }
    });
    
    function closeInquiryModal() {
        document.getElementById('inquiry-modal').style.display = 'none';
    }
    </script>
    <?php
}

// Periods page
function bangweulu_periods_page() {
    // Handle period updates
    if (isset($_POST['update_periods'])) {
        check_admin_referer('bangweulu_update_periods');
        
        $nomination_start = sanitize_text_field($_POST['nomination_start']);
        $nomination_end = sanitize_text_field($_POST['nomination_end']);
        $voting_start = sanitize_text_field($_POST['voting_start']);
        $voting_end = sanitize_text_field($_POST['voting_end']);
        
        $errors = array();
        $success = array();
        
        // Validate nomination period
        if (!empty($nomination_start) && !empty($nomination_end)) {
            if (BangweuluPeriodManager::validatePeriodDates($nomination_start, $nomination_end)) {
                if (BangweuluPeriodManager::updatePeriod('nomination', $nomination_start, $nomination_end)) {
                    $success[] = 'Nomination period updated successfully!';
                } else {
                    $errors[] = 'Failed to update nomination period.';
                }
            } else {
                $errors[] = 'Invalid nomination period dates or overlapping with other periods.';
            }
        }
        
        // Validate voting period
        if (!empty($voting_start) && !empty($voting_end)) {
            if (BangweuluPeriodManager::validatePeriodDates($voting_start, $voting_end)) {
                if (BangweuluPeriodManager::updatePeriod('voting', $voting_start, $voting_end)) {
                    $success[] = 'Voting period updated successfully!';
                } else {
                    $errors[] = 'Failed to update voting period.';
                }
            } else {
                $errors[] = 'Invalid voting period dates or overlapping with other periods.';
            }
        }
        
        // Display messages
        foreach ($success as $message) {
            echo '<div class="notice notice-success"><p>' . esc_html($message) . '</p></div>';
        }
        foreach ($errors as $message) {
            echo '<div class="notice notice-error"><p>' . esc_html($message) . '</p></div>';
        }
    }
    
    // Get current periods
    $nomination_period = BangweuluPeriodManager::getPeriod('nomination');
    $voting_period = BangweuluPeriodManager::getPeriod('voting');
    $current_period = BangweuluPeriodManager::getCurrentPeriod();
    $period_status = BangweuluPeriodManager::getPeriodStatusMessage();
    
    ?>
    <div class="wrap">
        <h1>Period Management</h1>
        
        <!-- Current Status -->
        <div class="bangweulu-period-status-card">
            <h2>Current Status</h2>
            <div class="period-status-display">
                <div class="status-indicator status-<?php echo esc_attr($period_status['status']); ?>">
                    <span class="status-dot"></span>
                    <strong><?php echo esc_html(ucfirst($period_status['status'])); ?></strong>
                </div>
                <p class="status-message"><?php echo esc_html($period_status['message']); ?></p>
                
                <?php if ($current_period): ?>
                    <div class="countdown-display" id="period-countdown">
                        <!-- Countdown will be populated by JavaScript -->
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Period Configuration -->
        <div class="bangweulu-admin-section">
            <h2>Configure Award Periods</h2>
            <p class="description">Set the dates for nomination and voting periods. Periods cannot overlap.</p>
            
            <form method="post" class="period-config-form">
                <?php wp_nonce_field('bangweulu_update_periods'); ?>
                
                <div class="period-config-grid">
                    <!-- Nomination Period -->
                    <div class="period-config-section">
                        <h3>
                            <span class="dashicons dashicons-edit"></span>
                            Nomination Period
                        </h3>
                        
                        <div class="period-fields">
                            <div class="field-group">
                                <label for="nomination_start">Start Date & Time</label>
                                <input type="datetime-local" 
                                       name="nomination_start" 
                                       id="nomination_start" 
                                       value="<?php echo $nomination_period ? esc_attr(date('Y-m-d\TH:i', strtotime($nomination_period->start_date))) : ''; ?>"
                                       class="regular-text">
                            </div>
                            
                            <div class="field-group">
                                <label for="nomination_end">End Date & Time</label>
                                <input type="datetime-local" 
                                       name="nomination_end" 
                                       id="nomination_end" 
                                       value="<?php echo $nomination_period ? esc_attr(date('Y-m-d\TH:i', strtotime($nomination_period->end_date))) : ''; ?>"
                                       class="regular-text">
                            </div>
                        </div>
                        
                        <?php if ($nomination_period): ?>
                            <div class="period-info">
                                <p><strong>Duration:</strong> <?php echo esc_html(BangweuluPeriodManager::getDaysUntil($nomination_period->start_date) > 0 ? 'Not started' : (BangweuluPeriodManager::getDaysUntil($nomination_period->end_date) > 0 ? 'Active' : 'Ended')); ?></p>
                                <?php if ($current_period === 'nomination'): ?>
                                    <p class="period-active">✅ Currently Active</p>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Voting Period -->
                    <div class="period-config-section">
                        <h3>
                            <span class="dashicons dashicons-yes"></span>
                            Voting Period
                        </h3>
                        
                        <div class="period-fields">
                            <div class="field-group">
                                <label for="voting_start">Start Date & Time</label>
                                <input type="datetime-local" 
                                       name="voting_start" 
                                       id="voting_start" 
                                       value="<?php echo $voting_period ? esc_attr(date('Y-m-d\TH:i', strtotime($voting_period->start_date))) : ''; ?>"
                                       class="regular-text">
                            </div>
                            
                            <div class="field-group">
                                <label for="voting_end">End Date & Time</label>
                                <input type="datetime-local" 
                                       name="voting_end" 
                                       id="voting_end" 
                                       value="<?php echo $voting_period ? esc_attr(date('Y-m-d\TH:i', strtotime($voting_period->end_date))) : ''; ?>"
                                       class="regular-text">
                            </div>
                        </div>
                        
                        <?php if ($voting_period): ?>
                            <div class="period-info">
                                <p><strong>Duration:</strong> <?php echo esc_html(BangweuluPeriodManager::getDaysUntil($voting_period->start_date) > 0 ? 'Not started' : (BangweuluPeriodManager::getDaysUntil($voting_period->end_date) > 0 ? 'Active' : 'Ended')); ?></p>
                                <?php if ($current_period === 'voting'): ?>
                                    <p class="period-active">✅ Currently Active</p>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <div class="period-validation-info">
                    <h4>Validation Rules:</h4>
                    <ul>
                        <li>End date must be after start date</li>
                        <li>Periods cannot overlap</li>
                        <li>Voting period typically starts after nomination period ends</li>
                        <li>All times are in your site's timezone: <strong><?php echo esc_html(wp_timezone_string()); ?></strong></li>
                    </ul>
                </div>
                
                <p class="submit">
                    <input type="submit" name="update_periods" class="button button-primary button-large" value="Update Periods">
                    <button type="button" class="button button-secondary" id="preview-periods">Preview Timeline</button>
                </p>
            </form>
        </div>
        
        <!-- Period Timeline -->
        <div class="bangweulu-admin-section">
            <h2>Period Timeline</h2>
            <div class="period-timeline" id="period-timeline">
                <?php
                $all_periods = BangweuluPeriodManager::getAllPeriods();
                if (!empty($all_periods)):
                ?>
                    <div class="timeline-container">
                        <?php foreach ($all_periods as $period): ?>
                            <div class="timeline-item period-<?php echo esc_attr($period->period_type); ?> <?php echo ($current_period === $period->period_type) ? 'active' : ''; ?>">
                                <div class="timeline-marker"></div>
                                <div class="timeline-content">
                                    <h4><?php echo esc_html(ucfirst($period->period_type)); ?> Period</h4>
                                    <p class="timeline-dates">
                                        <strong>Start:</strong> <?php echo esc_html(date('M j, Y g:i A', strtotime($period->start_date))); ?><br>
                                        <strong>End:</strong> <?php echo esc_html(date('M j, Y g:i A', strtotime($period->end_date))); ?>
                                    </p>
                                    <p class="timeline-duration">
                                        Duration: <?php 
                                        $start = new DateTime($period->start_date);
                                        $end = new DateTime($period->end_date);
                                        $diff = $start->diff($end);
                                        echo esc_html($diff->days . ' days');
                                        ?>
                                    </p>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p class="no-periods">No periods configured yet. Please set up your nomination and voting periods above.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <style>
    .bangweulu-period-status-card {
        background: #fff;
        border: 1px solid #ccd0d4;
        border-radius: 8px;
        padding: 20px;
        margin: 20px 0;
        box-shadow: 0 1px 3px rgba(0,0,0,0.1);
    }
    
    .period-status-display {
        display: flex;
        flex-direction: column;
        align-items: center;
        text-align: center;
        padding: 20px;
    }
    
    .status-indicator {
        display: flex;
        align-items: center;
        gap: 10px;
        font-size: 1.2em;
        margin-bottom: 10px;
    }
    
    .status-dot {
        width: 12px;
        height: 12px;
        border-radius: 50%;
        display: inline-block;
    }
    
    .status-nomination .status-dot { background: #46b450; }
    .status-voting .status-dot { background: #0073aa; }
    .status-waiting .status-dot { background: #f56e28; }
    .status-closed .status-dot { background: #dc3232; }
    
    .status-message {
        font-size: 1.1em;
        margin: 10px 0;
        color: #666;
    }
    
    .countdown-display {
        background: #f8f9fa;
        border: 1px solid #e9ecef;
        border-radius: 6px;
        padding: 15px;
        margin-top: 15px;
        font-family: monospace;
        font-size: 1.1em;
    }
    
    .period-config-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 30px;
        margin: 20px 0;
    }
    
    .period-config-section {
        background: #f9f9f9;
        border: 1px solid #ddd;
        border-radius: 6px;
        padding: 20px;
    }
    
    .period-config-section h3 {
        margin-top: 0;
        display: flex;
        align-items: center;
        gap: 8px;
        color: #23282d;
        border-bottom: 1px solid #ddd;
        padding-bottom: 10px;
    }
    
    .field-group {
        margin-bottom: 15px;
    }
    
    .field-group label {
        display: block;
        font-weight: 600;
        margin-bottom: 5px;
    }
    
    .period-info {
        background: #fff;
        border: 1px solid #ddd;
        border-radius: 4px;
        padding: 10px;
        margin-top: 15px;
    }
    
    .period-active {
        color: #46b450;
        font-weight: 600;
    }
    
    .period-validation-info {
        background: #e7f3ff;
        border: 1px solid #b3d9ff;
        border-radius: 4px;
        padding: 15px;
        margin: 20px 0;
    }
    
    .period-validation-info h4 {
        margin-top: 0;
        color: #0073aa;
    }
    
    .period-validation-info ul {
        margin: 10px 0 0 20px;
    }
    
    .timeline-container {
        position: relative;
        padding: 20px 0;
    }
    
    .timeline-container::before {
        content: '';
        position: absolute;
        left: 30px;
        top: 0;
        bottom: 0;
        width: 2px;
        background: #ddd;
    }
    
    .timeline-item {
        position: relative;
        padding: 20px 0 20px 70px;
        margin-bottom: 20px;
    }
    
    .timeline-marker {
        position: absolute;
        left: 22px;
        top: 25px;
        width: 16px;
        height: 16px;
        border-radius: 50%;
        background: #ddd;
        border: 3px solid #fff;
        box-shadow: 0 0 0 2px #ddd;
    }
    
    .timeline-item.active .timeline-marker {
        background: #46b450;
        box-shadow: 0 0 0 2px #46b450;
    }
    
    .timeline-item.period-nomination .timeline-marker {
        background: #0073aa;
        box-shadow: 0 0 0 2px #0073aa;
    }
    
    .timeline-item.period-voting .timeline-marker {
        background: #f56e28;
        box-shadow: 0 0 0 2px #f56e28;
    }
    
    .timeline-content {
        background: #fff;
        border: 1px solid #ddd;
        border-radius: 6px;
        padding: 15px;
    }
    
    .timeline-content h4 {
        margin: 0 0 10px 0;
        color: #23282d;
    }
    
    .timeline-dates {
        margin: 5px 0;
        color: #666;
    }
    
    .timeline-duration {
        margin: 5px 0 0 0;
        font-size: 0.9em;
        color: #888;
    }
    
    .no-periods {
        text-align: center;
        color: #666;
        font-style: italic;
        padding: 40px;
    }
    
    @media (max-width: 768px) {
        .period-config-grid {
            grid-template-columns: 1fr;
        }
        
        .period-status-display {
            padding: 15px;
        }
        
        .timeline-item {
            padding-left: 50px;
        }
        
        .timeline-container::before {
            left: 20px;
        }
        
        .timeline-marker {
            left: 12px;
        }
    }
    </style>
    
    <script>
    jQuery(document).ready(function($) {
        // Initialize countdown if there's an active period
        <?php if ($current_period): ?>
            var countdownTarget = '<?php echo esc_js(BangweuluPeriodManager::getCountdownTarget()); ?>';
            if (countdownTarget) {
                initCountdown(countdownTarget);
            }
        <?php endif; ?>
        
        // Preview periods functionality
        $('#preview-periods').on('click', function() {
            var nominationStart = $('#nomination_start').val();
            var nominationEnd = $('#nomination_end').val();
            var votingStart = $('#voting_start').val();
            var votingEnd = $('#voting_end').val();
            
            if (!nominationStart || !nominationEnd || !votingStart || !votingEnd) {
                alert('Please fill in all period dates to preview the timeline.');
                return;
            }
            
            // Simple validation
            if (new Date(nominationEnd) <= new Date(nominationStart)) {
                alert('Nomination end date must be after start date.');
                return;
            }
            
            if (new Date(votingEnd) <= new Date(votingStart)) {
                alert('Voting end date must be after start date.');
                return;
            }
            
            if (new Date(votingStart) <= new Date(nominationEnd)) {
                if (!confirm('Voting period overlaps with nomination period. Continue anyway?')) {
                    return;
                }
            }
            
            // Show preview (could be enhanced with a modal)
            var preview = 'Timeline Preview:\n\n';
            preview += 'Nomination: ' + formatDate(nominationStart) + ' to ' + formatDate(nominationEnd) + '\n';
            preview += 'Voting: ' + formatDate(votingStart) + ' to ' + formatDate(votingEnd) + '\n\n';
            preview += 'Total Duration: ' + calculateTotalDays(nominationStart, votingEnd) + ' days';
            
            alert(preview);
        });
        
        function formatDate(dateString) {
            return new Date(dateString).toLocaleDateString('en-US', {
                year: 'numeric',
                month: 'short',
                day: 'numeric',
                hour: '2-digit',
                minute: '2-digit'
            });
        }
        
        function calculateTotalDays(start, end) {
            var startDate = new Date(start);
            var endDate = new Date(end);
            var timeDiff = endDate.getTime() - startDate.getTime();
            return Math.ceil(timeDiff / (1000 * 3600 * 24));
        }
        
        function initCountdown(targetDate) {
            function updateCountdown() {
                var now = new Date().getTime();
                var target = new Date(targetDate).getTime();
                var distance = target - now;
                
                if (distance < 0) {
                    $('#period-countdown').html('<strong>Period has ended</strong>');
                    return;
                }
                
                var days = Math.floor(distance / (1000 * 60 * 60 * 24));
                var hours = Math.floor((distance % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
                var minutes = Math.floor((distance % (1000 * 60 * 60)) / (1000 * 60));
                var seconds = Math.floor((distance % (1000 * 60)) / 1000);
                
                $('#period-countdown').html(
                    '<strong>Time Remaining:</strong><br>' +
                    days + 'd ' + hours + 'h ' + minutes + 'm ' + seconds + 's'
                );
            }
            
            updateCountdown();
            setInterval(updateCountdown, 1000);
        }
    });
    </script>
    <?php
}

// Settings page
function bangweulu_settings_page() {
    if (isset($_POST['bangweulu_save_settings'])) {
        check_admin_referer('bangweulu_settings');
        update_option('bangweulu_vote_price', sanitize_text_field($_POST['vote_price']));
        update_option('bangweulu_nomination_deadline', sanitize_text_field($_POST['nomination_deadline']));
        update_option('bangweulu_voting_deadline', sanitize_text_field($_POST['voting_deadline']));
        update_option('bangweulu_event_date', sanitize_text_field($_POST['event_date']));
        echo '<div class="notice notice-success"><p>Settings saved!</p></div>';
    }
    
    $vote_price = get_option('bangweulu_vote_price', '5');
    $nomination_deadline = get_option('bangweulu_nomination_deadline', '2025-11-30');
    $voting_deadline = get_option('bangweulu_voting_deadline', '2025-12-31');
    $event_date = get_option('bangweulu_event_date', '2026-01-03');
    ?>
    <div class="wrap">
        <h1>Bangweulu Awards Settings</h1>
        <form method="post">
            <?php wp_nonce_field('bangweulu_settings'); ?>
            <table class="form-table">
                <tr>
                    <th>Vote Price (K)</th>
                    <td><input type="number" name="vote_price" value="<?php echo esc_attr($vote_price); ?>" /></td>
                </tr>
                <tr>
                    <th>Nomination Deadline</th>
                    <td><input type="date" name="nomination_deadline" value="<?php echo esc_attr($nomination_deadline); ?>" /></td>
                </tr>
                <tr>
                    <th>Voting Deadline</th>
                    <td><input type="date" name="voting_deadline" value="<?php echo esc_attr($voting_deadline); ?>" /></td>
                </tr>
                <tr>
                    <th>Event Date</th>
                    <td><input type="date" name="event_date" value="<?php echo esc_attr($event_date); ?>" /></td>
                </tr>
            </table>
            <p><input type="submit" name="bangweulu_save_settings" class="button button-primary" value="Save Settings" /></p>
        </form>
    </div>
    <?php
}