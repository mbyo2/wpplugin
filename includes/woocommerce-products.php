<?php
// Exit if accessed directly
if (!defined('ABSPATH')) exit;

// Create WooCommerce products for categories
function bangweulu_create_woocommerce_products() {
    // Get categories from database
    $categories_from_db = BangweuluCategoryManager::get_all_categories();
    $categories = array();
    
    foreach ($categories_from_db as $category) {
        $categories[] = $category->name;
    }
    
    // Create nomination category
    $nomination_cat_id = wp_create_category('Award Nominations');
    
    foreach ($categories as $category) {
        // Check if product already exists
        $existing = get_posts(array(
            'post_type' => 'product',
            'title' => $category . ' - Nomination',
            'post_status' => 'publish',
            'numberposts' => 1
        ));
        
        if (empty($existing)) {
            // Create nomination product
            $product = new WC_Product_Simple();
            $product->set_name($category . ' - Nomination');
            $product->set_status('publish');
            $product->set_catalog_visibility('visible');
            $product->set_description('Nominate an artist for ' . $category);
            $product->set_sku('NOM-' . sanitize_title($category));
            $product->set_price('0');
            $product->set_regular_price('0');
            $product->set_manage_stock(false);
            $product->set_category_ids(array($nomination_cat_id));
            $product->save();
        }
        
        // Create voting product
        $existing_vote = get_posts(array(
            'post_type' => 'product',
            'title' => $category . ' - Vote',
            'post_status' => 'publish',
            'numberposts' => 1
        ));
        
        if (empty($existing_vote)) {
            $vote_product = new WC_Product_Simple();
            $vote_product->set_name($category . ' - Vote');
            $vote_product->set_status('publish');
            $vote_product->set_catalog_visibility('visible');
            $vote_product->set_description('Vote for your favorite artist in ' . $category);
            $vote_product->set_sku('VOTE-' . sanitize_title($category));
            $vote_product->set_price('5');
            $vote_product->set_regular_price('5');
            $vote_product->set_manage_stock(false);
            $vote_product->set_category_ids(array($nomination_cat_id));
            $vote_product->save();
        }
    }
}