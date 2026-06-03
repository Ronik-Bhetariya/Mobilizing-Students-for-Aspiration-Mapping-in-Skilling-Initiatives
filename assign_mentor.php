<?php
session_start();
include('db_connect.php');

// Check if user is logged in and is a student
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'student') {
    echo "Error: Unauthorized access";
    exit();
}

if ($_SERVER['REQUEST_METHOD'] != 'POST') {
    echo "Error: Invalid request method";
    exit();
}

$user_id = $_SESSION['user_id'];
$mentor_id = $_POST['mentor_id'] ?? '';

// Validate mentor ID
if (empty($mentor_id) || !is_numeric($mentor_id)) {
    echo "Error: Invalid mentor ID";
    exit();
}

// Check if mentor exists
$stmt = $conn->prepare("SELECT id FROM users WHERE id = ? AND role = 'mentor'");
$stmt->bind_param("i", $mentor_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo "Error: Mentor not found";
    $stmt->close();
    exit();
}
$stmt->close();

// Check if student already has a mentor assignment
$stmt = $conn->prepare("SELECT id FROM student_mentor_assignments WHERE student_id = ? AND status IN ('pending', 'accepted')");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    echo "Error: You already have a mentor assigned";
    $stmt->close();
    exit();
}
$stmt->close();

// Assign mentor to student
$stmt = $conn->prepare("INSERT INTO student_mentor_assignments (student_id, mentor_id, status) VALUES (?, ?, 'pending')");
$stmt->bind_param("ii", $user_id, $mentor_id);

if ($stmt->execute()) {
    // Update student profile with mentor assignment
    $update_stmt = $conn->prepare("UPDATE student_profile SET mentor_id = ? WHERE user_id = ?");
    $update_stmt->bind_param("ii", $mentor_id, $user_id);
    $update_stmt->execute();
    $update_stmt->close();
    
    echo "success: Mentor assigned successfully";
} else {
    echo "Error: Failed to assign mentor";
}

$stmt->close();
$conn->close();
?>
