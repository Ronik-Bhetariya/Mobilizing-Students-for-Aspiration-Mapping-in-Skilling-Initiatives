<?php
session_start();
include('db_connect.php');

// Check if user is logged in and is a mentor
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'mentor') {
    header("Location: index.html");
    exit();
}

// Check if form was submitted
if ($_SERVER["REQUEST_METHOD"] != "POST") {
    header("Location: mentor_dashboard.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Validate and sanitize input
$graduation = trim($_POST['graduation'] ?? '');
$experience = trim($_POST['experience'] ?? '');
$details = trim($_POST['details'] ?? '');

// Validation
$errors = [];

if (empty($graduation) || strlen($graduation) < 5) {
    $errors[] = "Educational background must be at least 5 characters long.";
}

if (empty($experience) || strlen($experience) < 5) {
    $errors[] = "Professional experience must be at least 5 characters long.";
}

// If there are validation errors, show them
if (!empty($errors)) {
    $error_message = implode(" ", $errors);
    echo "<script>alert('$error_message'); window.location='mentor_dashboard.php';</script>";
    exit();
}

// Check if profile already exists
$stmt = $conn->prepare("SELECT id FROM mentor_profile WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    echo "<script>alert('Profile already exists!'); window.location='mentor_dashboard.php';</script>";
    $stmt->close();
    $conn->close();
    exit();
}

// Insert mentor profile using prepared statement
$stmt = $conn->prepare("INSERT INTO mentor_profile (user_id, graduation, experience, details) VALUES (?, ?, ?, ?)");
$stmt->bind_param("isss", $user_id, $graduation, $experience, $details);

if ($stmt->execute()) {
    echo "<script>alert('Profile saved successfully!'); window.location='mentor_dashboard.php';</script>";
} else {
    echo "<script>alert('Error saving profile. Please try again.'); window.location='mentor_dashboard.php';</script>";
}

$stmt->close();
$conn->close();
?>
