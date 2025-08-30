<?php
if (!defined('ABSPATH')) {
    exit;
}
?>

<div class="wrap">
    <h1>Club Members Management</h1>
    
    <?php if (empty($members)): ?>
        <div class="notice notice-info">
            <p>No club members found.</p>
        </div>
    <?php else: ?>
        <p>Manage existing club members and their benefits:</p>
        
        <table class="wp-list-table widefat fixed striped">
            <thead>
                <tr>
                    <th scope="col" class="manage-column">Member</th>
                    <th scope="col" class="manage-column">Email</th>
                    <th scope="col" class="manage-column">Joined</th>
                    <th scope="col" class="manage-column">Points</th>
                    <th scope="col" class="manage-column">Welcome Benefit</th>
                    <th scope="col" class="manage-column">Birthday</th>
                    <th scope="col" class="manage-column">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($members as $member): ?>
                <tr>
                    <td><strong><?php echo esc_html($member['display_name']); ?></strong></td>
                    <td><?php echo esc_html($member['email']); ?></td>
                    <td><?php echo esc_html(date('M d, Y', strtotime($member['registered']))); ?></td>
                    <td>
                        <span id="points-display-<?php echo $member['ID']; ?>">
                            <?php echo number_format($member['points']); ?>
                        </span>
                        <button class="button button-small edit-points" data-user-id="<?php echo $member['ID']; ?>">
                            Edit
                        </button>
                    </td>
                    <td>
                        <?php if ($member['welcome_benefit'] > 0): ?>
                            <?php echo wc_price($member['welcome_benefit']); ?>
                        <?php else: ?>
                            <span class="description">Used</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ($member['birthday']): ?>
                            <?php echo esc_html(date('M d, Y', strtotime($member['birthday']))); ?>
                        <?php else: ?>
                            <span class="description">Not set</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <a href="<?php echo admin_url('user-edit.php?user_id=' . $member['ID']); ?>" class="button button-small">
                            Edit User
                        </a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        
        <p><strong>Total Members:</strong> <?php echo number_format(count($members)); ?></p>
    <?php endif; ?>
</div>

<!-- Points Edit Modal -->
<div id="points-edit-modal" class="club-modal" style="display: none;">
    <div class="modal-content">
        <span class="close-modal">&times;</span>
        <h3>Edit Member Points</h3>
        <form id="points-edit-form">
            <input type="hidden" id="edit-user-id" name="user_id">
            <p>
                <label for="points-action">Action:</label>
                <select id="points-action" name="action_type">
                    <option value="add">Add Points</option>
                    <option value="deduct">Deduct Points</option>
                </select>
            </p>
            <p>
                <label for="points-amount">Points:</label>
                <input type="number" id="points-amount" name="points" min="1" required>
            </p>
            <p>
                <label for="points-reason">Reason:</label>
                <input type="text" id="points-reason" name="reason" placeholder="Admin adjustment" maxlength="100">
            </p>
            <p>
                <button type="submit" class="button button-primary">Update Points</button>
                <button type="button" class="button cancel-edit">Cancel</button>
            </p>
        </form>
    </div>
</div>

<script>
jQuery(document).ready(function($) {
    var modal = $('#points-edit-modal');
    
    $('.edit-points').on('click', function() {
        var userId = $(this).data('user-id');
        $('#edit-user-id').val(userId);
        modal.show();
    });
    
    $('.close-modal, .cancel-edit').on('click', function() {
        modal.hide();
        $('#points-edit-form')[0].reset();
    });
    
    $('#points-edit-form').on('submit', function(e) {
        e.preventDefault();
        
        var formData = {
            action: 'update_member_points',
            user_id: $('#edit-user-id').val(),
            action_type: $('#points-action').val(),
            points: parseInt($('#points-amount').val()),
            reason: $('#points-reason').val(),
            nonce: club_admin_ajax.nonce
        };
        
        $.post(club_admin_ajax.ajax_url, formData, function(response) {
            if (response.success) {
                var userId = formData.user_id;
                $('#points-display-' + userId).text(response.data.new_balance.toLocaleString());
                modal.hide();
                $('#points-edit-form')[0].reset();
                
                $('<div class="notice notice-success is-dismissible"><p>Points updated successfully!</p></div>')
                    .insertAfter('h1').delay(3000).fadeOut();
            } else {
                alert('Error updating points: ' + (response.data || 'Unknown error'));
            }
        }).fail(function() {
            alert('Error updating points. Please try again.');
        });
    });
});
</script>

<style>
.club-modal {
    position: fixed;
    z-index: 1000;
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    background-color: rgba(0,0,0,0.5);
}

.modal-content {
    background-color: #fefefe;
    margin: 10% auto;
    padding: 20px;
    border: 1px solid #888;
    width: 400px;
    max-width: 90%;
    border-radius: 5px;
}

.close-modal {
    color: #aaa;
    float: right;
    font-size: 28px;
    font-weight: bold;
    cursor: pointer;
    line-height: 1;
}

.close-modal:hover,
.close-modal:focus {
    color: black;
}

#points-edit-form label {
    display: inline-block;
    width: 80px;
    font-weight: bold;
}

#points-edit-form input,
#points-edit-form select {
    width: 200px;
}

#points-edit-form p {
    margin-bottom: 15px;
}
</style>