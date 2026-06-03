<?php
$servername = "localhost";
$username = "root";   // default in XAMPP
$password = "";       // leave blank unless changed
$dbname = "aspiration_db";

// Create connection
$conn = new mysqli($servername, $username, $password);

// Check connection
if ($conn->connect_error) {
    die("Database connection failed: " . $conn->connect_error);
}

// Create database if it doesn't exist
$sql = "CREATE DATABASE IF NOT EXISTS $dbname";
if ($conn->query($sql) === TRUE) {
    // Select the database
    $conn->select_db($dbname);
    
    // Create tables if they don't exist
    $create_users_table = "
    CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL,
        email VARCHAR(100) UNIQUE NOT NULL,
        password VARCHAR(255) NOT NULL,
        role ENUM('student','mentor') NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )";
    
    $create_student_profile_table = "
    CREATE TABLE IF NOT EXISTS student_profile (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        gender VARCHAR(20),
        dob DATE,
        skill VARCHAR(255),
        address TEXT,
        current_course VARCHAR(255),
        personal_details TEXT,
        mentor_id INT DEFAULT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    )";
    
    $create_mentor_profile_table = "
    CREATE TABLE IF NOT EXISTS mentor_profile (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        graduation VARCHAR(255),
        experience VARCHAR(255),
        details TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    )";
    
    $create_mentor_media_table = "
    CREATE TABLE IF NOT EXISTS mentor_media (
        id INT AUTO_INCREMENT PRIMARY KEY,
        mentor_id INT NOT NULL,
        title VARCHAR(255) NOT NULL,
        description TEXT,
        file_path VARCHAR(500) NOT NULL,
        file_type ENUM('image', 'video') NOT NULL,
        file_size INT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (mentor_id) REFERENCES users(id) ON DELETE CASCADE
    )";
    
    $create_student_mentor_table = "
    CREATE TABLE IF NOT EXISTS student_mentor_assignments (
        id INT AUTO_INCREMENT PRIMARY KEY,
        student_id INT NOT NULL,
        mentor_id INT NOT NULL,
        assigned_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        status ENUM('pending', 'accepted', 'completed') DEFAULT 'pending',
        FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (mentor_id) REFERENCES users(id) ON DELETE CASCADE,
        UNIQUE KEY unique_assignment (student_id, mentor_id)
    )";
    
    $create_mcq_assignments_table = "
    CREATE TABLE IF NOT EXISTS mcq_assignments (
        id INT AUTO_INCREMENT PRIMARY KEY,
        mentor_id INT NOT NULL,
        title VARCHAR(255) NOT NULL,
        description TEXT,
        total_questions INT NOT NULL,
        time_limit INT DEFAULT 0,
        status ENUM('draft', 'active', 'closed') DEFAULT 'draft',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (mentor_id) REFERENCES users(id) ON DELETE CASCADE
    )";
    
    $create_mcq_questions_table = "
    CREATE TABLE IF NOT EXISTS mcq_questions (
        id INT AUTO_INCREMENT PRIMARY KEY,
        assignment_id INT NOT NULL,
        question_text TEXT NOT NULL,
        option_a VARCHAR(500) NOT NULL,
        option_b VARCHAR(500) NOT NULL,
        option_c VARCHAR(500) NOT NULL,
        option_d VARCHAR(500) NOT NULL,
        correct_answer ENUM('a', 'b', 'c', 'd') NOT NULL,
        points INT DEFAULT 1,
        question_order INT DEFAULT 0,
        FOREIGN KEY (assignment_id) REFERENCES mcq_assignments(id) ON DELETE CASCADE
    )";
    
    $create_student_responses_table = "
    CREATE TABLE IF NOT EXISTS student_responses (
        id INT AUTO_INCREMENT PRIMARY KEY,
        assignment_id INT NOT NULL,
        student_id INT NOT NULL,
        question_id INT NOT NULL,
        selected_answer ENUM('a', 'b', 'c', 'd') NOT NULL,
        is_correct BOOLEAN DEFAULT FALSE,
        submitted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (assignment_id) REFERENCES mcq_assignments(id) ON DELETE CASCADE,
        FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (question_id) REFERENCES mcq_questions(id) ON DELETE CASCADE,
        UNIQUE KEY unique_response (student_id, question_id)
    )";
    
    $create_assignment_results_table = "
    CREATE TABLE IF NOT EXISTS assignment_results (
        id INT AUTO_INCREMENT PRIMARY KEY,
        assignment_id INT NOT NULL,
        student_id INT NOT NULL,
        total_questions INT NOT NULL,
        correct_answers INT NOT NULL,
        score DECIMAL(5,2) NOT NULL,
        percentage DECIMAL(5,2) NOT NULL,
        time_taken INT DEFAULT 0,
        started_at TIMESTAMP,
        completed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (assignment_id) REFERENCES mcq_assignments(id) ON DELETE CASCADE,
        FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE,
        UNIQUE KEY unique_result (student_id, assignment_id)
    )";
    
    // Execute table creation queries
    $conn->query($create_users_table);
    $conn->query($create_student_profile_table);
    $conn->query($create_mentor_profile_table);
    $conn->query($create_mentor_media_table);
    $conn->query($create_student_mentor_table);
    $conn->query($create_mcq_assignments_table);
    $conn->query($create_mcq_questions_table);
    $conn->query($create_student_responses_table);
    $conn->query($create_assignment_results_table);
    
} else {
    die("Error creating database: " . $conn->error);
}
?>
