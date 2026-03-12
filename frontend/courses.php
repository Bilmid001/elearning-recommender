<?php
require_once '../backend/auth.php';
require_once '../backend/database.php';

$auth = new Auth();
$auth->requireLogin();

$user = $auth->getCurrentUser();
$db = new Database();

// Get enrolled courses
$stmt = $db->prepare("
    SELECT c.*, e.progress_percentage, e.enrolled_at, cat.category_name
    FROM enrollments e
    JOIN courses c ON e.course_id = c.course_id
    LEFT JOIN categories cat ON c.category_id = cat.category_id
    WHERE e.user_id = ?
    ORDER BY e.enrolled_at DESC
");
$stmt->bind_param("i", $user['user_id']);
$stmt->execute();
$enrolled_courses = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Courses - E-Learning Platform</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="dashboard-container">
        <?php include 'includes/sidebar.php'; ?>
        
        <main class="main-content">
            <?php include 'includes/header.php'; ?>
            
            <div class="page-header">
                <h1>📚 My Courses</h1>
                <p>Track your learning progress</p>
            </div>
            
            <?php if (empty($enrolled_courses)): ?>
                <div class="empty-state">
                    <div class="empty-icon">📖</div>
                    <h2>No courses yet</h2>
                    <p>Start learning by browsing our course catalog</p>
                    <a href="browse.php" class="btn btn-primary">Browse Courses</a>
                </div>
            <?php else: ?>
                <div class="courses-grid">
                    <?php foreach ($enrolled_courses as $course): ?>
                        <div class="course-card">
                            <div class="course-image">
                                <span class="difficulty-badge <?php echo $course['difficulty_level']; ?>">
                                    <?php echo ucfirst($course['difficulty_level']); ?>
                                </span>
                            </div>
                            <div class="course-content">
                                <span class="course-category"><?php echo htmlspecialchars($course['category_name']); ?></span>
                                <h3><?php echo htmlspecialchars($course['title']); ?></h3>
                                <p class="course-meta">
                                    <span>⏱️ <?php echo $course['duration_hours']; ?> hours</span>
                                    <span>👤 <?php echo htmlspecialchars($course['instructor']); ?></span>
                                </p>
                                <div class="progress-bar">
                                    <div class="progress-fill" style="width: <?php echo $course['progress_percentage']; ?>%"></div>
                                </div>
                                <div class="course-footer">
                                    <span class="progress-text"><?php echo round($course['progress_percentage']); ?>% Complete</span>
                                    <a href="course.php?id=<?php echo $course['course_id']; ?>" class="btn btn-small">
                                        Continue
                                    </a>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </main>
    </div>
    
    <script src="js/script.js"></script>
</body>
</html>
