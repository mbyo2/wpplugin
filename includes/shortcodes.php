<?php
// Exit if accessed directly
if (!defined('ABSPATH')) exit;

// Categories shortcode
add_shortcode('bangweulu_categories', 'bangweulu_categories_shortcode');
function bangweulu_categories_shortcode() {
    // Get categories grouped by domain from database
    $categories_by_domain = BangweuluCategoryManager::get_categories_by_domain();
    $period_status = BangweuluPeriodManager::getPeriodStatusMessage();
    
    ob_start();
    ?>
    <div class="bangweulu-categories-page">
        <div class="categories-header">
            <h1><span class="text-gold">Award</span> Categories</h1>
            <p><?php echo esc_html($period_status['message']); ?></p>
            <?php if ($period_status['action']): ?>
                <div class="period-status-cta">
                    <a href="<?php echo esc_url(BangweuluPeriodManager::getRedirectUrl()); ?>" class="btn btn-primary">
                        <?php echo esc_html($period_status['action_text']); ?>
                    </a>
                </div>
            <?php endif; ?>
        </div>
        
        <?php foreach ($categories_by_domain as $domain => $categories): ?>
            <div class="domain-section">
                <div class="domain-header">
                    <div class="domain-icon"><?php echo BangweuluCategoryManager::get_category_icon($domain); ?></div>
                    <h2><?php echo esc_html($domain); ?></h2>
                </div>
                
                <div class="categories-grid">
                    <?php foreach ($categories as $category): ?>
                        <div class="category-card" data-category="<?php echo esc_attr($category->name); ?>">
                            <div class="category-icon"><?php echo BangweuluCategoryManager::get_category_icon($domain); ?></div>
                            <h3><?php echo esc_html($category->name); ?></h3>
                            <?php if ($category->description): ?>
                                <p class="category-description"><?php echo esc_html($category->description); ?></p>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endforeach; ?>
        
        <?php if ($period_status['action']): ?>
            <div class="categories-cta">
                <h3>Ready to Participate?</h3>
                <p><?php echo esc_html($period_status['message']); ?></p>
                <a href="<?php echo esc_url(BangweuluPeriodManager::getRedirectUrl()); ?>" class="btn btn-primary">
                    <?php echo esc_html($period_status['action_text']); ?>
                </a>
            </div>
        <?php endif; ?>
    </div>
    
    <script>
    jQuery(document).ready(function($) {
        $('.category-card').on('click', function() {
            var category = $(this).data('category');
            var redirectUrl = '<?php echo esc_js(BangweuluPeriodManager::getRedirectUrl()); ?>';
            
            // Add category parameter to URL
            if (redirectUrl.indexOf('?') > -1) {
                redirectUrl += '&category=' + encodeURIComponent(category);
            } else {
                redirectUrl += '?category=' + encodeURIComponent(category);
            }
            
            window.location.href = redirectUrl;
        });
    });
    </script>
    
    <style>
    .domain-section {
        margin-bottom: 4rem;
    }
    
    .domain-header {
        display: flex;
        align-items: center;
        justify-content: center;
        margin-bottom: 2rem;
        gap: 1rem;
    }
    
    .domain-icon {
        font-size: 2.5rem;
    }
    
    .domain-header h2 {
        font-size: 2rem;
        color: var(--color-primary);
        margin: 0;
    }
    
    .category-description {
        font-size: 0.875rem;
        color: var(--color-muted);
        margin-top: 0.5rem;
        line-height: 1.4;
    }
    
    .period-status-cta {
        margin-top: 1rem;
    }
    
    .category-card {
        cursor: pointer;
        transition: all 0.3s ease;
    }
    
    .category-card:hover {
        transform: scale(1.05);
        box-shadow: 0 10px 30px rgba(251, 191, 36, 0.2);
    }
    </style>
    <?php
    return ob_get_clean();
}

