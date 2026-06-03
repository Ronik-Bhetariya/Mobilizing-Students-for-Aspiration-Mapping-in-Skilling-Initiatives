<?php
session_start();
include('db_connect.php');

// Check if user is logged in and is a mentor
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'mentor') {
    echo "Error: Unauthorized access";
    exit();
}

if ($_SERVER['REQUEST_METHOD'] != 'POST') {
    echo "Error: Invalid request method";
    exit();
}

$user_id = $_SESSION['user_id'];
$assignment_id = $_POST['assignment_id'] ?? '';
$status = $_POST['status'] ?? '';

// Validate input
if (empty($assignment_id) || !is_numeric($assignment_id)) {
    echo "Error: Invalid assignment ID";
    exit();
}

if (!in_array($status, ['accepted', 'rejected'])) {
    echo "Error: Invalid status";
    exit();
}

// Check if assignment belongs to this mentor
$stmt = $conn->prepare("SELECT student_id FROM student_mentor_assignments WHERE id = ? AND mentor_id = ?");
$stmt->bind_param("ii", $assignment_id, $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo "Error: Assignment not found or unauthorized access";
    $stmt->close();
    exit();
}

$assignment = $result->fetch_assoc();
$student_id = $assignment['student_id'];
$stmt->close();

// Update assignment status
$stmt = $conn->prepare("UPDATE student_mentor_assignments SET status = ? WHERE id = ?");
$stmt->bind_param("si", $status, $assignment_id);

if ($stmt->execute()) {
    // If accepted, update student profile with mentor assignment
    if ($status === 'accepted') {
        $update_stmt = $conn->prepare("UPDATE student_profile SET mentor_id = ? WHERE user_id = ?");
        $update_stmt->bind_param("ii", $user_id, $student_id);
        $update_stmt->execute();
        $update_stmt->close();
    }
    
    echo "success: Assignment updated successfully";
} else {
    echo "Error: Failed to update assignment";
}

$stmt->close();
$conn->close();
?>
