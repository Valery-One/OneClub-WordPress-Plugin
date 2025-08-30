<?php
if (!defined('ABSPATH')) {
    exit;
}
?>

<div class="club-join-form-container">
    <?php if ($atts['show_benefits'] === 'yes'): ?>
    <div class="club-benefits-info">
        <h4>🎖️ Club Benefits</h4>
        <ul>
            <li>Earn points with every purchase</li>
            <li>Exclusive member discounts</li>
            <li>Special birthday offers</li>
            <li>Welcome bonus for new members</li>
        </ul>
    </div>
    <?php endif; ?>
    
    <form id="club-join-form" class="club-join-form">
        <h3><?php echo esc_html($atts['title']); ?></h3>
        
        <div class="form-row">
            <div class="form-field">
                <label for="club_first_name">First Name *</label>
                <input type="text" id="club_first_name" name="club_first_name" required maxlength="50">
            </div>
            
            <div class="form-field">
                <label for="club_last_name">Last Name *</label>
                <input type="text" id="club_last_name" name="club_last_name" required maxlength="50">
            </div>
        </div>
        
        <div class="form-row">
            <div class="form-field">
                <label for="club_phone_mobile">Phone Number *</label>
                <input type="tel" id="club_phone_mobile" name="club_phone_mobile" 
                       placeholder="0501234567" required maxlength="10">
                <small>10 digits starting with 0</small>
            </div>
            
            <div class="form-field">
                <label for="club_email">Email Address *</label>
                <input type="email" id="club_email" name="club_email" required maxlength="100">
            </div>
        </div>
        
        <div class="form-row">
            <div class="form-field">
                <label for="club_birthday">Birthday *</label>
                <input type="date" id="club_birthday" name="club_birthday" required>
                <small>For birthday discounts</small>
            </div>
        </div>
        
        <div class="form-actions">
            <button type="submit" class="button button-primary club-submit-btn">
                Join Club
            </button>
        </div>
        
        <div class="form-privacy-notice">
            <small>By joining, you agree to receive membership communications. Your information will be kept secure and private.</small>
        </div>
    </form>
</div>