<?php
// Database Configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'bilmid');
define('DB_PASS', 'bilmid12345');
define('DB_NAME', 'elearning_db');

// Python executable path
define('PYTHON_PATH', 'C:\Users\IBRAHIM IBNAFX\AppData\Local\Programs\Python\Python312\python.exe');

// Base paths
define('BASE_PATH', dirname(__DIR__));
define('MODEL_PATH', BASE_PATH . '/models');
define('RECOMMENDER_PATH', BASE_PATH . '/recommender');

// Session configuration
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
ini_set('session.cookie_secure', 0);

session_start();
?>
