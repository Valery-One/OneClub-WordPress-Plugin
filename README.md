# OneClub - WordPress Membership Plugin

A comprehensive WordPress membership system with points management, benefits tracking, and seamless WooCommerce integration.

## 📋 Table of Contents

- [Overview](#overview)
- [Features](#features)
- [Installation](#installation)
- [Database Schema](#database-schema)
- [API Documentation](#api-documentation)
- [Plugin Architecture](#plugin-architecture)
- [Configuration](#configuration)
- [Usage Guide](#usage-guide)
- [Frontend Components](#frontend-components)
- [Admin Interface](#admin-interface)
- [Customization](#customization)
- [Security Features](#security-features)
- [Testing](#testing)
- [Troubleshooting](#troubleshooting)
- [Git Repository & Development](#git-repository--development)
- [Changelog](#changelog)

## 🎯 Overview

OneClub is a feature-rich membership plugin that transforms your WordPress/WooCommerce site into a customer loyalty platform. It provides points-based rewards, automatic birthday discounts, welcome bonuses, and comprehensive member management tools.

### Key Highlights
- **Points System**: Configurable currency-to-points ratio
- **Birthday Benefits**: Automatic discounts on member birthdays
- **Welcome Bonuses**: One-time rewards for new members
- **Partial Redemption**: Flexible points usage with slider interface
- **Queue Management**: Organized membership application processing
- **REST API**: Full integration with external systems
- **Mobile Responsive**: Optimized for all devices

## ✨ Features

### Core Membership Features
- ✅ Member registration and approval workflow
- ✅ Points earning and redemption system
- ✅ Birthday discount automation (configurable %)
- ✅ Welcome benefit management
- ✅ Member status tracking
- ✅ Comprehensive admin dashboard

### WooCommerce Integration
- ✅ Checkout benefits display
- ✅ Automatic points calculation
- ✅ Real-time discount application
- ✅ Order-based points earning
- ✅ Customer data synchronization

### User Experience
- ✅ Interactive join form with validation
- ✅ Smart popups with timing control
- ✅ Points usage modal with preview
- ✅ Responsive design across devices
- ✅ Accessibility compliant interfaces

### Admin Tools
- ✅ Membership queue management
- ✅ Bulk approval/rejection
- ✅ Points adjustment tools
- ✅ Statistical dashboard
- ✅ Settings management with validation

## 🚀 Installation

### Requirements
- WordPress 5.0+
- WooCommerce 3.0+
- PHP 7.4+
- MySQL 5.7+

### Step-by-Step Installation

1. **Upload Plugin Files**
   ```bash
   # Upload to your WordPress plugins directory
   wp-content/plugins/club-membership/
   ```

2. **Activate Plugin**
   - Go to WordPress Admin → Plugins
   - Find "OneClub - Club Membership"
   - Click "Activate"

3. **Database Setup**
   - Tables are created automatically on activation
   - Default settings are initialized

4. **Initial Configuration**
   - Navigate to Admin → Club Membership → Settings
   - Configure points ratio, discounts, and welcome benefits
   - Set popup timing and email preferences

## 🗄️ Database Schema

### User Meta Fields
```sql
-- Stored in wp_usermeta table
club_member          VARCHAR(3)     -- 'yes'/'no'
club_points          INT            -- Available points balance
club_welcome_benefit DECIMAL(10,2)  -- Welcome bonus amount
club_birthday        DATE           -- Member birthday (YYYY-MM-DD)
```

### Custom Tables

#### New Members Queue Table
```sql
CREATE TABLE wp_new_members_verification_q (
    id INT AUTO_INCREMENT PRIMARY KEY,
    first_name VARCHAR(50) NOT NULL,
    last_name VARCHAR(50) NOT NULL,
    phone_mobile VARCHAR(10) NOT NULL,
    email VARCHAR(100) NOT NULL,
    birthday DATE NOT NULL,
    submission_date DATETIME DEFAULT CURRENT_TIMESTAMP,
    status ENUM('pending', 'processed', 'failed') DEFAULT 'pending',
    wp_user_id INT NULL,
    INDEX idx_email (email),
    INDEX idx_phone (phone_mobile),
    INDEX idx_status (status)
);
```

#### Plugin Settings Table
```sql
CREATE TABLE wp_club_plugin_settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    setting_key VARCHAR(100) UNIQUE NOT NULL,
    setting_value TEXT NOT NULL,
    setting_type ENUM('string', 'integer', 'decimal', 'boolean') DEFAULT 'string',
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);
```

## 🔌 API Documentation

### REST API Endpoints

#### User Fields Extension
```javascript
// Available on /wp-json/wp/v2/users/{id}
{
  "club_member": "yes|no",
  "club_points": 150,
  "club_welcome_benefit": 25.00,
  "club_birthday": "1990-05-15"
}
```

#### Custom Endpoints

**Join Club**
```http
POST /wp-json/club-membership/v1/join
Content-Type: application/json

{
  "first_name": "John",
  "last_name": "Doe", 
  "phone_mobile": "0501234567",
  "email": "john@example.com",
  "birthday": "1990-05-15"
}
```

**Get User Benefits**
```http
GET /wp-json/club-membership/v1/user/{user_id}/benefits
Authorization: Bearer {token}

Response:
{
  "points": 150,
  "welcome_benefit": 25.00,
  "is_birthday": false,
  "birthday_discount_percentage": 10
}
```

**Use Points**
```http
POST /wp-json/club-membership/v1/user/{user_id}/points/use
Content-Type: application/json

{
  "points": 50,
  "order_total": 200.00
}
```

### AJAX Endpoints

#### Frontend AJAX Actions
- `club_join_form_submit` - Process membership applications
- `check_club_membership` - Verify member status by email
- `use_club_points` - Apply points to cart
- `use_welcome_benefit` - Redeem welcome bonus

#### Admin AJAX Actions
- `process_member_queue` - Approve/reject applications
- `update_member_points` - Adjust member points

## 🏗️ Plugin Architecture

### File Structure
```
club-membership/
├── club-membership.php           # Main plugin bootstrap
├── includes/                     # Core functionality
│   ├── class-database.php        # Database operations
│   ├── class-settings-manager.php # Settings CRUD
│   ├── class-points-manager.php   # Points logic
│   ├── class-api-handler.php      # REST API
│   └── class-checkout-handler.php # WooCommerce hooks
├── admin/                        # Admin interface
│   ├── class-admin.php           # Admin controller
│   ├── js/admin.js              # Admin scripts
│   └── views/                    # Admin templates
│       ├── main-page.php
│       ├── settings-page.php
│       ├── queue-page.php
│       ├── members-page.php
│       └── user-profile-fields.php
├── public/                       # Frontend assets
│   ├── class-public.php          # Frontend controller
│   ├── js/club-membership.js     # Frontend scripts
│   └── css/club-membership.css   # Responsive styles
└── templates/                    # Frontend templates
    ├── join-form.php             # Membership form
    └── popups.php                # Interactive popups
```

### Class Hierarchy

#### Core Classes
- **Club_Membership_Main** - Plugin initialization and hooks
- **Club_Membership_Database** - Database operations and queries
- **Club_Settings_Manager** - Settings storage and retrieval
- **Club_Points_Manager** - Points calculations and management
- **Club_Membership_API_Handler** - REST API endpoints
- **Club_Membership_Checkout_Handler** - WooCommerce integration

#### Interface Classes  
- **Club_Membership_Admin** - Admin interface and pages
- **Club_Membership_Public** - Frontend functionality

## ⚙️ Configuration

### Default Settings
```php
$default_settings = array(
    'points_to_currency_ratio' => '2',        // 1 point = 2 NIS
    'birthday_discount_percentage' => '10',    // 10% birthday discount
    'minimum_order_for_points' => '50',       // Minimum 50 NIS to earn points
    'max_points_usage_percentage' => '100',   // Can use up to 100% of order
    'welcome_benefit_default' => '0',         // No default welcome bonus
    'enable_email_notifications' => 'yes',    // Email notifications enabled
    'popup_delay_seconds' => '3'              // 3-second popup delay
);
```

### Settings Management
```php
// Get setting value
$ratio = $settings_manager->get_setting('points_to_currency_ratio', 2);

// Save setting
$settings_manager->save_setting('birthday_discount_percentage', 15);

// Get all settings
$all_settings = $settings_manager->get_all_settings();
```

## 📖 Usage Guide

### Shortcodes

#### Join Form Shortcode
```php
// Basic usage
[club_join_form]

// With custom title
[club_join_form title="Become a Member Today!"]

// Without benefits display
[club_join_form show_benefits="no"]
```

### Hooks and Actions

#### Action Hooks
```php
// Fired when points are added
do_action('club_membership_points_added', $user_id, $points, $reason, $new_total);

// Fired when points are deducted
do_action('club_membership_points_deducted', $user_id, $points, $reason, $new_total);

// Fired when welcome benefit is used
do_action('club_membership_welcome_benefit_used', $user_id, $amount);

// Fired when new member is created
do_action('club_membership_member_created', $user_id, $welcome_benefit);
```

#### Filter Hooks
```php
// Modify join form validation
add_filter('club_membership_join_validation', function($is_valid, $data) {
    // Custom validation logic
    return $is_valid;
}, 10, 2);

// Modify points calculation
add_filter('club_membership_points_calculation', function($points, $order_total) {
    // Custom points calculation
    return $points * 1.5; // Bonus points
}, 10, 2);
```

## 🎨 Frontend Components

### Join Form
- **Location**: Via `[club_join_form]` shortcode
- **Validation**: Real-time JavaScript validation
- **Fields**: First name, last name, phone (10 digits), email, birthday
- **Security**: Nonce verification, CSRF protection

### Checkout Integration
- **Benefits Display**: Automatic for logged-in members
- **Points Usage**: Interactive slider modal
- **Welcome Benefit**: One-click redemption
- **Birthday Discount**: Automatic application
- **Unused Benefits Warning**: Pre-payment notification

### Interactive Popups
- **Membership Check**: Email-based member verification
- **Birthday Celebration**: Congratulations with discount info
- **Join Invitation**: Membership signup for non-members
- **Benefits Summary**: Applied benefits confirmation

### Styling Classes

#### CSS Classes Reference
```css
/* Form Components */
.club-join-form-container
.club-join-form
.form-row
.form-field
.error-message
.club-submit-btn

/* Checkout Components */
.club-benefits-section
.points-display
.welcome-benefit
.birthday-discount
.benefits-summary

/* Modal Components */
.club-modal
.modal-content
.close-modal
.points-slider-container

/* Popup Components */
.club-popup
.club-popup-content
.popup-header
.popup-body
.club-popup-close
```

## 🛠️ Admin Interface

### Dashboard Overview
- **Statistics Cards**: Total members, pending queue, points issued
- **Quick Actions**: Direct links to key admin pages
- **Alerts**: Notifications for pending applications

### Settings Management
- **Points Configuration**: Currency ratio, minimum order thresholds
- **Discount Settings**: Birthday percentage, maximum usage limits  
- **Welcome Benefits**: Default bonus amounts
- **Notification Preferences**: Email settings, popup timing
- **Validation**: Real-time form validation with preview

### Member Queue
- **Application Review**: Detailed applicant information
- **Bulk Operations**: Mass approve/reject functionality
- **Status Tracking**: Pending, processed, failed states
- **Progress Indicators**: Visual bulk processing feedback

### Member Management
- **Member Directory**: Searchable member list
- **Points Adjustment**: Add/deduct points with reasons
- **Profile Integration**: Extended user profile fields
- **Activity Tracking**: Points history and benefit usage

### User Profile Fields
```php
// Added to user profiles
- Club Member (yes/no dropdown)
- Club Points (numeric input)
- Club Welcome Benefit (decimal input)
- Club Birthday (date picker)
```

## 🎛️ Customization

### Theming Support

#### Override Templates
```php
// Copy templates to your theme
your-theme/
├── club-membership/
│   ├── join-form.php
│   └── popups.php
```

#### Custom CSS
```css
/* Target plugin styles */
.club-join-form-container {
    /* Your custom styles */
}

/* Responsive breakpoints */
@media (max-width: 768px) {
    /* Mobile styles */
}
```

#### JavaScript Customization
```javascript
// Extend functionality
jQuery(document).ready(function($) {
    // Custom validation
    $(document).on('club_form_validate', function(e, formData) {
        // Add custom validation logic
    });
    
    // Custom points calculation display
    $(document).on('points_calculated', function(e, calculation) {
        // Custom UI updates
    });
});
```

### Plugin Extensions

#### Custom Point Earning Rules
```php
add_filter('club_membership_points_calculation', function($points, $order_total, $user_id) {
    // VIP members get double points
    if (user_has_role($user_id, 'vip_member')) {
        return $points * 2;
    }
    return $points;
}, 10, 3);
```

#### Custom Birthday Logic
```php
add_filter('club_membership_is_birthday', function($is_birthday, $user_id) {
    // Birthday week instead of day
    $birthday = get_user_meta($user_id, 'club_birthday', true);
    $birthday_week = date('W', strtotime($birthday));
    $current_week = date('W');
    
    return $birthday_week === $current_week;
}, 10, 2);
```

## 🔒 Security Features

### Input Validation
- **Phone Format**: Regex validation for 10-digit format
- **Email Validation**: WordPress `is_email()` function
- **Birthday Validation**: Date format and logical date checking
- **SQL Injection**: Prepared statements for all queries

### Access Control
- **Nonce Verification**: All AJAX requests verified
- **Capability Checks**: Admin functions require `manage_options`
- **User Verification**: Cross-user action prevention
- **CSRF Protection**: Token-based request validation

### Data Sanitization
```php
// Input sanitization examples
$first_name = sanitize_text_field($_POST['first_name']);
$email = sanitize_email($_POST['email']);
$phone = sanitize_text_field($_POST['phone_mobile']);
$birthday = sanitize_text_field($_POST['birthday']);
```

### Security Headers
```php
// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Nonce verification
check_ajax_referer('club_membership_nonce', 'nonce');

// Capability verification  
if (!current_user_can('manage_options')) {
    wp_die('Unauthorized');
}
```

## 🧪 Testing

### Test Cases Checklist

#### Form Validation Testing
- [ ] Phone number format (10 digits starting with 0)
- [ ] Email format validation
- [ ] Required field validation
- [ ] Birthday date validation
- [ ] Duplicate email/phone prevention

#### Points System Testing
- [ ] Points calculation accuracy
- [ ] Partial points redemption
- [ ] Maximum usage percentage enforcement
- [ ] Points balance updates
- [ ] Order minimum threshold

#### Birthday Discount Testing
- [ ] Birthday detection accuracy
- [ ] Discount percentage calculation
- [ ] Automatic application
- [ ] Date boundary testing (leap years)

#### API Endpoint Testing  
- [ ] Join endpoint validation
- [ ] Benefits retrieval
- [ ] Points usage endpoint
- [ ] Authentication requirements
- [ ] Error response handling

#### Checkout Integration Testing
- [ ] Benefits display for members
- [ ] Non-member experience
- [ ] Points modal functionality
- [ ] Welcome benefit redemption
- [ ] Order processing with benefits

#### Admin Interface Testing
- [ ] Queue management operations
- [ ] Bulk approval/rejection
- [ ] Settings validation
- [ ] Member points adjustment
- [ ] Dashboard statistics accuracy

### Performance Testing
```php
// Test database query performance
$start_time = microtime(true);
$members = $database->get_pending_members();
$execution_time = microtime(true) - $start_time;

// Log slow queries (>100ms)
if ($execution_time > 0.1) {
    error_log("Slow query detected: {$execution_time}s");
}
```

### Browser Compatibility
- ✅ Chrome 80+
- ✅ Firefox 75+  
- ✅ Safari 13+
- ✅ Edge 80+
- ✅ Mobile browsers (iOS Safari, Chrome Mobile)

## 🐛 Troubleshooting

### Common Issues

#### Database Tables Not Created
```sql
-- Manually create tables if needed
-- Check wp_options for plugin activation status
SELECT * FROM wp_options WHERE option_name = 'club_membership_db_version';
```

#### Points Not Calculating
```php
// Check minimum order setting
$min_order = $settings_manager->get_setting('minimum_order_for_points');
echo "Minimum order for points: " . $min_order;

// Verify points ratio
$ratio = $settings_manager->get_setting('points_to_currency_ratio');
echo "Points ratio: " . $ratio;
```

#### AJAX Requests Failing
```javascript
// Debug AJAX errors
jQuery(document).ajaxError(function(event, xhr, settings, error) {
    console.log('AJAX Error:', {
        url: settings.url,
        error: error,
        response: xhr.responseText
    });
});
```

#### Popup Not Appearing
```javascript
// Check popup delay setting
console.log('Popup delay:', club_membership.popup_delay);

// Verify user login status
console.log('User ID:', club_membership.user_id);
console.log('Is checkout:', club_membership.is_checkout);
```

### Debug Mode
```php
// Add to wp-config.php for debugging
define('WP_DEBUG', true);
define('WP_DEBUG_LOG', true);

// Plugin debug logging
if (defined('WP_DEBUG') && WP_DEBUG) {
    error_log('Club Membership Debug: ' . print_r($data, true));
}
```

### Error Codes Reference

| Code | Description | Solution |
|------|-------------|----------|
| CM001 | Database connection failed | Check database credentials |
| CM002 | Invalid phone format | Use 10-digit format starting with 0 |
| CM003 | Email already in queue | Check for duplicate submissions |
| CM004 | Insufficient points | Verify user's point balance |
| CM005 | Invalid nonce | Refresh page and retry |

## 🚀 Git Repository & Development

### Repository Information

**🔗 GitHub Repository**: https://github.com/Valery-One/OneClub-WordPress-Plugin

The OneClub plugin is hosted on GitHub with a professional development workflow including:

### Branch Structure
- **`main`** - Production-ready code, stable releases only
- **`dev`** - Development branch, all new features merge here first
- **`feature/*`** - Individual feature development branches
- **`hotfix/*`** - Critical bug fixes for production issues

### Getting Started with Development

#### 1. Clone Repository
```bash
# Clone the repository
git clone https://github.com/Valery-One/OneClub-WordPress-Plugin.git
cd OneClub-WordPress-Plugin

# Switch to development branch
git checkout dev
```

#### 2. Create Feature Branch
```bash
# Always create feature branches from dev
git checkout dev
git pull origin dev
git checkout -b feature/your-feature-name
```

#### 3. Development Workflow
```bash
# Make your changes
# ... edit files ...

# Stage and commit changes
git add .
git commit -m "Add your feature description

✨ New feature details:
- Feature implementation
- Tests added
- Documentation updated

🚀 Generated with Claude Code
Co-Authored-By: Claude <noreply@anthropic.com>"

# Push feature branch
git push -u origin feature/your-feature-name
```

#### 4. Create Pull Request
1. Go to GitHub repository
2. Click "New Pull Request"
3. Select `dev` as base branch
4. Select your `feature/your-feature-name` as compare branch
5. Fill in PR template and submit

#### 5. Release Process
```bash
# When dev is ready for release
git checkout main
git merge dev
git tag -a v1.1.0 -m "Release version 1.1.0"
git push origin main --tags
```

### Pushing Changes to GitHub

#### First Time Setup (Already Done)
The repository was created and pushed using GitHub CLI:

```bash
# Repository was created with
gh repo create OneClub-WordPress-Plugin --public --description "OneClub - Complete WordPress Membership Plugin"

# Remote was added and pushed
git remote add origin https://github.com/Valery-One/OneClub-WordPress-Plugin.git
git push -u origin main
git push -u origin dev
```

#### Regular Development Push Commands
```bash
# Check status
git status

# Stage changes
git add .
# or stage specific files
git add file1.php file2.js

# Commit with descriptive message
git commit -m "Your commit message

Detailed description of changes:
- What was changed
- Why it was changed
- Any breaking changes

🚀 Generated with Claude Code
Co-Authored-By: Claude <noreply@anthropic.com>"

# Push to GitHub
git push origin your-branch-name
```

#### Common Git Operations
```bash
# Pull latest changes
git pull origin dev

# Check branch status
git branch -a

# Switch branches
git checkout main
git checkout dev
git checkout -b feature/new-feature

# View commit history
git log --oneline --graph --all

# Check remote repositories
git remote -v

# Sync with remote changes
git fetch origin
git merge origin/dev
```

### Development Guidelines

#### Commit Message Format
```
Short description (50 chars or less)

Longer description explaining the change in detail:
- What was changed
- Why it was changed  
- Impact on functionality
- Any breaking changes

🚀 Generated with Claude Code
Co-Authored-By: Claude <noreply@anthropic.com>
```

#### Branch Naming Conventions
- `feature/add-email-notifications`
- `feature/member-tier-system`
- `bugfix/points-calculation-error`
- `hotfix/security-vulnerability`

#### Before Pushing Checklist
- [ ] Code follows WordPress coding standards
- [ ] All functions are properly documented
- [ ] No PHP errors or warnings
- [ ] JavaScript console is clean
- [ ] Mobile responsive design verified
- [ ] Security checks completed (sanitization, validation)
- [ ] README.md updated if needed

### Repository Statistics
- **Total Files**: 20+ plugin files
- **Lines of Code**: 4,700+ lines
- **Languages**: PHP, JavaScript, CSS
- **Documentation**: Complete README.md + CONTRIBUTING.md
- **Security**: Nonce verification, sanitization, prepared statements

### Continuous Integration (Future)
Planning to add:
- GitHub Actions for automated testing
- PHP CodeSniffer for coding standards
- WordPress Plugin Directory deployment
- Automated version bumping

## 📝 Changelog

### Version 1.0.0 (2024-08-30)
- 🎉 Initial release
- ✅ Complete membership system implementation
- ✅ Points management with flexible redemption
- ✅ Birthday discount automation
- ✅ Welcome benefit system
- ✅ Comprehensive admin interface
- ✅ REST API integration
- ✅ Mobile-responsive design
- ✅ WooCommerce checkout integration
- ✅ Interactive popups and forms
- ✅ Security hardening and validation

### Development Roadmap

#### Version 1.1.0 (Planned)
- [ ] Email notification system
- [ ] Member tier system (Bronze, Silver, Gold)
- [ ] Points expiration functionality
- [ ] Referral program
- [ ] Member-only products/discounts
- [ ] Advanced reporting dashboard

#### Version 1.2.0 (Planned)
- [ ] Multi-language support (WPML compatibility)
- [ ] Integration with popular email marketing tools
- [ ] SMS notifications for mobile users
- [ ] Social media sharing rewards
- [ ] Gamification elements (badges, achievements)
- [ ] Export/import functionality for member data

---

## 📞 Support & Documentation

### Getting Help
- **Plugin Documentation**: Reference this README file
- **WordPress Codex**: [WordPress Plugin Development](https://codex.wordpress.org/Plugin_API)
- **WooCommerce Docs**: [WooCommerce Developer Resources](https://woocommerce.github.io/code-reference/)

### Contributing
1. Fork the repository
2. Create a feature branch
3. Make your changes
4. Submit a pull request
5. Follow WordPress coding standards

### License
GPL v2 or later - Compatible with WordPress licensing

---

**Created by**: Claude Code Assistant  
**Last Updated**: August 30, 2024  
**Version**: 1.0.0  
**Compatibility**: WordPress 5.0+, WooCommerce 3.0+, PHP 7.4+