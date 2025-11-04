<?php
// Exit if accessed directly
if (!defined('ABSPATH')) exit;

// Helper function to get nomination product ID by category
function bangweulu_get_nomination_product_id($category) {
    $products = get_posts(array(
        'post_type' => 'product',
        'title' => $category . ' - Nomination',
        'post_status' => 'publish',
        'numberposts' => 1,
        'fields' => 'ids'
    ));
    
    return !empty($products) ? $products[0] : false;
}

// Helper function to get vote product ID by category
function bangweulu_get_vote_product_id($category) {
    $products = get_posts(array(
        'post_type' => 'product',
        'title' => $category . ' - Vote',
        'post_status' => 'publish',
        'numberposts' => 1,
        'fields' => 'ids'
    ));
    
    return !empty($products) ? $products[0] : false;
}

// Helper function to clear awards products from cart
function bangweulu_clear_awards_products_from_cart() {
    if (!WC()->cart) {
        return;
    }
    
    $cart_contents = WC()->cart->get_cart();
    
    foreach ($cart_contents as $cart_item_key => $cart_item) {
        // Check if this cart item has awards metadata
        if (BangweuluCartMetadataManager::get_cart_item_metadata($cart_item)) {
            WC()->cart->remove_cart_item($cart_item_key);
        }
    }
}

// Handle nomination submission - WooCommerce Integration
add_action('wp_ajax_bangweulu_submit_nomination', 'bangweulu_handle_nomination');
add_action('wp_ajax_nopriv_bangweulu_submit_nomination', 'bangweulu_handle_nomination');

function bangweulu_handle_nomination() {
    check_ajax_referer('bangweulu_nonce', 'nonce');
    
    try {
        // Validate form data
        $category = sanitize_text_field($_POST['category']);
        $artist_name = sanitize_text_field($_POST['artist_name']);
        $nominator_email = isset($_POST['nominator_email']) ? sanitize_email($_POST['nominator_email']) : '';
        
        if (empty($category) || empty($artist_name)) {
            wp_send_json_error(array('message' => 'Please fill in all required fields'));
            return;
        }
        
        // Check if nominations are open
        if (!BangweuluPeriodManager::isNominationPeriod()) {
            wp_send_json_error(array('message' => 'Nominations are currently closed'));
            return;
        }
        
        // Create metadata object
        $metadata = new AwardsCartMetadata(
            'nomination',
            $category,
            $artist_name,
            '', // No mobile number required
            null,
            null // No payment method required
        );
        
        if (!$metadata->validate()) {
            wp_send_json_error(array('message' => 'Invalid form data provided'));
            return;
        }
        
        // Find the nomination product for this category
        $product_id = bangweulu_get_nomination_product_id($category);
        
        if (!$product_id) {
            wp_send_json_error(array('message' => 'Nomination product not found for this category'));
            return;
        }
        
        // Clear cart of any existing awards products
        bangweulu_clear_awards_products_from_cart();
        
        // Add product to cart with metadata
        $cart_item_data = BangweuluCartMetadataManager::add_cart_item_metadata(array(), $metadata);
        
        $cart_item_key = WC()->cart->add_to_cart($product_id, 1, 0, array(), $cart_item_data);
        
        if (!$cart_item_key) {
            wp_send_json_error(array('message' => 'Failed to add nomination to cart'));
            return;
        }
        
        // Return success with checkout URL
        wp_send_json_success(array(
            'message' => 'Nomination added to cart. Redirecting to checkout...',
            'redirect_url' => wc_get_checkout_url()
        ));
        
    } catch (Exception $e) {
        wp_send_json_error(array('message' => 'An error occurred: ' . $e->getMessage()));
    }
}

// Handle vote submission - WooCommerce Integration
add_action('wp_ajax_bangweulu_submit_vote', 'bangweulu_handle_vote');
add_action('wp_ajax_nopriv_bangweulu_submit_vote', 'bangweulu_handle_vote');

