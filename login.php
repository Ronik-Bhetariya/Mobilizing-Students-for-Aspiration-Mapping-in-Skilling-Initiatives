<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
include('db_connect.php');

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = $_POST['email'];
    $password = $_POST['password'];
    $role = $_POST['role'];

    // Check empty inputs
    if (empty($email) || empty($password) || empty($role)) {
        die("All fields are required.");
    }

    // Use prepared statement for security
    $stmt = $conn->prepare("SELECT * FROM users WHERE email=? AND role=?");
    $stmt->bind_param("ss", $email, $role);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 1) {
        $user = $result->fetch_assoc();
        if (password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['name'] = $user['name'];

            // Redirect based on role
            if ($user['role'] == 'student') {
                header("Location: student_dashboard.php");
            } else {
                header("Location: mentor_dashboard.php");
            }
            exit();
        } else {
            echo "<script>alert('Incorrect password!'); window.location='index.html';</script>";
        }
    } else {
        echo "<script>alert('User not found!'); window.location='index.html';</script>";
    }

    $stmt->close();
    $conn->close();
} else {
    echo "Invalid request method.";
}
?>
