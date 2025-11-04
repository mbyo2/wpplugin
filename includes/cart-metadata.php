<?php
// Exit if accessed directly
if (!defined('ABSPATH')) exit;

/**
 * Awards Cart Metadata Class
 * Handles cart item metadata for nominations and votes
 */
class AwardsCartMetadata {
    
    public $awards_type;
    public $category;
    public $artist_name;
    public $mobile_number;
    public $vote_count;
    public $payment_method_preference;
    
    public function __construct(
        string $awards_type,
        string $category,
        string $artist_name,
        string $mobile_number,
        ?int $vote_count = null,
        ?string $payment_method_preference = null
    ) {
        $this->awards_type = $awards_type;
        $this->category = $category;
        $this->artist_name = $artist_name;
        $this->mobile_number = $mobile_number;
        $this->vote_count = $vote_count;
        $this->payment_method_preference = $payment_method_preference;
    }
    
    /**
     * Validate the metadata
     */
    public function validate(): bool {
        // Check required fields
        if (empty($this->awards_type) || empty($this->category) || 
            empty($this->artist_name)) {
            return false;
        }
        
        // Validate awards type
        if (!in_array($this->awards_type, ['nomination', 'vote'])) {
            return false;
        }
        
        // For votes, vote_count is required and must be positive
        if ($this->awards_type === 'vote') {
            if (!$this->vote_count || $this->vote_count < 1) {
                return false;
            }
        }
        
        // Validate mobile number format only if provided (basic validation)
        if (!empty($this->mobile_number) && !preg_match('/^\+?[0-9\s\-\(\)]{10,15}$/', $this->mobile_number)) {
            return false;
        }
        
        return true;
    }
    
    /**
     * Convert to array for storage
     */
    public function toArray(): array {
        return [
            'awards_type' => $this->awards_type,
            'category' => $this->category,
            'artist_name' => $this->artist_name,
            'mobile_number' => $this->mobile_number,
            'vote_count' => $this->vote_count,
            'payment_method_preference' => $this->payment_method_preference
        ];
    }
    
    /**
     * Create from array
     */
    public static function fromArray(array $data): self {
        return new self(
            $data['awards_type'] ?? '',
            $data['category'] ?? '',
            $data['artist_name'] ?? '',
            $data['mobile_number'] ?? '',
            $data['vote_count'] ?? null,
            $data['payment_method_preference'] ?? null
        );
    }
    
    /**
     * Get display name for cart/checkout
     */
    public function getDisplayName(): string {
        $type = ucfirst($this->awards_type);
        return "{$type}: {$this->category} - {$this->artist_name}";
    }
    
    /**
     * Get formatted display data for cart
     */
    public function getDisplayData(): array {
        $display = [
            'Type' => ucfirst($this->awards_type),
            'Category' => $this->category,
            'Artist' => $this->artist_name,
            'Mobile' => $this->mobile_number
        ];
        
        if ($this->awards_type === 'vote' && $this->vote_count) {
            $display['Votes'] = $this->vote_count;
        }
        
        if ($this->payment_method_preference) {
            $display['Preferred Payment'] = $this->payment_method_preference;
        }
        
        return $display;
    }
}

/**
 * Cart Metadata Manager Class
 * Manages cart item metadata operations
 */
class BangweuluCartMetadataManager {
    
    /**
     * Add metadata to cart item
     */
    public static function add_cart_item_metadata($cart_item_data, AwardsCartMetadata $metadata) {
        if (!$metadata->validate()) {
            throw new InvalidArgumentException('Invalid awards metadata');
        }
        
        $cart_item_data['bangweulu_awards_data'] = $metadata->toArray();
        return $cart_item_data;
    }
    
    /**
     * Get metadata from cart item
     */
    public static function get_cart_item_metadata($cart_item): ?AwardsCartMetadata {
        if (!isset($cart_item['bangweulu_awards_data'])) {
            return null;
        }
        
        try {
            return AwardsCartMetadata::fromArray($cart_item['bangweulu_awards_data']);
        } catch (Exception $e) {
            return null;
        }
    }
    
    /**
     * Validate cart metadata
     */
    public static function validate_cart_metadata($cart_item): bool {
        $metadata = self::get_cart_item_metadata($cart_item);
        return $metadata && $metadata->validate();
    }
    