function bangweulu_handle_vote() {
    check_ajax_referer('bangweulu_nonce', 'nonce');
    
    try {
        // Validate form data
        $category = sanitize_text_field($_POST['category']);
        $artist_name = sanitize_text_field($_POST['artist']);
        $number_of_votes = intval($_POST['number_of_votes']);
        
        if (empty($category) || empty($artist_name) || $number_of_votes < 1) {
            wp_send_json_error(array('message' => 'Please fill in all required fields and select at least 1 vote'));
            return;
        }
        
        // Check if voting is open
        if (!BangweuluPeriodManager::isVotingPeriod()) {
            wp_send_json_error(array('message' => 'Voting is currently closed'));
            return;
        }
        
        // Create metadata object
        $metadata = new AwardsCartMetadata(
            'vote',
            $category,
            $artist_name,
            '', // No mobile number required
            $number_of_votes,
            null // No payment method required
        );
        
        if (!$metadata->validate()) {
            wp_send_json_error(array('message' => 'Invalid form data provided'));
            return;
        }
        
        // Find the vote product for this category
        $product_id = bangweulu_get_vote_product_id($category);
        
        if (!$product_id) {
            wp_send_json_error(array('message' => 'Vote product not found for this category'));
            return;
        }
        
        // Clear cart of any existing awards products
        bangweulu_clear_awards_products_from_cart();
        
        // Add product to cart with metadata (quantity = number of votes)
        $cart_item_data = BangweuluCartMetadataManager::add_cart_item_metadata(array(), $metadata);
        
        $cart_item_key = WC()->cart->add_to_cart($product_id, $number_of_votes, 0, array(), $cart_item_data);
        
        if (!$cart_item_key) {
            wp_send_json_error(array('message' => 'Failed to add votes to cart'));
            return;
        }
        
        // Calculate total for display
        $vote_price = floatval(get_option('bangweulu_vote_price', 5));
        $total_amount = $number_of_votes * $vote_price;
        
        // Return success with checkout URL
        wp_send_json_success(array(
            'message' => 'Votes added to cart. Redirecting to checkout...',
            'redirect_url' => wc_get_checkout_url(),
            'total_amount' => $total_amount
        ));
        
    } catch (Exception $e) {
        wp_send_json_error(array('message' => 'An error occurred: ' . $e->getMessage()));
    }
}

// Handle sponsorship inquiry submission
add_action('wp_ajax_bangweulu_submit_sponsor_inquiry', 'bangweulu_handle_sponsor_inquiry');
add_action('wp_ajax_nopriv_bangweulu_submit_sponsor_inquiry', 'bangweulu_handle_sponsor_inquiry');

function bangweulu_handle_sponsor_inquiry() {
    check_ajax_referer('bangweulu_nonce', 'nonce');
    
    try {
        // Validate form data
        $company_name = sanitize_text_field($_POST['company_name']);
        $contact_person = sanitize_text_field($_POST['contact_person']);
        $email = sanitize_email($_POST['email']);
        $phone = sanitize_text_field($_POST['phone']);
        $sponsorship_level = sanitize_text_field($_POST['sponsorship_level']);
        $message = sanitize_textarea_field($_POST['message']);
        
        if (empty($company_name) || empty($contact_person) || empty($email) || empty($phone)) {
            wp_send_json_error(array('message' => 'Please fill in all required fields'));
            return;
        }
        
        if (!is_email($email)) {
            wp_send_json_error(array('message' => 'Please enter a valid email address'));
            return;
        }
        
        // Store in database
        global $wpdb;
        $table = $wpdb->prefix . 'bangweulu_sponsor_inquiries';
        
        $result = $wpdb->insert(
            $table,
            array(
                'company_name' => $company_name,
                'contact_person' => $contact_person,
                'email' => $email,
                'phone' => $phone,
                'sponsorship_level' => $sponsorship_level,
                'message' => $message,
                'status' => 'pending'
            ),
            array('%s', '%s', '%s', '%s', '%s', '%s', '%s')
        );
        
        if ($result === false) {
            wp_send_json_error(array('message' => 'Failed to save inquiry. Please try again.'));
            return;
        }
        
        // Send notification email to admin
        $admin_email = get_option('admin_email');
        $subject = 'New Sponsorship Inquiry - ' . $company_name;
        $body = "New sponsorship inquiry received:\n\n";
        $body .= "Company: " . $company_name . "\n";
        $body .= "Contact Person: " . $contact_person . "\n";
        $body .= "Email: " . $email . "\n";
        $body .= "Phone: " . $phone . "\n";
        $body .= "Sponsorship Level: " . $sponsorship_level . "\n";
        $body .= "Message: " . $message . "\n\n";
        $body .= "View all inquiries: " . admin_url('admin.php?page=bangweulu-sponsors');
        
        wp_mail($admin_email, $subject, $body);
        
        wp_send_json_success(array(
            'message' => 'Sponsorship inquiry submitted successfully!'
        ));
        
    } catch (Exception $e) {
        wp_send_json_error(array('message' => 'An error occurred: ' . $e->getMessage()));
    }
}

