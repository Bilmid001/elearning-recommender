<?php
$current_page = basename($_SERVER['PHP_SELF']);
?>
<aside class="sidebar">
    <div class="logo">
        <h2>🎓 E-Learn</h2>
    </div>
    <nav class="nav-menu">
        <a href="dashboard.php" class="nav-item <?php echo $current_page === 'dashboard.php' ? 'active' : ''; ?>">
            <span class="icon">📊</span> Dashboard
        </a>
        <a href="courses.php" class="nav-item <?php echo $current_page === 'courses.php' ? 'active' : ''; ?>">
            <span class="icon">📚</span> My Courses
        </a>
        <a href="recommendations.php" class="nav-item <?php echo $current_page === 'recommendations.php' ? 'active' : ''; ?>">
            <span class="icon">✨</span> Recommended
        </a>
        <a href="performance.php" class="nav-item <?php echo $current_page === 'performance.php' ? 'active' : ''; ?>">
            <span class="icon">📊</span> Performance
        </a>
        <a href="browse.php" class="nav-item <?php echo $current_page === 'browse.php' ? 'active' : ''; ?>">
            <span class="icon">🔍</span> Browse
        </a>
        <a href="profile.php" class="nav-item <?php echo $current_page === 'profile.php' ? 'active' : ''; ?>">
            <span class="icon">👤</span> Profile
        </a>
        <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
            <a href="admin.php" class="nav-item <?php echo $current_page === 'admin.php' ? 'active' : ''; ?>">
                <span class="icon">⚙️</span> Admin Panel
            </a>
        <?php endif; ?>
    </nav>
    <div class="sidebar-footer">
        <a href="../backend/logout.php" class="logout-btn">
            <span class="icon">🚪</span> Logout
        </a>
    </div>
</aside>
