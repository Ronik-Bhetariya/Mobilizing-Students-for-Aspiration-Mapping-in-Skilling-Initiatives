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
$time_limit = (int)($_POST['time_limit'] ?? 0);
$action = $_POST['action'] ?? '';

// Validate input
if (empty($title)) {
    echo "<script>alert('Error: Assignment title is required.'); window.location='mentor_dashboard.php';</script>";
    exit();
}

if (!in_array($action, ['save_draft', 'publish'])) {
    echo "<script>alert('Error: Invalid action.'); window.location='mentor_dashboard.php';</script>";
    exit();
}

$questions = $_POST['questions'] ?? [];
if (empty($questions)) {
    echo "<script>alert('Error: At least one question is required.'); window.location='mentor_dashboard.php';</script>";
    exit();
}

// Validate questions
foreach ($questions as $q) {
    if (empty($q['text']) || empty($q['options']['a']) || empty($q['options']['b']) || 
        empty($q['options']['c']) || empty($q['options']['d']) || empty($q['correct'])) {
        echo "<script>alert('Error: All question fields must be filled.'); window.location='mentor_dashboard.php';</script>";
        exit();
    }
}

$status = ($action === 'publish') ? 'active' : 'draft';

try {
    $conn->begin_transaction();
    
    // Insert assignment
    $stmt = $conn->prepare("INSERT INTO mcq_assignments (mentor_id, title, description, total_questions, time_limit, status) VALUES (?, ?, ?, ?, ?, ?)");
    $total_questions = count($questions);
    $stmt->bind_param("issiis", $user_id, $title, $description, $total_questions, $time_limit, $status);
    $stmt->execute();
    $assignment_id = $conn->insert_id;
    $stmt->close();
    
    // Insert questions
    $question_order = 0;
    foreach ($questions as $q) {
        $question_order++;
        $stmt = $conn->prepare("INSERT INTO mcq_questions (assignment_id, question_text, option_a, option_b, option_c, option_d, correct_answer, question_order) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("issssssi", $assignment_id, $q['text'], $q['options']['a'], $q['options']['b'], $q['options']['c'], $q['options']['d'], $q['correct'], $question_order);
        $stmt->execute();
        $stmt->close();
    }
    
    $conn->commit();
    
    if ($action === 'publish') {
        echo "<script>alert('Assignment published successfully! Students can now take the assignment.'); window.location='mentor_dashboard.php';</script>";
    } else {
        echo "<script>alert('Assignment saved as draft successfully!'); window.location='mentor_dashboard.php';</script>";
    }
    
} catch (Exception $e) {
    $conn->rollback();
    echo "<script>alert('Error creating assignment: " . $e->getMessage() . "'); window.location='mentor_dashboard.php';</script>";
}

$conn->close();
?>
