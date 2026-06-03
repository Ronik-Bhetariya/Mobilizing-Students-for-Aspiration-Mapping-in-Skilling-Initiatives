<?php
session_start();
include('db_connect.php');

// Check if user is logged in and is a student
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'student') {
    header("Location: index.html");
    exit();
}

// Check if form was submitted
if ($_SERVER["REQUEST_METHOD"] != "POST") {
    header("Location: student_dashboard.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Validate and sanitize input
$gender = trim($_POST['gender'] ?? '');
$dob = trim($_POST['dob'] ?? '');
$skill = trim($_POST['skill'] ?? '');
$address = trim($_POST['address'] ?? '');
$current_course = trim($_POST['current_course'] ?? '');
$personal_details = trim($_POST['personal_details'] ?? '');

// Validation
$errors = [];

if (empty($gender) || !in_array($gender, ['Male', 'Female', 'Other'])) {
    $errors[] = "Please select a valid gender.";
}

if (empty($dob)) {
    $errors[] = "Date of birth is required.";
} else {
    // Validate date format
    $date = DateTime::createFromFormat('Y-m-d', $dob);
    if (!$date || $date->format('Y-m-d') !== $dob) {
        $errors[] = "Please enter a valid date of birth.";
    }
}

if (empty($skill) || strlen($skill) < 2) {
    $errors[] = "Skill must be at least 2 characters long.";
}

if (empty($address) || strlen($address) < 10) {
    $errors[] = "Address must be at least 10 characters long.";
}

if (empty($current_course) || strlen($current_course) < 2) {
    $errors[] = "Current course must be at least 2 characters long.";
}

// If there are validation errors, show them
if (!empty($errors)) {
    $error_message = implode(" ", $errors);
    echo "<script>alert('$error_message'); window.location='student_dashboard.php';</script>";
    exit();
}

// Check if profile already exists
$stmt = $conn->prepare("SELECT id FROM student_profile WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    echo "<script>alert('Profile already exists!'); window.location='student_dashboard.php';</script>";
    $stmt->close();
    $conn->close();
    exit();
}

// Insert student profile using prepared statement
$stmt = $conn->prepare("INSERT INTO student_profile (user_id, gender, dob, skill, address, current_course, personal_details) VALUES (?, ?, ?, ?, ?, ?, ?)");
$stmt->bind_param("issssss", $user_id, $gender, $dob, $skill, $address, $current_course, $personal_details);

if ($stmt->execute()) {
    echo "<script>alert('Profile saved successfully!'); window.location='student_dashboard.php';</script>";
} else {
    echo "<script>alert('Error saving profile. Please try again.'); window.location='student_dashboard.php';</script>";
}

$stmt->close();
$conn->close();
?>
