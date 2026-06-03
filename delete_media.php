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
$media_id = $_POST['media_id'] ?? '';

// Validate media ID
if (empty($media_id) || !is_numeric($media_id)) {
    echo "Error: Invalid media ID";
    exit();
}

// Check if media belongs to this mentor
$stmt = $conn->prepare("SELECT file_path FROM mentor_media WHERE id = ? AND mentor_id = ?");
$stmt->bind_param("ii", $media_id, $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo "Error: Media not found or unauthorized access";
    $stmt->close();
    exit();
}

$media = $result->fetch_assoc();
$file_path = $media['file_path'];
$stmt->close();

// Delete media record from database
$stmt = $conn->prepare("DELETE FROM mentor_media WHERE id = ? AND mentor_id = ?");
$stmt->bind_param("ii", $media_id, $user_id);

if ($stmt->execute()) {
    // Delete physical file if it exists
    if (file_exists($file_path)) {
        unlink($file_path);
    }
    echo "success: Media deleted successfully";
} else {
    echo "Error: Failed to delete media";
}

$stmt->close();
$conn->close();
?>
