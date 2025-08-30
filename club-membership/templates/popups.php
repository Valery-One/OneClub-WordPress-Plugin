<?php
if (!defined('ABSPATH')) {
    exit;
}

$settings_manager = new Club_Settings_Manager();
$popup_delay = $settings_manager->get_setting('popup_delay_seconds', 3);
?>

<div id="club-membership-popups" style="display: none;">
    
    <!-- Membership Check Popup Template -->
    <div id="membership-check-popup-template" class="club-popup-template">
        <div class="club-popup">
            <div class="club-popup-content">
                <span class="club-popup-close">&times;</span>
                <div class="popup-header">
                    <h3>🎖️ Are you already a club member?</h3>
                </div>
                <div class="popup-body">
                    <p>Enter your email to check your membership status and unlock exclusive benefits!</p>
                    <div class="email-check-form">
                        <input type="email" id="membership-check-email" 
                               placeholder="Enter your email address" class="popup-input">
                        <button id="check-membership-btn" class="button button-primary">
                            Check Membership
                        </button>
                    </div>
                    <div class="popup-footer">
                        <p>Not a member yet? <a href="#" id="popup-join-link">Join our club</a> and start earning points!</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Birthday Popup Template -->
    <div id="birthday-popup-template" class="club-popup-template">
        <div class="club-popup birthday-popup">
            <div class="club-popup-content">
                <span class="club-popup-close">&times;</span>
                <div class="popup-header birthday-header">
                    <h3>🎉 Happy Birthday!</h3>
                </div>
                <div class="popup-body">
                    <p>We've applied a special birthday discount to your order!</p>
                    <div class="birthday-discount-info">
                        <span class="discount-amount"></span>
                    </div>
                    <button class="button button-primary continue-birthday-btn">
                        Continue Shopping
                    </button>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Welcome Member Popup Template -->
    <div id="welcome-member-popup-template" class="club-popup-template">
        <div class="club-popup welcome-popup">
            <div class="club-popup-content">
                <span class="club-popup-close">&times;</span>
                <div class="popup-header welcome-header">
                    <h3>🎖️ Welcome back, club member!</h3>
                </div>
                <div class="popup-body">
                    <p><strong>Your available benefits:</strong></p>
                    <div class="member-benefits-list">
                        <div class="benefit-item points-benefit">
                            <span class="benefit-label">Points:</span>
                            <span class="benefit-value points-value"></span>
                        </div>
                        <div class="benefit-item welcome-benefit">
                            <span class="benefit-label">Welcome Bonus:</span>
                            <span class="benefit-value welcome-value"></span>
                        </div>
                        <div class="benefit-item birthday-benefit" style="display: none;">
                            <span class="benefit-label">Birthday Discount:</span>
                            <span class="benefit-value birthday-value"></span>
                        </div>
                    </div>
                    <div class="popup-actions">
                        <button class="button button-primary use-all-benefits-btn">
                            Use All Benefits
                        </button>
                        <button class="button continue-without-benefits-btn">
                            Continue Without Benefits
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Join Club Popup Template -->
    <div id="join-club-popup-template" class="club-popup-template">
        <div class="club-popup join-popup">
            <div class="club-popup-content">
                <span class="club-popup-close">&times;</span>
                <div class="popup-header">
                    <h3>Join Our Club Today!</h3>
                </div>
                <div class="popup-body">
                    <div class="club-benefits-preview">
                        <h4>🎁 Exclusive Member Benefits:</h4>
                        <ul>
                            <li>✓ Earn points with every purchase</li>
                            <li>✓ Exclusive member-only discounts</li>
                            <li>✓ Special birthday offers</li>
                            <li>✓ Welcome bonus for new members</li>
                        </ul>
                    </div>
                    <div class="popup-join-form">
                        <form id="popup-join-form">
                            <div class="form-row">
                                <input type="text" name="first_name" placeholder="First Name" required>
                                <input type="text" name="last_name" placeholder="Last Name" required>
                            </div>
                            <div class="form-row">
                                <input type="tel" name="phone_mobile" placeholder="Phone (10 digits)" required>
                                <input type="email" name="email" placeholder="Email Address" required>
                            </div>
                            <div class="form-row">
                                <input type="date" name="birthday" required>
                            </div>
                            <button type="submit" class="button button-primary full-width">
                                Join Club Now
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
</div>

<script>
// Initialize popup functionality when DOM is ready
jQuery(document).ready(function($) {
    
    // Auto-show membership check popup with delay (only on checkout for non-logged users)
    if (club_membership.is_checkout && club_membership.user_id == 0) {
        setTimeout(function() {
            showMembershipCheckPopup();
        }, <?php echo $popup_delay * 1000; ?>);
    }
    
    // Check if user is birthday today and show birthday popup
    if (club_membership.user_id > 0) {
        checkBirthdayStatus();
    }
    
    function showMembershipCheckPopup() {
        var popupHtml = $('#membership-check-popup-template').html();
        if (!popupHtml) return;
        
        $('body').append('<div id="active-membership-popup">' + popupHtml + '</div>');
        $('#active-membership-popup .club-popup').fadeIn();
        
        // Bind events for this popup
        $('#active-membership-popup').on('click', '.club-popup-close', function() {
            $('#active-membership-popup').fadeOut(function() {
                $(this).remove();
            });
        });
    }
    
    function checkBirthdayStatus() {
        // This would typically be handled server-side and passed via wp_localize_script
        // For now, we'll assume it's handled by the checkout handler
    }
    
});
</script>