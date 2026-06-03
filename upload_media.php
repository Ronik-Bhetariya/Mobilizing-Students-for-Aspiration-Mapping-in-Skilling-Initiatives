<?php
session_start();
include('db_connect.php');

// Check if user is logged in and is a mentor
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'mentor') {
    echo "<script>alert('Error: Unauthorized access.'); window.location='index.html';</script>";
    exit();
}

if ($_SERVER['REQUEST_METHOD'] != 'POST') {
    echo "<script>alert('Error: Invalid request method.'); window.location='mentor_dashboard.php';</script>";
    exit();
}

$user_id = $_SESSION['user_id'];
$title = trim($_POST['title'] ?? '');
$description = trim($_POST['description'] ?? '');

// Validate input
if (empty($title)) {
    echo "<script>alert('Error: Title is required.'); window.location='mentor_dashboard.php';</script>";
    exit();
}

// Create upload directory if it doesn't exist
$upload_dir = "uploads/mentor_media/";
if (!file_exists($upload_dir)) {
    mkdir($upload_dir, 0777, true);
}

// Validate file upload
$allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'video/mp4', 'video/mov', 'video/avi'];
$tmp_name = $_FILES['media_file']['tmp_name'] ?? '';

if (empty($tmp_name)) {
    echo "<script>alert('Error: Please select a file to upload.'); window.location='mentor_dashboard.php';</script>";
    exit();
}

$file_type = $_FILES['media_file']['type'];
$file_size = $_FILES['media_file']['size'];

if (!in_array($file_type, $allowed_types)) {
    echo "<script>alert('Error: Only images and videos are allowed.'); window.location='mentor_dashboard.php';</script>";
    exit();
}

// Validate file size (max 10MB)
if ($file_size > 10 * 1024 * 1024) {
    echo "<script>alert('Error: File size must be less than 10MB.'); window.location='mentor_dashboard.php';</script>";
    exit();
}

// Generate unique filename
$original_name = $_FILES['media_file']['name'];
$extension = pathinfo($original_name, PATHINFO_EXTENSION);
$unique_name = uniqid() . '_' . time() . '.' . $extension;
$file_path = $upload_dir . $unique_name;

// Move uploaded file
if (move_uploaded_file($tmp_name, $file_path)) {
    // Determine file type
    $file_type_db = strpos($file_type, 'image/') === 0 ? 'image' : 'video';
    
    // Insert media record into database
    $stmt = $conn->prepare("INSERT INTO mentor_media (mentor_id, title, description, file_id, file_size) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("issssi", $user_id, $title, $description, $file_path, $file_type_db, $file_size);
    
    if ($stmt->execute()) {
        echo "<script>alert('Content uploaded successfully!'); window.location='mentor_dashboard.php';</script>";
    } else {
        echo "<script>alert('Error: Failed to save media record.'); window.location='mentor_dashboard.php';</script>";
        unlink($file_path); // Remove uploaded file if database insert fails
    }
    $stmt->close();
} else {
    echo "<script>alert('Error! Failed to upload file.'); window.location='mentor_dashboard.php';</script>";
}

$conn->close();
?>
