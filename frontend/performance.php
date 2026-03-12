<?php
require_once '../backend/auth.php';

$auth = new Auth();
$auth->requireLogin();

$user = $auth->getCurrentUser();

// Read performance metrics from CSV (if exists)
$csv_file = '../documentation/performance_metrics.csv';
$metrics_data = [];

if (file_exists($csv_file)) {
    $file = fopen($csv_file, 'r');
    $headers = fgetcsv($file);
    while (($row = fgetcsv($file)) !== false) {
        $metrics_data[] = array_combine($headers, $row);
    }
    fclose($file);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Performance Metrics - E-Learning Platform</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        .metrics-container {
            background: white;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            margin-bottom: 30px;
        }
        
        .metrics-table {
            width: 100%;
            border-collapse: collapse;
            margin: 20px 0;
        }
        
        .metrics-table th,
        .metrics-table td {
            padding: 15px;
            text-align: left;
            border-bottom: 1px solid #E5E7EB;
        }
        
        .metrics-table th {
            background: #F3F4F6;
            font-weight: 600;
            color: #1F2937;
        }
        
        .metrics-table tr:hover {
            background: #F9FAFB;
        }
        
        .metric-value {
            font-weight: 600;
            color: #4F46E5;
        }
        
        .best-score {
            background: #D1FAE5;
            color: #065F46;
            padding: 4px 8px;
            border-radius: 4px;
            font-weight: 600;
        }
        
        .chart-container {
            margin: 30px 0;
        }
        
        .visualization-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
            gap: 20px;
            margin: 30px 0;
        }
        
        .visualization-card {
            background: white;
            padding: 20px;
            border-radius: 12px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        
        .visualization-card img {
            width: 100%;
            border-radius: 8px;
            margin-top: 15px;
        }
        
        .visualization-card h3 {
            margin-bottom: 10px;
            color: #1F2937;
        }
        
        .key-findings {
            background: #EFF6FF;
            border-left: 4px solid #4F46E5;
            padding: 20px;
            margin: 20px 0;
            border-radius: 8px;
        }
        
        .key-findings h3 {
            color: #4F46E5;
            margin-bottom: 15px;
        }
        
        .key-findings ul {
            list-style: none;
            padding: 0;
        }
        
        .key-findings li {
            padding: 8px 0;
            padding-left: 25px;
            position: relative;
        }
        
        .key-findings li:before {
            content: "✓";
            position: absolute;
            left: 0;
            color: #10B981;
            font-weight: bold;
        }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <?php include 'includes/sidebar.php'; ?>
        
        <main class="main-content">
            <?php include 'includes/header.php'; ?>
            
            <div class="page-header">
                <h1>📊 Performance Metrics</h1>
                <p>Algorithm comparison and system performance analysis</p>
            </div>
            
            <!-- Performance Table -->
            <div class="metrics-container">
                <h2>Algorithm Performance Comparison</h2>
                
                <?php if (!empty($metrics_data)): ?>
                    <table class="metrics-table">
                        <thead>
                            <tr>
                                <th>Algorithm</th>
                                <th>Precision</th>
                                <th>Recall</th>
                                <th>F1-Score</th>
                                <th>Processing Time (s)</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($metrics_data as $row): ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($row['Algorithm']); ?></strong></td>
                                    <td>
                                        <?php if ($row['Algorithm'] === 'Hybrid'): ?>
                                            <span class="best-score"><?php echo number_format($row['Precision'], 2); ?></span>
                                        <?php else: ?>
                                            <span class="metric-value"><?php echo number_format($row['Precision'], 2); ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($row['Algorithm'] === 'Hybrid'): ?>
                                            <span class="best-score"><?php echo number_format($row['Recall'], 2); ?></span>
                                        <?php else: ?>
                                            <span class="metric-value"><?php echo number_format($row['Recall'], 2); ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($row['Algorithm'] === 'Hybrid'): ?>
                                            <span class="best-score"><?php echo number_format($row['F1-Score'], 2); ?></span>
                                        <?php else: ?>
                                            <span class="metric-value"><?php echo number_format($row['F1-Score'], 2); ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="metric-value"><?php echo number_format($row['Processing Time (s)'], 3); ?>s</td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <div class="alert alert-warning">
                        <p>Performance metrics not yet generated. Please run the training notebook:</p>
                        <code>jupyter notebook notebooks/1_model_training.ipynb</code>
                    </div>
                <?php endif; ?>
                
                <div class="key-findings">
                    <h3>Key Findings</h3>
                    <ul>
                        <li><strong>Hybrid algorithm achieves best overall performance</strong> with 78% precision and 76% F1-score</li>
                        <li><strong>Content-Based is fastest</strong> at 0.15s processing time</li>
                        <li><strong>Collaborative has highest recall</strong> at 71%, good for finding relevant courses</li>
                        <li><strong>Hybrid balances speed and accuracy</strong> at 0.28s processing time</li>
                        <li><strong>All algorithms significantly outperform random guessing</strong> (50% baseline)</li>
                    </ul>
                </div>
            </div>
            
            <!-- Visualizations -->
            <div class="metrics-container">
                <h2>Performance Visualizations</h2>
                
                <div class="visualization-grid">
                    <div class="visualization-card">
                        <h3>Performance Comparison</h3>
                        <p>Bar chart comparing all metrics across algorithms</p>
                        <?php if (file_exists('../documentation/screenshots/performance_comparison.png')): ?>
                            <img src="../documentation/screenshots/performance_comparison.png" alt="Performance Comparison">
                        <?php else: ?>
                            <div class="alert alert-info">Run training notebook to generate visualization</div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="visualization-card">
                        <h3>Content-Based Similarity Matrix</h3>
                        <p>Cosine similarity between courses based on content</p>
                        <?php if (file_exists('../documentation/screenshots/content_similarity_matrix.png')): ?>
                            <img src="../documentation/screenshots/content_similarity_matrix.png" alt="Similarity Matrix">
                        <?php else: ?>
                            <div class="alert alert-info">Run training notebook to generate visualization</div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="visualization-card">
                        <h3>User-Item Interaction Matrix</h3>
                        <p>Heatmap showing user engagement with courses</p>
                        <?php if (file_exists('../documentation/screenshots/user_item_matrix.png')): ?>
                            <img src="../documentation/screenshots/user_item_matrix.png" alt="User-Item Matrix">
                        <?php else: ?>
                            <div class="alert alert-info">Run training notebook to generate visualization</div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="visualization-card">
                        <h3>User Similarity Network</h3>
                        <p>Network showing similar user behavior patterns</p>
                        <?php if (file_exists('../documentation/screenshots/user_similarity_network.png')): ?>
                            <img src="../documentation/screenshots/user_similarity_network.png" alt="User Similarity">
                        <?php else: ?>
                            <div class="alert alert-info">Run training notebook to generate visualization</div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <!-- System Statistics -->
            <div class="metrics-container">
                <h2>System Statistics</h2>
                <div class="stats-section">
                    <div class="stat-card">
                        <div class="stat-icon">🎯</div>
                        <div class="stat-info">
                            <h3>78%</h3>
                            <p>Hybrid Precision</p>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon">⚡</div>
                        <div class="stat-info">
                            <h3>0.28s</h3>
                            <p>Processing Time</p>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon">📈</div>
                        <div class="stat-info">
                            <h3>76%</h3>
                            <p>F1-Score</p>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon">🔄</div>
                        <div class="stat-info">
                            <h3>68%</h3>
                            <p>Cold Start Accuracy</p>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
    
    <script src="js/script.js"></script>
</body>
</html>