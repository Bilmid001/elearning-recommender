-- =========================
-- DATABASE SCHEMA
-- =========================

SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS user_preferences;
DROP TABLE IF EXISTS recommendations;
DROP TABLE IF EXISTS interactions;
DROP TABLE IF EXISTS enrollments;
DROP TABLE IF EXISTS course_materials;
DROP TABLE IF EXISTS courses;
DROP TABLE IF EXISTS categories;
DROP TABLE IF EXISTS users;

SET FOREIGN_KEY_CHECKS = 1;

-- 1. Users Table
CREATE TABLE users (
    user_id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('student', 'admin') DEFAULT 'student',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 2. Categories Table
CREATE TABLE categories (
    category_id INT AUTO_INCREMENT PRIMARY KEY,
    category_name VARCHAR(100) NOT NULL,
    description TEXT
) ENGINE=InnoDB;

-- 3. Courses Table
CREATE TABLE courses (
    course_id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(150) NOT NULL,
    description TEXT,
    category_id INT,
    difficulty_level ENUM('beginner', 'intermediate', 'advanced'),
    price DECIMAL(10,2) DEFAULT 0.00,
    duration_hours DECIMAL(5,2),
    instructor VARCHAR(100),
    tags TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_courses_category
        FOREIGN KEY (category_id) REFERENCES categories(category_id)
        ON DELETE SET NULL
) ENGINE=InnoDB;

-- 4. Course Materials Table
CREATE TABLE course_materials (
    material_id INT AUTO_INCREMENT PRIMARY KEY,
    course_id INT NOT NULL,
    material_type ENUM('video', 'pdf', 'quiz') NOT NULL,
    material_title VARCHAR(150),
    material_url TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_materials_course
        FOREIGN KEY (course_id) REFERENCES courses(course_id)
        ON DELETE CASCADE
) ENGINE=InnoDB;

-- 5. Enrollments Table
CREATE TABLE enrollments (
    enrollment_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    course_id INT NOT NULL,
    progress_percentage DECIMAL(5,2) DEFAULT 0.00,
    enrolled_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_enrollments_user
        FOREIGN KEY (user_id) REFERENCES users(user_id)
        ON DELETE CASCADE,
    CONSTRAINT fk_enrollments_course
        FOREIGN KEY (course_id) REFERENCES courses(course_id)
        ON DELETE CASCADE,
    UNIQUE KEY unique_enrollment (user_id, course_id)
) ENGINE=InnoDB;

-- 6. Interactions Table
CREATE TABLE interactions (
    interaction_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    course_id INT NOT NULL,
    interaction_type ENUM('view', 'click', 'rating', 'complete') NOT NULL,
    rating INT NULL,
    duration_minutes INT,
    interaction_time TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_interactions_user
        FOREIGN KEY (user_id) REFERENCES users(user_id)
        ON DELETE CASCADE,
    CONSTRAINT fk_interactions_course
        FOREIGN KEY (course_id) REFERENCES courses(course_id)
        ON DELETE CASCADE
) ENGINE=InnoDB;

-- 7. Recommendations Table
CREATE TABLE recommendations (
    recommendation_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    course_id INT NOT NULL,
    recommendation_score DECIMAL(5,2),
    algorithm_type ENUM('content', 'collaborative', 'hybrid'),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_recommendations_user
        FOREIGN KEY (user_id) REFERENCES users(user_id)
        ON DELETE CASCADE,
    CONSTRAINT fk_recommendations_course
        FOREIGN KEY (course_id) REFERENCES courses(course_id)
        ON DELETE CASCADE
) ENGINE=InnoDB;

-- 8. User Preferences Table
CREATE TABLE user_preferences (
    preference_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    preferred_category INT,
    preferred_level ENUM('beginner', 'intermediate', 'advanced'),
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_preferences_user
        FOREIGN KEY (user_id) REFERENCES users(user_id)
        ON DELETE CASCADE,
    CONSTRAINT fk_preferences_category
        FOREIGN KEY (preferred_category) REFERENCES categories(category_id)
        ON DELETE SET NULL
) ENGINE=InnoDB;

-- =========================
-- SAMPLE DATA
-- =========================

INSERT INTO categories (category_name, description) VALUES
('Web Development', 'HTML, CSS, JavaScript, React, Node.js'),
('Data Science', 'Python, Statistics, Machine Learning'),
('AI/ML', 'Artificial Intelligence and Machine Learning'),
('Mobile Development', 'Android, iOS, React Native'),
('Database', 'SQL, NoSQL, MongoDB, PostgreSQL'),
('Cloud Computing', 'AWS, Azure, Google Cloud'),
('Cybersecurity', 'Security, Ethical Hacking, Network Security'),
('Business', 'Marketing, Management, Entrepreneurship');
