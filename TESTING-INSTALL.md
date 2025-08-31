# OneClub Plugin - Installation Testing

Quick testing guide for installing and verifying the OneClub plugin on a WordPress test site.

## 🎯 Current Task: Basic Installation Test

### Pre-Test Requirements

**WordPress Test Environment:**
- WordPress 5.9+ (preferably latest version)
- WooCommerce 7.0+ installed and activated
- PHP 7.4+ 
- MySQL 5.7+
- Fresh/clean test site (no conflicting plugins)

## 📦 Installation Steps

### 1. Download Plugin Files
```bash
# From your development machine
cd /home/WPPlugins-Dev/OneClub
zip -r oneclub-plugin.zip club-membership/
```

### 2. Upload to WordPress
1. Go to WordPress Admin → Plugins → Add New
2. Click "Upload Plugin" 
3. Choose `oneclub-plugin.zip`
4. Click "Install Now"
5. Click "Activate Plugin"

### 3. Verify Installation

#### Check Plugin Activation
- [ ] Plugin appears in "Installed Plugins" list
- [ ] No PHP errors on activation
- [ ] Admin menu "Club Membership" appears

#### Check Database Tables
Go to phpMyAdmin or database tool and verify tables were created:
- [ ] `wp_new_members_verification_q` table exists
- [ ] `wp_club_plugin_settings` table exists
- [ ] Default settings are populated

#### Check Admin Interface
- [ ] **Dashboard**: Visit Admin → Club Membership
- [ ] **Settings**: Check Club Membership → Settings page loads
- [ ] **Queue**: Check Club Membership → Member Queue page
- [ ] **Members**: Check Club Membership → Members page

### 4. Basic Functionality Test

#### Frontend Test
- [ ] Add shortcode `[club_join_form]` to a page
- [ ] Verify join form displays correctly
- [ ] Test form validation (try submitting empty form)
- [ ] Test phone format validation (must be 10 digits starting with 0)

#### WooCommerce Integration
- [ ] Add product to cart
- [ ] Go to checkout page
- [ ] Verify club benefits section appears for non-logged users
- [ ] Check for JavaScript errors in browser console

## ✅ Quick Test Checklist

### Installation Success Indicators
- [ ] No PHP errors or warnings
- [ ] Admin menu appears
- [ ] Database tables created
- [ ] Settings page accessible
- [ ] Join form renders on frontend
- [ ] WooCommerce checkout integration works
- [ ] No JavaScript console errors

### Common Issues to Watch For
- [ ] **Database Error**: Tables not created (check permissions)
- [ ] **PHP Errors**: Version compatibility issues
- [ ] **Missing Menu**: Plugin not properly activated
- [ ] **Form Not Loading**: JavaScript conflicts
- [ ] **Checkout Issues**: WooCommerce version compatibility

## 🐛 If Issues Found

### Debug Steps
1. **Enable WordPress Debug Mode**
   ```php
   // Add to wp-config.php
   define('WP_DEBUG', true);
   define('WP_DEBUG_LOG', true);
   ```

2. **Check Error Logs**
   - Check `/wp-content/debug.log`
   - Check server error logs

3. **Test Plugin Conflicts**
   - Deactivate all other plugins
   - Test with default WordPress theme

### Report Issues
If problems found, create GitHub issue with:
- WordPress version
- WooCommerce version  
- PHP version
- Error messages
- Screenshots if applicable

## 📝 Quick Test Results

**Test Environment:**
- WordPress Version: ___________
- WooCommerce Version: ___________
- PHP Version: ___________
- Theme: ___________

**Installation Results:**
- [ ] ✅ Plugin activated successfully
- [ ] ✅ Database tables created
- [ ] ✅ Admin interface accessible
- [ ] ✅ Frontend form works
- [ ] ✅ No errors found

**Issues Found:**
- _________________________
- _________________________
- _________________________

**Next Action Needed:**
- [ ] All good - ready for more testing
- [ ] Bug fixes needed - create GitHub issues
- [ ] Documentation updates required

---

**Test Date**: ___________  
**Tested By**: ___________  
**Status**: ⏳ Pending / ✅ Passed / ❌ Failed