// Nominate form shortcode
add_shortcode('bangweulu_nominate_form', 'bangweulu_nominate_form_shortcode');
function bangweulu_nominate_form_shortcode() {
    // Get categories from database
    $categories = BangweuluCategoryManager::get_categories_for_dropdown();
    $period_status = BangweuluPeriodManager::getPeriodStatusMessage();
    
    // Check if nominations are open
    if (!BangweuluPeriodManager::isNominationPeriod()) {
        ob_start();
        ?>
        <div class="bangweulu-nominate-page">
            <div class="nominate-header">
                <div class="header-icon">🏆</div>
                <h1><span class="text-gold">Nominations</span></h1>
                <p><?php echo esc_html($period_status['message']); ?></p>
            </div>
            <div class="period-closed-message">
                <h3>Nominations are currently closed</h3>
                <p>Please check back during the nomination period to submit your nominations.</p>
                <?php if ($period_status['action']): ?>
                    <a href="<?php echo esc_url(BangweuluPeriodManager::getRedirectUrl()); ?>" class="btn btn-primary">
                        <?php echo esc_html($period_status['action_text']); ?>
                    </a>
                <?php endif; ?>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }
    
    // Get pre-selected category from URL
    $selected_category = isset($_GET['category']) ? sanitize_text_field($_GET['category']) : '';
    
    ob_start();
    ?>
    <div class="bangweulu-nominate-page">
        <div class="nominate-header">
            <div class="header-icon">🏆</div>
            <h1><span class="text-gold">Nominate</span></h1>
            <p>Support your favorite artists by nominating them for the BTCA Awards 2025</p>
            <div class="countdown-timer" id="countdown-timer-nominate"></div>
        </div>
        
        <div class="nominate-form-card">
            <form id="bangweulu-nominate-form">
                <div class="form-group">
                    <label for="category">Award Category *</label>
                    <select name="category" id="category" required>
                        <option value="">Select a category</option>
                        <?php foreach ($categories as $cat): ?>
                        <option value="<?php echo esc_attr($cat['value']); ?>" 
                                <?php selected($selected_category, $cat['value']); ?>>
                            <?php echo esc_html($cat['label']); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="artist_name">Artist Name *</label>
                    <input type="text" name="artist_name" id="artist_name" placeholder="Enter artist name" required>
                </div>
                
                <div class="form-group">
                    <label for="nominator_email">Your Email (optional)</label>
                    <input type="email" name="nominator_email" id="nominator_email" placeholder="your@email.com">
                    <small class="form-help">We'll notify you about the status of your nomination</small>
                </div>
                
                <button type="submit" class="btn btn-primary btn-full">Submit Nomination</button>
            </form>
            
            <p class="form-note">Your nomination will be reviewed by our team. Payment will be processed through our secure checkout.</p>
        </div>
    </div>
    
    <style>
    .period-closed-message {
        text-align: center;
        background: var(--color-card);
        border: 1px solid var(--color-border);
        border-radius: 16px;
        padding: 3rem;
        margin-top: 2rem;
    }
    
    .period-closed-message h3 {
        color: var(--color-primary);
        margin-bottom: 1rem;
    }
    
    .form-help {
        display: block;
        margin-top: 0.5rem;
        color: var(--color-muted);
        font-size: 0.875rem;
    }
    </style>
    <?php
    return ob_get_clean();
}

// Vote form shortcode
add_shortcode('bangweulu_vote_form', 'bangweulu_vote_form_shortcode');
function bangweulu_vote_form_shortcode() {
    // Get categories from database
    $categories = BangweuluCategoryManager::get_categories_for_dropdown();
    $period_status = BangweuluPeriodManager::getPeriodStatusMessage();
    
    // Check if voting is open
    if (!BangweuluPeriodManager::isVotingPeriod()) {
        ob_start();
        ?>
        <div class="bangweulu-vote-page">
            <div class="vote-header">
                <div class="header-icon">🗳️</div>
                <h1><span class="text-gold">Voting</span></h1>
                <p><?php echo esc_html($period_status['message']); ?></p>
            </div>
            <div class="period-closed-message">
                <h3>Voting is currently closed</h3>
                <p>Please check back during the voting period to cast your votes.</p>
                <?php if ($period_status['action']): ?>
                    <a href="<?php echo esc_url(BangweuluPeriodManager::getRedirectUrl()); ?>" class="btn btn-primary">
                        <?php echo esc_html($period_status['action_text']); ?>
                    </a>
                <?php endif; ?>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }
    
    // Get pre-selected category from URL
    $selected_category = isset($_GET['category']) ? sanitize_text_field($_GET['category']) : '';
    
    ob_start();
    ?>
    <div class="bangweulu-vote-page">
        <div class="vote-header">
            <div class="header-icon">🗳️</div>
            <h1><span class="text-gold">Vote</span></h1>
            <p>Cast your vote and support your favorite artists</p>
            <div class="countdown-timer" id="countdown-timer-vote"></div>
        </div>
        
        <div class="vote-form-card">
            <form id="bangweulu-vote-form">
                <div class="form-group">
                    <label for="vote_category">Award Category *</label>
                    <select name="category" id="vote_category" required>
                        <option value="">Select a category</option>
                        <?php foreach ($categories as $cat): ?>
                        <option value="<?php echo esc_attr($cat['value']); ?>" 
                                <?php selected($selected_category, $cat['value']); ?>>
                            <?php echo esc_html($cat['label']); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="artist">Select Artist *</label>
                    <select name="artist" id="artist" required disabled>
                        <option value="">Select an artist</option>
                    </select>
                    <small class="form-help">Only approved nominees are available for voting</small>
                </div>
                
                <div class="form-group">
                    <label for="number_of_votes">Number of Votes (K5 per vote) *</label>
                    <input type="number" name="number_of_votes" id="number_of_votes" min="1" value="1" required>
                    <p class="vote-total">Total: K<span id="vote-total-amount">5</span></p>
                </div>
                
                <button type="submit" class="btn btn-primary btn-full">Vote Now</button>
            </form>
            
            <p class="form-note">Your votes will be processed through our secure checkout system.</p>
        </div>
    </div>
    
    <style>
    .period-closed-message {
        text-align: center;
        background: var(--color-card);
        border: 1px solid var(--color-border);
        border-radius: 16px;
        padding: 3rem;
        margin-top: 2rem;
    }
    
    .period-closed-message h3 {
        color: var(--color-primary);
        margin-bottom: 1rem;
    }
    
    .form-help {
        display: block;
        margin-top: 0.5rem;
        color: var(--color-muted);
        font-size: 0.875rem;
    }
    </style>
    <?php
    return ob_get_clean();
}