    /**
     * Display cart metadata in cart/checkout
     */
    public static function display_cart_metadata($item_data, $cart_item) {
        $metadata = self::get_cart_item_metadata($cart_item);
        
        if (!$metadata) {
            return $item_data;
        }
        
        $display_data = $metadata->getDisplayData();
        
        foreach ($display_data as $key => $value) {
            $item_data[] = [
                'key' => $key,
                'value' => $value,
                'display' => ''
            ];
        }
        
        return $item_data;
    }
    
    /**
     * Check if cart contains awards products
     */
    public static function cart_contains_awards_products(): bool {
        if (!WC()->cart) {
            return false;
        }
        
        foreach (WC()->cart->get_cart() as $cart_item) {
            if (self::get_cart_item_metadata($cart_item)) {
                return true;
            }
        }
        
        return false;
    }
    
    /**
     * Get all awards metadata from cart
     */
    public static function get_all_cart_awards_metadata(): array {
        $awards_data = [];
        
        if (!WC()->cart) {
            return $awards_data;
        }
        
        foreach (WC()->cart->get_cart() as $cart_item_key => $cart_item) {
            $metadata = self::get_cart_item_metadata($cart_item);
            if ($metadata) {
                $awards_data[$cart_item_key] = $metadata;
            }
        }
        
        return $awards_data;
    }
}

// Hook into WooCommerce to display cart metadata
add_filter('woocommerce_get_item_data', [BangweuluCartMetadataManager::class, 'display_cart_metadata'], 10, 2);

/**
 * Checkout Customizer Class
 * Handles checkout modifications for awards products
 */
class BangweuluCheckoutCustomizer {
    
    public function __construct() {
        // Hook into checkout process
        add_action('woocommerce_checkout_process', [$this, 'validate_awards_checkout']);
        add_filter('woocommerce_checkout_fields', [$this, 'customize_checkout_fields']);
        add_filter('woocommerce_cart_needs_shipping', [$this, 'disable_shipping_for_awards']);
        add_action('woocommerce_review_order_before_payment', [$this, 'display_awards_summary']);
        add_filter('woocommerce_product_is_virtual', [$this, 'make_awards_products_virtual'], 10, 2);
    }
    
    /**
     * Customize checkout fields for awards products
     */
    public function customize_checkout_fields($fields) {
        // Check if cart contains only awards products
        if (BangweuluCartMetadataManager::cart_contains_awards_products()) {
            // Remove shipping fields
            unset($fields['shipping']);
            
            // Simplify billing fields - keep only essential ones
            $essential_fields = ['billing_first_name', 'billing_last_name', 'billing_email', 'billing_phone'];
            
            foreach ($fields['billing'] as $key => $field) {
                if (!in_array($key, $essential_fields)) {
                    unset($fields['billing'][$key]);
                }
            }
            
            // Make remaining fields required
            foreach ($essential_fields as $field_key) {
                if (isset($fields['billing'][$field_key])) {
                    $fields['billing'][$field_key]['required'] = true;
                }
            }
        }
        
        return $fields;
    }
    
    /**
     * Disable shipping for awards products
     */
    public function disable_shipping_for_awards($needs_shipping) {
        if (BangweuluCartMetadataManager::cart_contains_awards_products()) {
            return false;
        }
        return $needs_shipping;
    }
    
    /**
     * Make awards products virtual
     */
    public function make_awards_products_virtual($is_virtual, $product) {
        // Check if this is an awards product by SKU
        $sku = $product->get_sku();
        if (strpos($sku, 'NOM-') === 0 || strpos($sku, 'VOTE-') === 0) {
            return true;
        }
        return $is_virtual;
    }
    
    /**
     * Validate awards checkout data
     */
    public function validate_awards_checkout() {
        $awards_metadata = BangweuluCartMetadataManager::get_all_cart_awards_metadata();
        
        foreach ($awards_metadata as $metadata) {
            if (!$metadata->validate()) {
                wc_add_notice('Invalid awards data in cart. Please try again.', 'error');
                return;
            }
        }
    }
    
