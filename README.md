# Bangweulu Creative Arts Awards Plugin

A comprehensive WordPress plugin for managing awards nominations, voting, and sponsor management with WooCommerce integration.

## Features

### 🏆 Award Categories Management
- **30+ Award Categories** across 6 domains:
  - Music (9 categories)
  - Provincial Awards (6 categories) 
  - Film & Television (6 categories)
  - Visual Arts & Events (4 categories)
  - Literature & Media (4 categories)
  - Honorary Awards (3 categories)
- Database-driven category system with domain grouping
- Easy category management through admin interface

### 📅 Period Management System
- **Nomination Period**: November 8-25, 2025
- **Voting Period**: November 27, 2025 - January 3, 2026
- **Event Date**: January 15, 2026
- Automatic period detection and form routing
- Real-time countdown timers
- Period status messaging

### ✅ Nominee Approval System
- All nominations require admin approval before appearing in voting
- Bulk approval/rejection capabilities
- Email notifications for approval status changes
- Comprehensive admin interface with filtering and search
- Audit trail with admin user tracking

### 🛒 WooCommerce Integration
- Seamless checkout process for nominations and votes
- Simplified forms (payment details handled at checkout)
- Virtual products for awards categories
- Order tracking and status synchronization
- Custom cart metadata for awards data

### 🤝 Sponsor Management
- Sponsor inquiry form with comprehensive fields
- Admin interface for managing sponsor inquiries
- Logo upload and display management
- Drag-and-drop display order functionality
- Responsive sponsor logo grid display

### 📊 Admin Dashboard
- Comprehensive statistics and reporting
- Real-time period status display
- Category performance metrics
- Nomination and voting analytics
- Sponsor inquiry management

## Installation

### Requirements
- WordPress 6.0+
- PHP 8.1+
- WooCommerce 7.0+
- Astra Theme (recommended)

### Installation Steps

1. **Upload Plugin**
   ```bash
   # Upload the plugin folder to /wp-content/plugins/
   # Or install via WordPress admin dashboard
   ```

2. **Activate Plugin**
   - Go to WordPress Admin → Plugins
   - Find "Bangweulu Creative Arts Awards"
   - Click "Activate"

3. **Import Full Site**
   - Go to Bangweulu Awards → Import Full Site
   - Click "Import Full Site Now"
   - Wait for completion message

4. **Configure WooCommerce**
   - Ensure WooCommerce is installed and activated
   - Configure payment methods (recommended: PayPal, Stripe)
   - Set up tax settings if required

## Usage Guide

### For Administrators

#### Managing Nominations
1. Go to **Bangweulu Awards → Nominations**
2. Review pending nominations
3. Use bulk actions or individual approve/reject buttons
4. Add rejection reasons when necessary
5. Email notifications are sent automatically

#### Managing Sponsors
1. Go to **Bangweulu Awards → Sponsors**
2. Add new sponsors with logo URLs
3. Manage sponsor inquiries
4. Update display order for logo positioning
5. Toggle sponsor active/inactive status

#### Configuring Periods
1. Go to **Bangweulu Awards → Settings**
2. Update nomination and voting dates
3. Set event date
4. Configure vote pricing

### For Users

#### Submitting Nominations
1. Visit `/nominate` page during nomination period
2. Select award category
3. Enter artist name
4. Optionally provide email for notifications
5. Complete payment through WooCommerce checkout

#### Voting for Artists
1. Visit `/vote` page during voting period
2. Select award category
3. Choose from approved nominees
4. Select number of votes (K5 per vote)
5. Complete payment through WooCommerce checkout

#### Becoming a Sponsor
1. Visit `/sponsor` page
2. Fill out comprehensive inquiry form
3. Submit for admin review
4. Receive response within 24 hours

## Database Schema

### Core Tables
- `wp_bangweulu_categories` - Award categories with domain grouping
- `wp_bangweulu_nominations` - Nomination submissions with approval status
- `wp_bangweulu_votes` - Vote submissions and tracking
- `wp_bangweulu_periods` - Period management (nomination/voting dates)
- `wp_bangweulu_sponsors` - Sponsor logo management
- `wp_bangweulu_sponsor_inquiries` - Sponsor inquiry submissions