// Sponsorship inquiry form shortcode
add_shortcode('bangweulu_sponsor_form', 'bangweulu_sponsor_form_shortcode');
function bangweulu_sponsor_form_shortcode() {
    ob_start();
    ?>
    <div class="bangweulu-sponsor-page">
        <div class="sponsor-header">
            <div class="header-icon">🤝</div>
            <h1><span class="text-gold">Become a Sponsor</span></h1>
            <p>Partner with us to support the creative arts community and showcase your brand</p>
        </div>
        
        <div class="sponsor-form-card">
            <form id="bangweulu-sponsor-form">
                <div class="form-row">
                    <div class="form-group">
                        <label for="company_name">Company Name *</label>
                        <input type="text" name="company_name" id="company_name" placeholder="Your company name" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="contact_person">Contact Person *</label>
                        <input type="text" name="contact_person" id="contact_person" placeholder="Your full name" required>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="email">Email Address *</label>
                        <input type="email" name="email" id="email" placeholder="your@email.com" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="phone">Phone Number *</label>
                        <input type="tel" name="phone" id="phone" placeholder="+260 XXX XXX XXX" required>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="sponsorship_level">Sponsorship Level Interest</label>
                    <select name="sponsorship_level" id="sponsorship_level">
                        <option value="">Select sponsorship level (optional)</option>
                        <option value="Title Sponsor">Title Sponsor</option>
                        <option value="Platinum Sponsor">Platinum Sponsor</option>
                        <option value="Gold Sponsor">Gold Sponsor</option>
                        <option value="Silver Sponsor">Silver Sponsor</option>
                        <option value="Bronze Sponsor">Bronze Sponsor</option>
                        <option value="Category Sponsor">Category Sponsor</option>
                        <option value="Media Partner">Media Partner</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="message">Message</label>
                    <textarea name="message" id="message" rows="5" placeholder="Tell us about your sponsorship interests and goals..."></textarea>
                </div>
                
                <button type="submit" class="btn btn-primary btn-full">Submit Sponsorship Inquiry</button>
            </form>
            
            <p class="form-note">We'll get back to you within 24 hours to discuss sponsorship opportunities</p>
        </div>
        
        <div class="sponsorship-benefits">
            <h2>Sponsorship Benefits</h2>
            <div class="benefits-grid">
                <div class="benefit-item">
                    <div class="benefit-icon">📈</div>
                    <h3>Brand Visibility</h3>
                    <p>Showcase your brand to thousands of creative arts enthusiasts</p>
                </div>
                <div class="benefit-item">
                    <div class="benefit-icon">🎯</div>
                    <h3>Targeted Audience</h3>
                    <p>Connect with artists, creatives, and cultural influencers</p>
                </div>
                <div class="benefit-item">
                    <div class="benefit-icon">🤝</div>
                    <h3>Community Impact</h3>
                    <p>Support and invest in the local creative arts community</p>
                </div>
                <div class="benefit-item">
                    <div class="benefit-icon">📱</div>
                    <h3>Digital Presence</h3>
                    <p>Logo placement on website, social media, and promotional materials</p>
                </div>
            </div>
        </div>
    </div>
    
    <style>
    .bangweulu-sponsor-page {
        max-width: 800px;
        margin: 0 auto;
        padding: 20px;
    }
    
    .sponsor-header {
        text-align: center;
        margin-bottom: 40px;
    }
    
    .header-icon {
        font-size: 4em;
        margin-bottom: 20px;
    }
    
    .sponsor-form-card {
        background: white;
        padding: 40px;
        border-radius: 10px;
        box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        margin-bottom: 50px;
    }
    
    .form-row {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 20px;
        margin-bottom: 20px;
    }
    
    .form-group {
        margin-bottom: 25px;
    }
    
    .form-group label {
        display: block;
        margin-bottom: 8px;
        font-weight: bold;
        color: #333;
    }
    
    .form-group input,
    .form-group select,
    .form-group textarea {
        width: 100%;
        padding: 12px;
        border: 1px solid #ddd;
        border-radius: 5px;
        font-size: 16px;
        font-family: inherit;
    }
    
    .form-group textarea {
        resize: vertical;
        min-height: 120px;
    }
    
    .btn {
        display: inline-block;
        padding: 12px 30px;
        background: #d4af37;
        color: white;
        text-decoration: none;
        border-radius: 5px;
        border: none;
        cursor: pointer;
        font-size: 16px;
        font-weight: bold;
        transition: background 0.3s ease;
    }
    
    .btn:hover {
        background: #b8941f;
    }
    
    .btn-full {
        width: 100%;
    }
    
    .form-note {
        text-align: center;
        margin-top: 20px;
        color: #666;
        font-style: italic;
    }
    
    .sponsorship-benefits {
        background: #f8f9fa;
        padding: 40px;
        border-radius: 10px;
    }
    
    .sponsorship-benefits h2 {
        text-align: center;
        margin-bottom: 30px;
        color: #333;
    }
    
    .benefits-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
        gap: 30px;
    }
    
    .benefit-item {
        text-align: center;
        padding: 20px;
        background: white;
        border-radius: 8px;
        box-shadow: 0 2px 5px rgba(0,0,0,0.1);
    }
    
    .benefit-icon {
        font-size: 2.5em;
        margin-bottom: 15px;
    }
    
    .benefit-item h3 {
        margin-bottom: 10px;
        color: #333;
    }
    
    .benefit-item p {
        color: #666;
        line-height: 1.5;
    }
    
    @media (max-width: 768px) {
        .form-row {
            grid-template-columns: 1fr;
        }
        
        .benefits-grid {
            grid-template-columns: 1fr;
        }
    }
    </style>
    
    <script>
    jQuery(document).ready(function($) {
        $('#bangweulu-sponsor-form').on('submit', function(e) {
            e.preventDefault();
            
            var formData = {
                action: 'bangweulu_submit_sponsor_inquiry',
                company_name: $('#company_name').val(),
                contact_person: $('#contact_person').val(),
                email: $('#email').val(),
                phone: $('#phone').val(),
                sponsorship_level: $('#sponsorship_level').val(),
                message: $('#message').val(),
                nonce: bangweuluAjax.nonce
            };
            
            // Show loading state
            var $submitBtn = $(this).find('button[type="submit"]');
            var originalText = $submitBtn.text();
            $submitBtn.text('Submitting...').prop('disabled', true);
            
            $.ajax({
                url: bangweuluAjax.ajaxurl,
                type: 'POST',
                data: formData,
                success: function(response) {
                    if (response.success) {
                        alert('Thank you! Your sponsorship inquiry has been submitted successfully. We will contact you within 24 hours.');
                        $('#bangweulu-sponsor-form')[0].reset();
                    } else {
                        alert('Error: ' + response.data.message);
                    }
                    $submitBtn.text(originalText).prop('disabled', false);
                },
                error: function() {
                    alert('An error occurred. Please try again.');
                    $submitBtn.text(originalText).prop('disabled', false);
                }
            });
        });
    });
    </script>
    <?php
    return ob_get_clean();
}

// Sponsor logos display shortcode
add_shortcode('bangweulu_sponsors', 'bangweulu_sponsors_shortcode');
function bangweulu_sponsors_shortcode() {
    global $wpdb;
    $table = $wpdb->prefix . 'bangweulu_sponsors';
    
    $sponsors = $wpdb->get_results(
        "SELECT * FROM {$table} WHERE is_active = 1 ORDER BY display_order ASC, name ASC"
    );
    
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