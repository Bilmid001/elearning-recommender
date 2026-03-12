<!-- ========================================
FILE: frontend/recommendations.php
========================================= -->
<?php
require_once '../backend/auth.php';
require_once '../backend/database.php';
require_once '../backend/recommend.php';

$auth = new Auth();
$auth->requireLogin();

$user = $auth->getCurrentUser();
$recommender = new RecommenderService();

// Get filter parameters
$algorithm = $_GET['algorithm'] ?? 'hybrid';
$category = $_GET['category'] ?? '';
$difficulty = $_GET['difficulty'] ?? '';

// Get recommendations
$all_recommendations = $recommender->getRecommendations($user['user_id'], $algorithm, 20);

// Apply filters
if ($category || $difficulty) {
    $all_recommendations = array_filter($all_recommendations, function($rec) use ($category, $difficulty) {
        $match = true;
        if ($category && $rec['category_name'] !== $category) {
            $match = false;
        }
        if ($difficulty && $rec['difficulty_level'] !== $difficulty) {
            $match = false;
        }
        return $match;
    });
}

// Get categories for filter
$db = new Database();
$categories = $db->query("SELECT DISTINCT category_name FROM categories ORDER BY category_name")->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recommendations - E-Learning Platform</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="dashboard-container">
        <?php include 'includes/sidebar.php'; ?>
        
        <main class="main-content">
            <?php include 'includes/header.php'; ?>
            
            <div class="page-header">
                <h1>✨ Recommended for You</h1>
                <p>Personalized course recommendations based on your interests</p>
            </div>
            
            <!-- Filters -->
            <div class="filters-section">
                <form method="GET" class="filters-form">
                    <div class="filter-group">
                        <label>Algorithm:</label>
                        <select name="algorithm" onchange="this.form.submit()">
                            <option value="hybrid" <?php echo $algorithm === 'hybrid' ? 'selected' : ''; ?>>Hybrid</option>
                            <option value="content" <?php echo $algorithm === 'content' ? 'selected' : ''; ?>>Content-Based</option>
                            <option value="collaborative" <?php echo $algorithm === 'collaborative' ? 'selected' : ''; ?>>Collaborative</option>
                        </select>
                    </div>
                    
                    <div class="filter-group">
                        <label>Category:</label>
                        <select name="category" onchange="this.form.submit()">
                            <option value="">All Categories</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?php echo htmlspecialchars($cat['category_name']); ?>" 
                                        <?php echo $category === $cat['category_name'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($cat['category_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="filter-group">
                        <label>Difficulty:</label>
                        <select name="difficulty" onchange="this.form.submit()">
                            <option value="">All Levels</option>
                            <option value="beginner" <?php echo $difficulty === 'beginner' ? 'selected' : ''; ?>>Beginner</option>
                            <option value="intermediate" <?php echo $difficulty === 'intermediate' ? 'selected' : ''; ?>>Intermediate</option>
                            <option value="advanced" <?php echo $difficulty === 'advanced' ? 'selected' : ''; ?>>Advanced</option>
                        </select>
                    </div>
                    
                    <?php if ($category || $difficulty || $algorithm !== 'hybrid'): ?>
                        <a href="recommendations.php" class="btn btn-small">Clear Filters</a>
                    <?php endif; ?>
                </form>
            </div>
            
            <!-- Recommendations Grid -->
            <?php if (empty($all_recommendations)): ?>
                <div class="empty-state">
                    <div class="empty-icon">🔍</div>
                    <h2>No recommendations found</h2>
                    <p>Try adjusting your filters or enroll in more courses</p>
                </div>
            <?php else: ?>
                <div class="recommendations-info">
                    <p>Showing <?php echo count($all_recommendations); ?> recommendations using 
                       <strong><?php echo ucfirst($algorithm); ?></strong> algorithm</p>
                </div>
                
                <div class="courses-grid">
                    <?php foreach ($all_recommendations as $course): ?>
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
                                <span class="course-category"><?php echo htmlspecialchars($course['category_name']); ?></span>
                                <h3><?php echo htmlspecialchars($course['title']); ?></h3>
                                <p class="course-description">
                                    <?php echo htmlspecialchars(substr($course['description'], 0, 100)); ?>...
                                </p>
                                <div class="course-meta">
                                    <span>⏱️ <?php echo $course['duration_hours']; ?>h</span>
                                    <span>💰 $<?php echo number_format($course['price'], 2); ?></span>
                                    <span class="match-score">
                                        Match: <?php echo round($course['score'] * 100); ?>%
                                    </span>
                                </div>
                                <a href="course.php?id=<?php echo $course['course_id']; ?>" class="btn btn-primary btn-block">
                                    View Course
                                </a>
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