### Key Fields
- **Nominations**: approval_status, approved_by, approved_at, rejection_reason
- **Categories**: domain, display_order, is_active
- **Sponsors**: display_order, sponsorship_level, is_active
- **Periods**: period_type, start_date, end_date

## API Endpoints

### AJAX Handlers
- `bangweulu_submit_nomination` - Process nomination submissions
- `bangweulu_submit_vote` - Process vote submissions
- `bangweulu_submit_sponsor_inquiry` - Process sponsor inquiries
- `bangweulu_get_approved_nominees` - Get approved nominees for voting
- `bangweulu_run_import` - Execute full site import

## Shortcodes

### Public Shortcodes
- `[bangweulu_categories]` - Display award categories with domain grouping
- `[bangweulu_nominate_form]` - Nomination form (period-aware)
- `[bangweulu_vote_form]` - Voting form (period-aware)
- `[bangweulu_sponsor_form]` - Sponsor inquiry form
- `[bangweulu_sponsors]` - Display sponsor logos

## Customization

### Styling
- Main styles: `/assets/css/styles.css`
- Admin styles: `/assets/css/admin.css`
- CSS variables for easy color customization
- Responsive design with mobile-first approach

### JavaScript
- Frontend scripts: `/assets/js/scripts.js`
- Admin scripts: `/assets/js/admin.js`
- jQuery-based with AJAX form handling
- Real-time countdown timers

### Hooks and Filters
```php
// Custom hooks available for developers
do_action('bangweulu_nomination_approved', $nomination_id);
do_action('bangweulu_vote_submitted', $vote_id);
apply_filters('bangweulu_category_icon', $icon, $domain);
```

## Migration Guide

### From Previous Versions
The plugin includes automatic database migrations:

1. **Version 1.1.0**: Added order_id columns
2. **Version 1.2.0**: Added approval status system
3. **Version 1.3.0**: Enhanced approval and sponsor management
4. **Version 1.4.0**: Fixed voting period dates

### Manual Migration Steps
If upgrading from a heavily customized version:

1. **Backup Database**
   ```sql
   -- Backup existing tables
   CREATE TABLE wp_bangweulu_nominations_backup AS SELECT * FROM wp_bangweulu_nominations;
   ```

2. **Update Categories**
   - Export existing categories
   - Import new category structure
   - Map old categories to new domains

3. **Update Templates**
   - Review custom templates
   - Update shortcode usage
   - Test form functionality

## Troubleshooting

### Common Issues

#### Plugin Activation Errors
- **Issue**: "WooCommerce not found"
- **Solution**: Install and activate WooCommerce first

#### Import Failures
- **Issue**: Import process fails
- **Solution**: Check file permissions, increase PHP memory limit

#### Form Submission Errors
- **Issue**: AJAX errors on form submission
- **Solution**: Check nonce verification, ensure jQuery is loaded

#### Period Detection Issues
- **Issue**: Wrong forms showing
- **Solution**: Verify period dates in settings, check server timezone

### Debug Mode
Enable WordPress debug mode for detailed error logging:
```php
define('WP_DEBUG', true);
define('WP_DEBUG_LOG', true);
```

## Support

### Documentation
- Plugin documentation: `/docs/`
- API reference: `/docs/api.md`
- Customization guide: `/docs/customization.md`

### Community
- GitHub Issues: Report bugs and feature requests
- WordPress.org Support: Community support forum

## Changelog

### Version 1.4.0 (Current)
- ✅ Enhanced category system with domain grouping
- ✅ Nominee approval workflow
- ✅ Simplified forms with WooCommerce integration
- ✅ Comprehensive sponsor management
- ✅ Enhanced admin interfaces
- ✅ Period management system
- ✅ Improved user experience and responsive design

### Version 1.3.0
- Added sponsor management system
- Enhanced approval workflow
- Improved admin interfaces

### Version 1.2.0
- Added nominee approval system
- Enhanced database schema

### Version 1.1.0
- Added WooCommerce integration
- Order tracking system

### Version 1.0.0
- Initial release
- Basic nomination and voting system

## License

GPL v2 or later - see LICENSE file for details.

## Credits

Developed by the Bangweulu Awards Team for the Bangweulu Creative Arts Awards 2025.