    /**
     * Display awards summary in checkout
     */
    public function display_awards_summary() {
        $awards_metadata = BangweuluCartMetadataManager::get_all_cart_awards_metadata();
        
        if (empty($awards_metadata)) {
            return;
        }
        
        echo '<div class="bangweulu-awards-summary">';
        echo '<h3>Awards Submission Details</h3>';
        
        foreach ($awards_metadata as $metadata) {
            echo '<div class="awards-item">';
            echo '<h4>' . esc_html($metadata->getDisplayName()) . '</h4>';
            
            $display_data = $metadata->getDisplayData();
            echo '<ul>';
            foreach ($display_data as $key => $value) {
                echo '<li><strong>' . esc_html($key) . ':</strong> ' . esc_html($value) . '</li>';
            }
            echo '</ul>';
            echo '</div>';
        }
        
        echo '</div>';
        
        // Add some basic styling
        echo '<style>
            .bangweulu-awards-summary {
                background: #f8f9fa;
                padding: 15px;
                margin: 15px 0;
                border-radius: 5px;
                border: 1px solid #dee2e6;
            }
            .bangweulu-awards-summary h3 {
                margin-top: 0;
                color: #495057;
            }
            .awards-item {
                margin-bottom: 15px;
            }
            .awards-item h4 {
                margin-bottom: 8px;
                color: #6c757d;
            }
            .awards-item ul {
                margin: 0;
                padding-left: 20px;
            }
            .awards-item li {
                margin-bottom: 5px;
            }
        </style>';
    }
}

// Initialize checkout customizer
new BangweuluCheckoutCustomizer();

/**
 * Order Processing System
 * Handles completed orders and stores awards data
 */
class BangweuluOrderProcessor {
    
    public function __construct() {
        // Hook into order completion
        add_action('woocommerce_order_status_completed', [$this, 'process_awards_order']);
        add_action('woocommerce_payment_complete', [$this, 'process_awards_order']);
        
        // Hook into order status changes
        add_action('woocommerce_order_status_changed', [$this, 'sync_order_status'], 10, 4);
        
        // Hook into order item metadata saving
        add_action('woocommerce_checkout_create_order_line_item', [$this, 'save_awards_metadata_to_order'], 10, 4);
    }
    
    /**
     * Save awards metadata to order line items
     */
    public function save_awards_metadata_to_order($item, $cart_item_key, $values, $order) {
        $metadata = BangweuluCartMetadataManager::get_cart_item_metadata($values);
        
        if ($metadata) {
            // Save metadata to order item
            $item->add_meta_data('_bangweulu_awards_data', $metadata->toArray());
            $item->add_meta_data('_bangweulu_awards_type', $metadata->awards_type);
            $item->add_meta_data('_bangweulu_category', $metadata->category);
            $item->add_meta_data('_bangweulu_artist', $metadata->artist_name);
            $item->add_meta_data('_bangweulu_mobile', $metadata->mobile_number);
            
            if ($metadata->vote_count) {
                $item->add_meta_data('_bangweulu_vote_count', $metadata->vote_count);
            }
            
            if ($metadata->payment_method_preference) {
                $item->add_meta_data('_bangweulu_payment_method', $metadata->payment_method_preference);
            }
        }
    }
    
    /**
     * Process completed awards orders
     */
    public function process_awards_order($order_id) {
        $order = wc_get_order($order_id);
        
        if (!$order) {
            return;
        }
        
        // Check if order contains awards products
        $has_awards = false;
        
        foreach ($order->get_items() as $item_id => $item) {
            $awards_data = $item->get_meta('_bangweulu_awards_data');
            
            if ($awards_data) {
                $has_awards = true;
                $this->process_awards_item($order_id, $item_id, $item, $awards_data);
            }
        }
        
        if ($has_awards) {
            // Add order meta to indicate this is an awards order
            $order->add_meta_data('_bangweulu_awards_order', 'yes');
            $order->save();
        }
    }
    
    /**
     * Process individual awards item
     */
    private function process_awards_item($order_id, $item_id, $item, $awards_data) {
        try {
            $metadata = AwardsCartMetadata::fromArray($awards_data);
            
            if ($metadata->awards_type === 'nomination') {
                $this->store_nomination_data($order_id, $item_id, $metadata);
            } elseif ($metadata->awards_type === 'vote') {
                $this->store_vote_data($order_id, $item_id, $metadata, $item->get_quantity());
            }
            
        } catch (Exception $e) {
            error_log('Bangweulu Awards: Error processing awards item: ' . $e->getMessage());
        }
    }
    
