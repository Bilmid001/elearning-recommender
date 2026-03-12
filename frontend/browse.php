<?php
require_once '../backend/auth.php';
require_once '../backend/database.php';

$auth = new Auth();
$auth->requireLogin();

$user = $auth->getCurrentUser();
$db = new Database();

// Get all courses
$query = "
    SELECT c.*, cat.category_name
    FROM courses c
    LEFT JOIN categories cat ON c.category_id = cat.category_id
    ORDER BY c.created_at DESC
";
$all_courses = $db->query($query)->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Browse Courses - E-Learning Platform</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="dashboard-container">
        <?php include 'includes/sidebar.php'; ?>
        
        <main class="main-content">
            <?php include 'includes/header.php'; ?>
            
            <div class="page-header">
                <h1>🔍 Browse All Courses</h1>
                <p>Explore our complete course catalog</p>
            </div>
            
            <div class="courses-grid">
                <?php foreach ($all_courses as $course): ?>
                    <div class="course-card">
                        <div class="course-image">
                            <span class="difficulty-badge <?php echo $course['difficulty_level']; ?>">
                                <?php echo ucfirst($course['difficulty_level']); ?>
                            </span>
                        </div>
                        <div class="course-content">
                            <span class="course-category"><?php echo htmlspecialchars($course['category_name']); ?></span>
                            <h3><?php echo htmlspecialchars($course['title']); ?></h3>
                            <p class="course-description">
                                <?php echo htmlspecialchars(substr($course['description'], 0, 100)); ?>...
                            </p>
                            <div class="course-meta">
                                <span>⏱️ <?php echo $course['duration_hours']; ?>h</span>
                                <span>💰 $<?php echo number_format($course['price'], 2); ?></span>
                            </div>
                            <a href="course.php?id=<?php echo $course['course_id']; ?>" class="btn btn-primary btn-block">
                                View Details
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </main>
    </div>
    
    <script src="js/script.js"></script>
</body>
</html>
