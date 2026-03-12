<header class="dashboard-header">
    <h1>Welcome back, <?php echo htmlspecialchars($user['full_name']); ?>!</h1>
    <div class="header-actions">
        <button class="notification-btn" onclick="alert('No new notifications')">🔔</button>
        <div class="user-avatar">
            <?php echo strtoupper(substr($user['full_name'], 0, 1)); ?>
        </div>
    </div>
</header>