    /**
     * Store nomination data
     */
    private function store_nomination_data($order_id, $item_id, AwardsCartMetadata $metadata) {
        global $wpdb;
        $table = $wpdb->prefix . 'bangweulu_nominations';
        
        // Check if nomination already exists for this order item
        $existing = $wpdb->get_var($wpdb->prepare(
            "SELECT id FROM {$table} WHERE order_id = %d AND category = %s AND artist_name = %s",
            $order_id,
            $metadata->category,
            $metadata->artist_name
        ));
        
        if ($existing) {
            return; // Already processed
        }
        
        $result = $wpdb->insert(
            $table,
            array(
                'category' => $metadata->category,
                'artist_name' => $metadata->artist_name,
                'payment_method' => $metadata->payment_method_preference ?: 'WooCommerce',
                'mobile_number' => $metadata->mobile_number,
                'payment_status' => 'completed',
                'order_id' => $order_id
            ),
            array('%s', '%s', '%s', '%s', '%s', '%d')
        );
        
        if ($result) {
            $nomination_id = $wpdb->insert_id;
            
            // Add order meta with nomination reference
            $order = wc_get_order($order_id);
            $order->add_meta_data('_bangweulu_nomination_' . $item_id, $nomination_id);
            $order->save();
        }
    }
    
    /**
     * Store vote data
     */
    private function store_vote_data($order_id, $item_id, AwardsCartMetadata $metadata, $quantity) {
        global $wpdb;
        $table = $wpdb->prefix . 'bangweulu_votes';
        
        // Check if vote already exists for this order item
        $existing = $wpdb->get_var($wpdb->prepare(
            "SELECT id FROM {$table} WHERE order_id = %d AND category = %s AND artist_name = %s",
            $order_id,
            $metadata->category,
            $metadata->artist_name
        ));
        
        if ($existing) {
            return; // Already processed
        }
        
        $vote_price = floatval(get_option('bangweulu_vote_price', 5));
        $total_amount = $quantity * $vote_price;
        
        $result = $wpdb->insert(
            $table,
            array(
                'category' => $metadata->category,
                'artist_name' => $metadata->artist_name,
                'number_of_votes' => $quantity,
                'payment_method' => $metadata->payment_method_preference ?: 'WooCommerce',
                'mobile_number' => $metadata->mobile_number,
                'payment_status' => 'completed',
                'total_amount' => $total_amount,
                'order_id' => $order_id
            ),
            array('%s', '%s', '%d', '%s', '%s', '%s', '%f', '%d')
        );
        
        if ($result) {
            $vote_id = $wpdb->insert_id;
            
            // Add order meta with vote reference
            $order = wc_get_order($order_id);
            $order->add_meta_data('_bangweulu_vote_' . $item_id, $vote_id);
            $order->save();
        }
    }
    
    /**
     * Sync order status changes with awards data
     */
    public function sync_order_status($order_id, $from_status, $to_status, $order) {
        // Only process awards orders
        if ($order->get_meta('_bangweulu_awards_order') !== 'yes') {
            return;
        }
        
        $payment_status = $this->map_order_status_to_payment_status($to_status);
        
        // Update nominations
        $nominations = bangweulu_get_nominations_by_order($order_id);
        foreach ($nominations as $nomination) {
            $this->update_nomination_status($nomination->id, $payment_status);
        }
        
        // Update votes
        $votes = bangweulu_get_votes_by_order($order_id);
        foreach ($votes as $vote) {
            $this->update_vote_status($vote->id, $payment_status);
        }
    }
    
    /**
     * Map WooCommerce order status to payment status
     */
    private function map_order_status_to_payment_status($order_status) {
        $status_map = [
            'completed' => 'completed',
            'processing' => 'completed',
            'on-hold' => 'pending',
            'pending' => 'pending',
            'cancelled' => 'cancelled',
            'refunded' => 'refunded',
            'failed' => 'failed'
        ];
        
        return $status_map[$order_status] ?? 'pending';
    }
    
    /**
     * Update nomination status
     */
    private function update_nomination_status($nomination_id, $status) {
        global $wpdb;
        $table = $wpdb->prefix . 'bangweulu_nominations';
        
        $wpdb->update(
            $table,
            array('payment_status' => $status),
            array('id' => $nomination_id),
            array('%s'),
            array('%d')
        );
    }
    
    /**
     * Update vote status
     */
    private function update_vote_status($vote_id, $status) {
        global $wpdb;
        $table = $wpdb->prefix . 'bangweulu_votes';
        
        $wpdb->update(
            $table,
            array('payment_status' => $status),
            array('id' => $vote_id),
            array('%s'),
            array('%d')
        );
    }
}

// Initialize order processor
new BangweuluOrderProcessor();