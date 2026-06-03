<?php
session_start();
include('db_connect.php');

// Check if form was submitted
if ($_SERVER["REQUEST_METHOD"] != "POST") {
    header("Location: register.html");
    exit();
}

// Validate and sanitize input
$name = trim($_POST['name'] ?? '');
$email = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';
$role = $_POST['role'] ?? '';

// Validation
$errors = [];

if (empty($name) || strlen($name) < 2) {
    $errors[] = "Name must be at least 2 characters long.";
}

if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors[] = "Please enter a valid email address.";
}

if (empty($password) || strlen($password) < 6) {
    $errors[] = "Password must be at least 6 characters long.";
}

if (!in_array($role, ['student', 'mentor'])) {
    $errors[] = "Please select a valid role.";
}

// If there are validation errors, show them
if (!empty($errors)) {
    $error_message = implode(" ", $errors);
    echo "<script>alert('$error_message'); window.location='register.html';</script>";
    exit();
}

// Check if email already exists
$stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    echo "<script>alert('Error: Email already exists!'); window.location='register.html';</script>";
    $stmt->close();
    $conn->close();
    exit();
}

// Hash password
$hashed_password = password_hash($password, PASSWORD_BCRYPT);

// Insert new user using prepared statement
$stmt = $conn->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)");
$stmt->bind_param("ssss", $name, $email, $hashed_password, $role);

if ($stmt->execute()) {
    echo "<script>alert('Registration successful! Please login.'); window.location='index.html';</script>";
} else {
    echo "<script>alert('Registration failed. Please try again.'); window.location='register.html';</script>";
}

$stmt->close();
$conn->close();
?>
