<?php
require_once '../backend/auth.php';
require_once '../backend/database.php';
require_once '../backend/recommend.php';

$auth = new Auth();
$auth->requireLogin();

$user = $auth->getCurrentUser();
$db = new Database();
$recommender = new RecommenderService();

// Get user statistics
$user_id = $user['user_id'];

// Count enrollments
$stmt = $db->prepare("SELECT COUNT(*) as count FROM enrollments WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$enrollments_count = $stmt->get_result()->fetch_assoc()['count'];

// Get average progress
$stmt = $db->prepare("SELECT AVG(progress_percentage) as avg_progress FROM enrollments WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$avg_progress = round($stmt->get_result()->fetch_assoc()['avg_progress'], 1);

// Get enrolled courses
$enrolled_query = "
    SELECT c.*, e.progress_percentage, cat.category_name
    FROM enrollments e
    JOIN courses c ON e.course_id = c.course_id
    LEFT JOIN categories cat ON c.category_id = cat.category_id
    WHERE e.user_id = ?
    ORDER BY e.enrolled_at DESC
    LIMIT 6
";
$stmt = $db->prepare($enrolled_query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$enrolled_courses = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Get recommendations
$recommendations = $recommender->getRecommendations($user_id, 'hybrid', 6);

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - E-Learning Platform</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="dashboard-container">
        <!-- Sidebar -->
        <aside class="sidebar">
            <div class="logo">
                <h2>E-Learn</h2>
            </div>
            <nav class="nav-menu">
                <a href="dashboard.php" class="nav-item active">
                    <span class="icon">📊</span> Dashboard
                </a>
                <a href="courses.php" class="nav-item">
                    <span class="icon">📚</span> My Courses
                </a>
                <a href="recommendations.php" class="nav-item">
                    <span class="icon">✨</span> Recommended
                </a>
                <a href="browse.php" class="nav-item">
                    <span class="icon">🔍</span> Browse
                </a>
                <a href="profile.php" class="nav-item">
                    <span class="icon">👤</span> Profile
                </a>
            </nav>
            <div class="sidebar-footer">
                <a href="../backend/logout.php" class="logout-btn">
                    <span class="icon">🚪</span> Logout
                </a>
            </div>
        </aside>

        <!-- Main Content -->
        <main class="main-content">
            <!-- Header -->
            <header class="dashboard-header">
                <h1>Welcome back, <?php echo htmlspecialchars($user['full_name']); ?>!</h1>
                <div class="header-actions">
                    <button class="notification-btn">🔔</button>
                    <div class="user-avatar">
                        <?php echo strtoupper(substr($user['full_name'], 0, 1)); ?>
                    </div>
                </div>
            </header>

            <!-- Statistics Cards -->
            <section class="stats-section">
                <div class="stat-card">
                    <div class="stat-icon">📚</div>
                    <div class="stat-info">
                        <h3><?php echo $enrollments_count; ?></h3>
                        <p>Enrolled Courses</p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon">📈</div>
                    <div class="stat-info">
                        <h3><?php echo $avg_progress; ?>%</h3>
                        <p>Average Progress</p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon">🎯</div>
                    <div class="stat-info">
                        <h3><?php echo count($recommendations); ?></h3>
                        <p>New Recommendations</p>
                    </div>
                </div>
            </section>

            <!-- Continue Learning Section -->
            <section class="courses-section">
                <div class="section-header">
                    <h2>Continue Learning</h2>
                    <a href="courses.php" class="view-all-link">View All →</a>
                </div>
                <div class="courses-grid">
                    <?php foreach ($enrolled_courses as $course): ?>
                        <div class="course-card">
                            <div class="course-image">
                                <span class="difficulty-badge <?php echo $course['difficulty_level']; ?>">
                                    <?php echo ucfirst($course['difficulty_level']); ?>
                                </span>
                            </div>
                            <div class="course-content">
                                <span class="course-category"><?php echo $course['category_name']; ?></span>
                                <h3><?php echo htmlspecialchars($course['title']); ?></h3>
                                <div class="progress-bar">
                                    <div class="progress-fill" style="width: <?php echo $course['progress_percentage']; ?>%"></div>
                                </div>
                                <span class="progress-text"><?php echo round($course['progress_percentage']); ?>% Complete</span>
                                <a href="course.php?id=<?php echo $course['course_id']; ?>" class="continue-btn">
                                    Continue Learning
                                </a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>

            <!-- Recommendations Section -->
            <section class="recommendations-section">
                <div class="section-header">
                    <h2>✨ Recommended for You</h2>
                    <a href="recommendations.php" class="view-all-link">View All →</a>
                </div>
                <div class="courses-grid">
                    <?php foreach ($recommendations as $course): ?>
                        <div class="course-card recommended">
                            <div class="recommendation-badge">
                                <?php echo strtoupper($course['algorithm']); ?>
                            </div>
                            <div class="course-image">
                                <span class="difficulty-badge <?php echo $course['difficulty_level']; ?>">
                                    <?php echo ucfirst($course['difficulty_level']); ?>
                                </span>
                            </div>
                            <div class="course-content">
                                <span class="course-category"><?php echo $course['category_name']; ?></span>
                                <h3><?php echo htmlspecialchars($course['title']); ?></h3>
                                <p class="course-description">
                                    <?php echo substr($course['description'], 0, 100); ?>...
                                </p>
                                <div class="course-meta">
                                    <span>⏱️ <?php echo $course['duration_hours']; ?>h</span>
                                    <span class="match-score">
                                        Match: <?php echo round($course['score'] * 100); ?>%
                                    </span>
                                </div>
                                <a href="course.php?id=<?php echo $course['course_id']; ?>" class="enroll-btn">
                                    View Course
                                </a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>
        </main>
    </div>

    <script src="js/script.js"></script>
</body>
</html>
