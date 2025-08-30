<?php
if (!defined('ABSPATH')) {
    exit;
}
?>

<div class="wrap">
    <h1>Club Membership Dashboard</h1>
    
    <div class="club-stats-container">
        <div class="club-stat-box">
            <h3>Total Members</h3>
            <div class="stat-number"><?php echo number_format($stats['total_members']); ?></div>
        </div>
        
        <div class="club-stat-box">
            <h3>Pending Applications</h3>
            <div class="stat-number"><?php echo number_format($stats['pending_queue']); ?></div>
            <?php if ($stats['pending_queue'] > 0): ?>
                <a href="<?php echo admin_url('admin.php?page=club-membership-queue'); ?>" class="button">Review Queue</a>
            <?php endif; ?>
        </div>
        
        <div class="club-stat-box">
            <h3>Total Points Issued</h3>
            <div class="stat-number"><?php echo number_format($stats['total_points_issued']); ?></div>
        </div>
        
        <div class="club-stat-box">
            <h3>Active Welcome Benefits</h3>
            <div class="stat-number"><?php echo number_format($stats['active_welcome_benefits']); ?></div>
        </div>
    </div>
    
    <div class="club-quick-actions">
        <h2>Quick Actions</h2>
        <p>
            <a href="<?php echo admin_url('admin.php?page=club-membership-settings'); ?>" class="button button-primary">Settings</a>
            <a href="<?php echo admin_url('admin.php?page=club-membership-queue'); ?>" class="button">Member Queue</a>
            <a href="<?php echo admin_url('admin.php?page=club-membership-members'); ?>" class="button">Manage Members</a>
        </p>
    </div>
    
    <?php if ($stats['pending_queue'] > 0): ?>
    <div class="notice notice-info">
        <p><strong>Action Required:</strong> You have <?php echo $stats['pending_queue']; ?> pending membership application(s) waiting for review.</p>
    </div>
    <?php endif; ?>
</div>

<style>
.club-stats-container {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 20px;
    margin: 20px 0;
}

.club-stat-box {
    background: #fff;
    padding: 20px;
    border: 1px solid #ddd;
    border-radius: 5px;
    text-align: center;
}

.club-stat-box h3 {
    margin: 0 0 10px 0;
    color: #555;
    font-size: 14px;
}

.stat-number {
    font-size: 32px;
    font-weight: bold;
    color: #0073aa;
    margin-bottom: 10px;
}

.club-quick-actions {
    margin-top: 30px;
}
</style>