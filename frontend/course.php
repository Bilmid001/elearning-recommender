<?php
require_once '../backend/auth.php';
require_once '../backend/database.php';
require_once '../backend/recommend.php';

$auth = new Auth();
$auth->requireLogin();

$user = $auth->getCurrentUser();
$db = new Database();
$recommender = new RecommenderService();

$course_id = $_GET['id'] ?? 0;

// Handle enrollment
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['enroll'])) {
    $stmt = $db->prepare("INSERT IGNORE INTO enrollments (user_id, course_id) VALUES (?, ?)");
    $stmt->bind_param("ii", $user['user_id'], $course_id);
    if ($stmt->execute()) {
        // Log interaction
        $recommender->logInteraction($user['user_id'], $course_id, 'click');
        header("Location: course.php?id=$course_id&enrolled=1");
        exit();
    }
}

// Get course details
$stmt = $db->prepare("
    SELECT c.*, cat.category_name
    FROM courses c
    LEFT JOIN categories cat ON c.category_id = cat.category_id
    WHERE c.course_id = ?
");
$stmt->bind_param("i", $course_id);
$stmt->execute();
$course = $stmt->get_result()->fetch_assoc();

if (!$course) {
    header('Location: dashboard.php');
    exit();
}

// Check if enrolled
$stmt = $db->prepare("SELECT * FROM enrollments WHERE user_id = ? AND course_id = ?");
$stmt->bind_param("ii", $user['user_id'], $course_id);
$stmt->execute();
$enrollment = $stmt->get_result()->fetch_assoc();

// Get course materials
$stmt = $db->prepare("SELECT * FROM course_materials WHERE course_id = ? ORDER BY created_at");
$stmt->bind_param("i", $course_id);
$stmt->execute();
$materials = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Log view
$recommender->logInteraction($user['user_id'], $course_id, 'view');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($course['title']); ?> - E-Learning Platform</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="dashboard-container">
        <?php include 'includes/sidebar.php'; ?>
        
        <main class="main-content">
            <?php include 'includes/header.php'; ?>
            
            <?php if (isset($_GET['enrolled'])): ?>
                <div class="alert alert-success">
                    Successfully enrolled in course!
                </div>
            <?php endif; ?>
            
            <!-- Course Header -->
            <div class="course-header">
                <div class="course-header-content">
                    <span class="course-category"><?php echo htmlspecialchars($course['category_name']); ?></span>
                    <h1><?php echo htmlspecialchars($course['title']); ?></h1>
                    <p class="course-description"><?php echo htmlspecialchars($course['description']); ?></p>
                    
                    <div class="course-meta-large">
                        <span class="difficulty-badge <?php echo $course['difficulty_level']; ?>">
                            <?php echo ucfirst($course['difficulty_level']); ?>
                        </span>
                        <span>⏱️ <?php echo $course['duration_hours']; ?> hours</span>
                        <span>👤 <?php echo htmlspecialchars($course['instructor']); ?></span>
                        <span>💰 $<?php echo number_format($course['price'], 2); ?></span>
                    </div>
                    
                    <?php if ($enrollment): ?>
                        <div class="enrollment-status">
                            <span class="badge badge-success">✓ Enrolled</span>
                            <div class="progress-bar-large">
                                <div class="progress-fill" style="width: <?php echo $enrollment['progress_percentage']; ?>%"></div>
                            </div>
                            <span><?php echo round($enrollment['progress_percentage']); ?>% Complete</span>
                        </div>
                    <?php else: ?>
                        <form method="POST">
                            <button type="submit" name="enroll" class="btn btn-primary btn-large">
                                Enroll Now
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Course Content -->
            <div class="course-content-section">
                <h2>📚 Course Materials</h2>
                
                <?php if (empty($materials)): ?>
                    <p>No materials available yet.</p>
                <?php else: ?>
                    <div class="materials-list">
                        <?php foreach ($materials as $material): ?>
                            <div class="material-item">
                                <span class="material-icon">
                                    <?php 
                                    echo $material['material_type'] === 'video' ? '🎥' : 
                                         ($material['material_type'] === 'pdf' ? '📄' : '📝'); 
                                    ?>
                                </span>
                                <div class="material-info">
                                    <h4><?php echo htmlspecialchars($material['material_title']); ?></h4>
                                    <span class="material-type"><?php echo ucfirst($material['material_type']); ?></span>
                                </div>
                                <?php if ($enrollment): ?>
                                    <a href="<?php echo htmlspecialchars($material['material_url']); ?>" 
                                       class="btn btn-small" target="_blank">
                                        View
                                    </a>
                                <?php else: ?>
                                    <span class="text-muted">🔒 Enroll to access</span>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>
    
    <script src="js/script.js"></script>
</body>
</html>