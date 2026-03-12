<?php
require_once 'database.php';

class RecommenderService {
    private $db;
    
    public function __construct() {
        $this->db = new Database();
    }
    
    /**
     * Get recommendations for a user by calling Python script
     */
    public function getRecommendations($user_id, $algorithm = 'hybrid', $top_n = 10) {
        // Prepare Python script call
        $pythonScript = RECOMMENDER_PATH . '/get_recommendations.py';
        $command = sprintf(
            '%s %s --user_id %d --algorithm %s --top_n %d 2>&1',
            escapeshellcmd(PYTHON_PATH),
            escapeshellarg($pythonScript),
            intval($user_id),
            escapeshellarg($algorithm),
            intval($top_n)
        );
        
        // Execute Python script
        exec($command, $output, $return_code);
        
        if ($return_code !== 0) {
            error_log("Python script error: " . implode("\n", $output));
            return $this->getFallbackRecommendations($user_id, $top_n);
        }
        
        // Parse JSON output
        $json_output = implode('', $output);
        $recommendations = json_decode($json_output, true);
        
        if (!$recommendations) {
            return $this->getFallbackRecommendations($user_id, $top_n);
        }
        
        // Enrich with course details
        return $this->enrichRecommendations($recommendations);
    }
    
    /**
     * Fallback: Get popular courses if Python fails
     */
    private function getFallbackRecommendations($user_id, $top_n) {
        $sql = "
            SELECT c.course_id, c.title, c.description, c.difficulty_level,
                   c.price, c.duration_hours, cat.category_name,
                   0.5 as score, 'popular' as algorithm
            FROM courses c
            LEFT JOIN categories cat ON c.category_id = cat.category_id
            LEFT JOIN enrollments e ON c.course_id = e.course_id
            WHERE c.course_id NOT IN (
                SELECT course_id FROM enrollments WHERE user_id = ?
            )
            GROUP BY c.course_id
            ORDER BY COUNT(e.enrollment_id) DESC, c.created_at DESC
            LIMIT ?
        ";
        
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param("ii", $user_id, $top_n);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $recommendations = [];
        while ($row = $result->fetch_assoc()) {
            $recommendations[] = $row;
        }
        
        return $recommendations;
    }
    
    /**
     * Add course details to recommendations
     */
    private function enrichRecommendations($recommendations) {
        if (empty($recommendations)) {
            return [];
        }
        
        $course_ids = array_column($recommendations, 'course_id');
        $placeholders = implode(',', array_fill(0, count($course_ids), '?'));
        
        $sql = "
            SELECT c.*, cat.category_name
            FROM courses c
            LEFT JOIN categories cat ON c.category_id = cat.category_id
            WHERE c.course_id IN ($placeholders)
        ";
        
        $stmt = $this->db->prepare($sql);
        $types = str_repeat('i', count($course_ids));
        $stmt->bind_param($types, ...$course_ids);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $courses = [];
        while ($row = $result->fetch_assoc()) {
            $courses[$row['course_id']] = $row;
        }
        
        // Merge recommendations with course details
        $enriched = [];
        foreach ($recommendations as $rec) {
            if (isset($courses[$rec['course_id']])) {
                $enriched[] = array_merge($courses[$rec['course_id']], [
                    'score' => $rec['score'],
                    'algorithm' => $rec['algorithm']
                ]);
            }
        }
        
        return $enriched;
    }
    
    /**
     * Log interaction
     */
    public function logInteraction($user_id, $course_id, $type, $rating = null, $duration = null) {
        $sql = "
            INSERT INTO interactions (user_id, course_id, interaction_type, rating, duration_minutes)
            VALUES (?, ?, ?, ?, ?)
        ";
        
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param("iisii", $user_id, $course_id, $type, $rating, $duration);
        return $stmt->execute();
    }
    
    /**
     * Save recommendations to database
     */
    public function saveRecommendations($user_id, $recommendations, $algorithm) {
        // Clear old recommendations
        $stmt = $this->db->prepare("DELETE FROM recommendations WHERE user_id = ? AND algorithm_type = ?");
        $stmt->bind_param("is", $user_id, $algorithm);
        $stmt->execute();
        
        // Insert new recommendations
        $sql = "
            INSERT INTO recommendations (user_id, course_id, recommendation_score, algorithm_type)
            VALUES (?, ?, ?, ?)
        ";
        
        $stmt = $this->db->prepare($sql);
        foreach ($recommendations as $rec) {
            $stmt->bind_param("iids", $user_id, $rec['course_id'], $rec['score'], $algorithm);
            $stmt->execute();
        }
        
        return true;
    }
}
?>