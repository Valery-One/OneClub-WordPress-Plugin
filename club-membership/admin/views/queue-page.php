<?php
if (!defined('ABSPATH')) {
    exit;
}
?>

<div class="wrap">
    <h1>Membership Application Queue</h1>
    
    <?php if (empty($pending_members)): ?>
        <div class="notice notice-info">
            <p>No pending membership applications at this time.</p>
        </div>
    <?php else: ?>
        <p>Review and process pending membership applications below:</p>
        
        <table class="wp-list-table widefat fixed striped">
            <thead>
                <tr>
                    <th scope="col" class="manage-column">ID</th>
                    <th scope="col" class="manage-column">Name</th>
                    <th scope="col" class="manage-column">Email</th>
                    <th scope="col" class="manage-column">Phone</th>
                    <th scope="col" class="manage-column">Birthday</th>
                    <th scope="col" class="manage-column">Submitted</th>
                    <th scope="col" class="manage-column">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($pending_members as $member): ?>
                <tr id="queue-row-<?php echo $member->id; ?>">
                    <td><?php echo $member->id; ?></td>
                    <td><strong><?php echo esc_html($member->first_name . ' ' . $member->last_name); ?></strong></td>
                    <td><?php echo esc_html($member->email); ?></td>
                    <td><?php echo esc_html($member->phone_mobile); ?></td>
                    <td><?php echo esc_html(date('M d, Y', strtotime($member->birthday))); ?></td>
                    <td><?php echo esc_html(date('M d, Y H:i', strtotime($member->submission_date))); ?></td>
                    <td>
                        <button class="button button-primary approve-member" data-queue-id="<?php echo $member->id; ?>">
                            Approve
                        </button>
                        <button class="button reject-member" data-queue-id="<?php echo $member->id; ?>">
                            Reject
                        </button>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        
        <div class="bulk-actions-info">
            <p><strong>Approve:</strong> Creates a user account (if needed) and grants club membership with default welcome benefit.</p>
            <p><strong>Reject:</strong> Marks the application as failed and removes it from the queue.</p>
        </div>
    <?php endif; ?>
</div>

<script>
jQuery(document).ready(function($) {
    $('.approve-member, .reject-member').on('click', function() {
        var button = $(this);
        var queueId = button.data('queue-id');
        var actionType = button.hasClass('approve-member') ? 'approve' : 'reject';
        var confirmMessage = actionType === 'approve' 
            ? 'Are you sure you want to approve this membership application?' 
            : 'Are you sure you want to reject this membership application?';
        
        if (!confirm(confirmMessage)) {
            return;
        }
        
        button.prop('disabled', true);
        
        $.post(club_admin_ajax.ajax_url, {
            action: 'process_member_queue',
            queue_id: queueId,
            action_type: actionType,
            nonce: club_admin_ajax.nonce
        }, function(response) {
            if (response.success) {
                $('#queue-row-' + queueId).fadeOut(function() {
                    $(this).remove();
                    if ($('tbody tr').length === 0) {
                        location.reload();
                    }
                });
            } else {
                alert('Error processing request. Please try again.');
                button.prop('disabled', false);
            }
        }).fail(function() {
            alert('Error processing request. Please try again.');
            button.prop('disabled', false);
        });
    });
});
</script>

<style>
.bulk-actions-info {
    margin-top: 20px;
    padding: 15px;
    background: #f9f9f9;
    border-left: 4px solid #0073aa;
}

.bulk-actions-info p {
    margin: 5px 0;
}

.approve-member {
    margin-right: 5px;
}
</style>