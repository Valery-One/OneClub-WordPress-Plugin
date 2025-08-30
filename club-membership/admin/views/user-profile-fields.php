<?php
if (!defined('ABSPATH')) {
    exit;
}
?>

<h3>Club Membership Information</h3>
<table class="form-table">
    <tr>
        <th><label for="club_member">Club Member</label></th>
        <td>
            <select name="club_member" id="club_member">
                <option value="no" <?php selected($is_member, false); ?>>No</option>
                <option value="yes" <?php selected($is_member, true); ?>>Yes</option>
            </select>
            <p class="description">Whether this user is a club member</p>
        </td>
    </tr>
    
    <tr>
        <th><label for="club_points">Club Points</label></th>
        <td>
            <input type="number" name="club_points" id="club_points" value="<?php echo esc_attr($points); ?>" min="0" />
            <p class="description">Current club points balance</p>
        </td>
    </tr>
    
    <tr>
        <th><label for="club_welcome_benefit">Welcome Benefit</label></th>
        <td>
            <input type="number" name="club_welcome_benefit" id="club_welcome_benefit" 
                   value="<?php echo esc_attr($welcome_benefit); ?>" min="0" step="0.01" />
            <p class="description">Available welcome benefit amount</p>
        </td>
    </tr>
    
    <tr>
        <th><label for="club_birthday">Birthday</label></th>
        <td>
            <input type="date" name="club_birthday" id="club_birthday" value="<?php echo esc_attr($birthday); ?>" />
            <p class="description">Member's birthday for birthday discounts</p>
        </td>
    </tr>
</table>