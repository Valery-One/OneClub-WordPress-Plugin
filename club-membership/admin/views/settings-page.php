<?php
if (!defined('ABSPATH')) {
    exit;
}
?>

<div class="wrap">
    <h1>Club Membership Settings</h1>
    
    <form method="post" action="">
        <?php wp_nonce_field('club_membership_settings_nonce'); ?>
        
        <table class="form-table">
            <tr>
                <th scope="row">
                    <label for="points_to_currency_ratio">Points to Currency Ratio</label>
                </th>
                <td>
                    <input type="number" step="0.01" id="points_to_currency_ratio" name="points_to_currency_ratio" 
                           value="<?php echo esc_attr($settings['points_to_currency_ratio']); ?>" />
                    <p class="description">How much currency 1 point is worth (e.g., 2 = 1 point = 2 NIS)</p>
                </td>
            </tr>
            
            <tr>
                <th scope="row">
                    <label for="birthday_discount_percentage">Birthday Discount Percentage</label>
                </th>
                <td>
                    <input type="number" min="0" max="100" id="birthday_discount_percentage" name="birthday_discount_percentage" 
                           value="<?php echo esc_attr($settings['birthday_discount_percentage']); ?>" />
                    <p class="description">Percentage discount for birthday orders (0-100)</p>
                </td>
            </tr>
            
            <tr>
                <th scope="row">
                    <label for="minimum_order_for_points">Minimum Order for Points</label>
                </th>
                <td>
                    <input type="number" step="0.01" min="0" id="minimum_order_for_points" name="minimum_order_for_points" 
                           value="<?php echo esc_attr($settings['minimum_order_for_points']); ?>" />
                    <p class="description">Minimum order amount to earn points</p>
                </td>
            </tr>
            
            <tr>
                <th scope="row">
                    <label for="max_points_usage_percentage">Maximum Points Usage Percentage</label>
                </th>
                <td>
                    <input type="number" min="1" max="100" id="max_points_usage_percentage" name="max_points_usage_percentage" 
                           value="<?php echo esc_attr($settings['max_points_usage_percentage']); ?>" />
                    <p class="description">Maximum percentage of order total that can be paid with points (1-100)</p>
                </td>
            </tr>
            
            <tr>
                <th scope="row">
                    <label for="welcome_benefit_default">Default Welcome Benefit</label>
                </th>
                <td>
                    <input type="number" step="0.01" min="0" id="welcome_benefit_default" name="welcome_benefit_default" 
                           value="<?php echo esc_attr($settings['welcome_benefit_default']); ?>" />
                    <p class="description">Default welcome bonus amount for new members</p>
                </td>
            </tr>
            
            <tr>
                <th scope="row">
                    <label for="enable_email_notifications">Email Notifications</label>
                </th>
                <td>
                    <select id="enable_email_notifications" name="enable_email_notifications">
                        <option value="yes" <?php selected($settings['enable_email_notifications'], 'yes'); ?>>Enabled</option>
                        <option value="no" <?php selected($settings['enable_email_notifications'], 'no'); ?>>Disabled</option>
                    </select>
                    <p class="description">Send email notifications for membership events</p>
                </td>
            </tr>
            
            <tr>
                <th scope="row">
                    <label for="popup_delay_seconds">Popup Delay (seconds)</label>
                </th>
                <td>
                    <input type="number" min="0" max="60" id="popup_delay_seconds" name="popup_delay_seconds" 
                           value="<?php echo esc_attr($settings['popup_delay_seconds']); ?>" />
                    <p class="description">Delay before showing membership popups (0-60 seconds)</p>
                </td>
            </tr>
        </table>
        
        <?php submit_button(); ?>
    </form>
    
    <div class="club-settings-info">
        <h2>Settings Information</h2>
        <div class="notice notice-info inline">
            <p><strong>Points System:</strong> Members earn points based on their orders. The points-to-currency ratio determines the value of each point.</p>
            <p><strong>Birthday Benefits:</strong> Members automatically receive a percentage discount on their birthday.</p>
            <p><strong>Welcome Benefits:</strong> New members can receive a one-time welcome bonus.</p>
        </div>
    </div>
</div>

<style>
.club-settings-info {
    margin-top: 30px;
    max-width: 600px;
}

.club-settings-info .notice {
    margin-top: 10px;
}
</style>