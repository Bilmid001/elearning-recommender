<?php
require_once '../backend/auth.php';
require_once '../backend/database.php';

$auth = new Auth();
$auth->requireAdmin();

$user = $auth->getCurrentUser();
$db = new Database();

// Get statistics
$total_students = $db->query("SELECT COUNT(*) as count FROM users WHERE role='student'")->fetch_assoc()['count'];
$total_courses = $db->query("SELECT COUNT(*) as count FROM courses")->fetch_assoc()['count'];
$total_enrollments = $db->query("SELECT COUNT(*) as count FROM enrollments")->fetch_assoc()['count'];
$total_interactions = $db->query("SELECT COUNT(*) as count FROM interactions")->fetch_assoc()['count'];

// Handle course addition
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_course'])) {
    $title = $_POST['title'];
    $description = $_POST['description'];
    $category_id = $_POST['category_id'];
    $difficulty = $_POST['difficulty'];
    $price = $_POST['price'];
    $duration = $_POST['duration'];
    $instructor = $_POST['instructor'];
    $tags = $_POST['tags'];
    
    $stmt = $db->prepare("
        INSERT INTO courses (title, description, category_id, difficulty_level, price, duration_hours, instructor, tags)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->bind_param("ssissdss", $title, $description, $category_id, $difficulty, $price, $duration, $instructor, $tags);
    
    if ($stmt->execute()) {
        $success = "Course added successfully!";
    } else {
        $error = "Failed to add course.";
    }
}

// Get recent courses
$recent_courses = $db->query("
    SELECT c.*, cat.category_name 
    FROM courses c 
    LEFT JOIN categories cat ON c.category_id = cat.category_id 
    ORDER BY c.created_at DESC 
    LIMIT 10
")->fetch_all(MYSQLI_ASSOC);

// Get categories
$categories = $db->query("SELECT * FROM categories ORDER BY category_name")->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel - E-Learning Platform</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="dashboard-container">
        <?php include 'includes/sidebar.php'; ?>
        
        <main class="main-content">
            <header class="dashboard-header">
                <h1>⚙️ Admin Panel</h1>
                <div class="header-actions">
                    <div class="user-avatar">A</div>
                </div>
            </header>
            
            <?php if (isset($success)): ?>
                <div class="alert alert-success"><?php echo $success; ?></div>
            <?php endif; ?>
            
            <?php if (isset($error)): ?>
                <div class="alert alert-error"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <!-- Statistics -->
            <section class="stats-section">
                <div class="stat-card">
                    <div class="stat-icon">👥</div>
                    <div class="stat-info">
                        <h3><?php echo $total_students; ?></h3>
                        <p>Total Students</p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon">📚</div>
                    <div class="stat-info">
                        <h3><?php echo $total_courses; ?></h3>
                        <p>Total Courses</p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon">✅</div>
                    <div class="stat-info">
                        <h3><?php echo $total_enrollments; ?></h3>
                        <p>Enrollments</p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon">📈</div>
                    <div class="stat-info">
                        <h3><?php echo $total_interactions; ?></h3>
                        <p>Interactions</p>
                    </div>
                </div>
            </section>
            
            <!-- Add Course Form -->
            <section class="admin-section">
                <h2>➕ Add New Course</h2>
                <form method="POST" class="admin-form">
                    <div class="form-row">
                        <div class="form-group">
                            <label>Course Title *</label>
                            <input type="text" name="title" required>
                        </div>
                        <div class="form-group">
                            <label>Instructor *</label>
                            <input type="text" name="instructor" required>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label>Description *</label>
                        <textarea name="description" rows="3" required></textarea>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Category *</label>
                            <select name="category_id" required>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?php echo $cat['category_id']; ?>">
                                        <?php echo htmlspecialchars($cat['category_name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Difficulty *</label>
                            <select name="difficulty" required>
                                <option value="beginner">Beginner</option>
                                <option value="intermediate">Intermediate</option>
                                <option value="advanced">Advanced</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Price ($) *</label>
                            <input type="number" name="price" step="0.01" min="0" required>
                        </div>
                        <div class="form-group">
                            <label>Duration (hours) *</label>
                            <input type="number" name="duration" step="0.5" min="0" required>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label>Tags (comma-separated)</label>
                        <input type="text" name="tags" placeholder="python, programming, web">
                    </div>
                    
                    <button type="submit" name="add_course" class="btn btn-primary">
                        Add Course
                    </button>
                </form>
            </section>
            
            <!-- Recent Courses -->
            <section class="admin-section">
                <h2>📚 Recent Courses</h2>
                <div class="table-responsive">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Title</th>
                                <th>Category</th>
                                <th>Difficulty</th>
                                <th>Price</th>
                                <th>Instructor</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recent_courses as $course): ?>
                                <tr>
                                    <td><?php echo $course['course_id']; ?></td>
                                    <td><?php echo htmlspecialchars($course['title']); ?></td>
                                    <td><?php echo htmlspecialchars($course['category_name']); ?></td>
                                    <td><span class="badge badge-<?php echo $course['difficulty_level']; ?>">
                                        <?php echo ucfirst($course['difficulty_level']); ?>
                                    </span></td>
                                    <td>$<?php echo number_format($course['price'], 2); ?></td>
                                    <td><?php echo htmlspecialchars($course['instructor']); ?></td>
                                    <td>
                                        <a href="course.php?id=<?php echo $course['course_id']; ?>" class="btn btn-small">View</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        </main>
    </div>
    
    <script src="js/script.js"></script>
</body>
</html>
