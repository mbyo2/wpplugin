# Bangweulu Creative Arts Awards - Installation Guide

## 🚀 Quick Start

This WordPress plugin will create a complete awards website with one click!

## Requirements

Before installing, make sure you have:
- ✅ WordPress 6.0 or higher
- ✅ WooCommerce plugin installed and activated
- ✅ Astra theme (free version) installed and activated
- ✅ PHP 7.4 or higher

## Installation Steps

### 1. Install Required Plugins & Theme

First, install these from your WordPress admin:
- **WooCommerce** - Go to Plugins > Add New > Search "WooCommerce" > Install & Activate
- **Astra Theme** - Go to Appearance > Themes > Add New > Search "Astra" > Install & Activate

### 2. Upload the Plugin

**Option A - Via WordPress Admin:**
1. Go to `Plugins > Add New > Upload Plugin`
2. Click "Choose File" and select the `bangweulu-awards` folder (zipped)
3. Click "Install Now"
4. Click "Activate Plugin"

**Option B - Via FTP:**
1. Upload the entire `bangweulu-awards` folder to `/wp-content/plugins/`
2. Go to `Plugins` in WordPress admin
3. Find "Bangweulu Creative Arts Awards" and click "Activate"

### 3. Import Full Site

After activation, you'll see a notice at the top:
1. Click the "Click here to import the full site template" button
   - OR go to `Bangweulu Awards > Import Full Site` in the admin menu
2. Click the big "🚀 Import Full Site Now" button
3. Wait for the import to complete (takes 10-30 seconds)
4. Done! Your website is ready!

## What Gets Imported

The one-click import creates:

### Pages Created:
- ✅ **Home** - Full hero section with countdown timer
- ✅ **Categories** - All 20 award categories displayed beautifully
- ✅ **Nominate** - Nomination form with payment integration
- ✅ **Vote** - Voting form with K5 per vote pricing

### WooCommerce Products:
- ✅ 20 Nomination products (one for each category)
- ✅ 20 Voting products (K5 each, for each category)

### Database Tables:
- ✅ `wp_bangweulu_nominations` - Stores all nominations
- ✅ `wp_bangweulu_votes` - Stores all votes

### Design & Styling:
- ✅ Complete dark theme with gold accents
- ✅ Responsive mobile design
- ✅ Countdown timers
- ✅ Hero background image
- ✅ All custom CSS and JavaScript

### Navigation Menu:
- ✅ Main menu with all pages linked

## Editing the Hero Section

The hero section uses WordPress Block Editor:

1. Go to `Pages > Home > Edit`
2. You'll see the hero block at the top
3. Click on any text to edit it directly:
   - Title: "BANGWEULU CREATIVE ARTS AWARDS"
   - Description text
   - Button links
   - Venue information
4. Click "Update" to save changes

## Admin Features

Access all features from `Bangweulu Awards` menu:

### Dashboard
- View total nominations
- View total votes
- Quick statistics

### Nominations
- See all submitted nominations
- Check payment status
- Export data

### Votes
- See all votes cast
- View vote counts per artist
- Check payment amounts

### Settings
- Set vote price
- Configure deadlines
- Set event date

## Mobile Money Integration

The plugin supports:
- MTN Mobile Money
- Airtel Money  
- Zamtel Kwacha

When users submit nominations or votes, they'll receive a mobile money prompt on their phone to confirm payment.

## Customization

### Change Colors
Edit `wp-content/plugins/bangweulu-awards/assets/css/styles.css`

Look for the `:root` section at the top to change colors:
```css
:root {
    --color-primary: #fbbf24;  /* Main gold color */
    --color-background: #1e293b;  /* Dark blue background */
    /* etc... */
}
```

### Change Categories
Edit categories in two places:
1. `includes/woocommerce-products.php` - Line 6 (the categories array)
2. `includes/shortcodes.php` - Line 13 and line 169 (categories arrays)

### Change Event Dates
Go to `Bangweulu Awards > Settings` and update:
- Nomination deadline
- Voting deadline
- Event date

## Troubleshooting

### Import button doesn't work?
- Make sure WooCommerce is active
- Check if JavaScript is enabled in your browser
- Try clearing your browser cache

### Pages look wrong?
- Make sure Astra theme is activated
- Go to `Appearance > Customize` and check theme settings
- Clear any caching plugins

### Forms don't submit?
- Check that JavaScript is working
- Look at browser console for errors (F12)
- Make sure jQuery is loaded

### Database tables not created?
- Deactivate and reactivate the plugin
- Check database permissions

## Support

For issues or questions:
- Check the `readme.txt` file
- Review this installation guide
- Check WordPress and WooCommerce documentation

## File Structure

```
wp-content/plugins/bangweulu-awards/
├── bangweulu-awards.php          # Main plugin file
├── readme.txt                    # WordPress plugin readme
├── INSTALLATION-GUIDE.md         # This file
├── includes/
│   ├── admin-menu.php           # Admin dashboard & menus
│   ├── import-handler.php       # One-click import logic
│   ├── woocommerce-products.php # WooCommerce integration
│   ├── blocks.php               # Block editor patterns
│   ├── ajax-handlers.php        # Form submissions
│   └── shortcodes.php           # Shortcodes for pages
└── assets/
    ├── css/
    │   ├── styles.css           # Main frontend styles
    │   └── admin.css            # Admin styles
    ├── js/
    │   ├── scripts.js           # Frontend JavaScript
    │   └── admin.js             # Admin JavaScript
    └── images/
        └── hero-background.jpg   # Hero section background
```

## Next Steps After Installation

1. ✅ Visit your homepage to see the hero section
2. ✅ Go to Categories page to see all award categories
3. ✅ Test the nomination form
4. ✅ Test the voting form
5. ✅ Customize colors and text to match your brand
6. ✅ Set your actual event dates in Settings
7. ✅ Add your logo to the header (via theme customizer)
8. ✅ Configure mobile money payment gateway
9. ✅ Test on mobile devices
10. ✅ Launch your awards website! 🎉

---

**Version:** 1.0.0  
**Last Updated:** 2025  
**Compatible with:** WordPress 6.0+, WooCommerce, Astra Theme