// Handle getting approved nominees for voting
add_action('wp_ajax_bangweulu_get_approved_nominees', 'bangweulu_get_approved_nominees');
add_action('wp_ajax_nopriv_bangweulu_get_approved_nominees', 'bangweulu_get_approved_nominees');

function bangweulu_get_approved_nominees() {
    check_ajax_referer('bangweulu_nonce', 'nonce');
    
    $category = sanitize_text_field($_POST['category']);
    
    if (empty($category)) {
        wp_send_json_error(array('message' => 'Category is required'));
        return;
    }
    
    // Get approved nominees for this category
    $nominees = BangweuluNomineeApprovalSystem::getApprovedNominees($category);
    
    $options = array();
    foreach ($nominees as $nominee) {
        $options[] = array(
            'value' => $nominee->artist_name,
            'label' => $nominee->artist_name
        );
    }
    
    wp_send_json_success(array(
        'nominees' => $options
    ));
}

// Handle sponsor display order updates
add_action('wp_ajax_bangweulu_update_sponsor_order', 'bangweulu_handle_sponsor_order_update');

function bangweulu_handle_sponsor_order_update() {
    check_ajax_referer('bangweulu_update_sponsor_order', 'nonce');
    
    if (!current_user_can('manage_options')) {
        wp_send_json_error(array('message' => 'Insufficient permissions'));
        return;
    }
    
    if (!isset($_POST['sponsor_order']) || !is_array($_POST['sponsor_order'])) {
        wp_send_json_error(array('message' => 'Invalid order data'));
        return;
    }
    
    $order_data = array();
    foreach ($_POST['sponsor_order'] as $index => $sponsor_id) {
        $order_data[intval($sponsor_id)] = $index + 1;
    }
    
    if (BangweuluSponsorManager::updateDisplayOrder($order_data)) {
        wp_send_json_success(array('message' => 'Display order updated successfully!'));
    } else {
        wp_send_json_error(array('message' => 'Failed to update display order'));
    }
}

// Handle sponsor status toggle
add_action('wp_ajax_bangweulu_toggle_sponsor', 'bangweulu_handle_sponsor_toggle');

function bangweulu_handle_sponsor_toggle() {
    check_ajax_referer('bangweulu_toggle_sponsor', 'nonce');
    
    if (!current_user_can('manage_options')) {
        wp_send_json_error(array('message' => 'Insufficient permissions'));
        return;
    }
    
    $sponsor_id = intval($_POST['sponsor_id']);
    
    if (!$sponsor_id) {
        wp_send_json_error(array('message' => 'Invalid sponsor ID'));
        return;
    }
    
    if (BangweuluSponsorManager::toggleSponsorStatus($sponsor_id)) {
        wp_send_json_success(array('message' => 'Sponsor status updated successfully!'));
    } else {
        wp_send_json_error(array('message' => 'Failed to update sponsor status'));
    }
}

// Handle quick approve sponsor inquiry
add_action('wp_ajax_bangweulu_quick_approve_inquiry', 'bangweulu_handle_quick_approve_inquiry');

function bangweulu_handle_quick_approve_inquiry() {
    check_ajax_referer('bangweulu_admin_nonce', 'nonce');
    
    if (!current_user_can('manage_options')) {
        wp_send_json_error(array('message' => 'Insufficient permissions'));
        return;
    }
    
    $inquiry_id = intval($_POST['inquiry_id']);
    
    if (!$inquiry_id) {
        wp_send_json_error(array('message' => 'Invalid inquiry ID'));
        return;
    }
    
    $admin_id = get_current_user_id();
    $notes = 'Quick approved via admin interface';
    
    if (BangweuluSponsorManager::updateInquiryStatus($inquiry_id, 'approved', $admin_id, $notes)) {
        wp_send_json_success(array('message' => 'Sponsor inquiry approved successfully!'));
    } else {
        wp_send_json_error(array('message' => 'Failed to approve sponsor inquiry'));
    }
}