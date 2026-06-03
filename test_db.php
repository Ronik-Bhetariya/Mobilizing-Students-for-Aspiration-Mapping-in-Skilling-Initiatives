<?php
// Test database connection and setup
include('db_connect.php');

echo "<!DOCTYPE html>
<html lang='en'>
<head>
    <meta charset='UTF-8'>
    <meta name='viewport' content='width=device-width, initial-scale=1.0'>
    <title>Database Test - Aspiration Mapping</title>
    <link rel='stylesheet' href='style.css'>
</head>
<body>
    <div class='container'>
        <h1>🎯 Database Connection Test</h1>
        <div class='card'>";

// Test database connection
if ($conn) {
    echo "<div class='success-message'>
            <h3>✅ Database Connection Successful!</h3>
            <p>Database: aspiration_db</p>
            <p>Server: " . $conn->server_info . "</p>
            <p>Client: " . $conn->client_info . "</p>
          </div>";
    
    // Test table creation
    $tables = ['users', 'student_profile', 'mentor_profile'];
    $all_tables_exist = true;
    
    foreach ($tables as $table) {
        $result = $conn->query("SHOW TABLES LIKE '$table'");
        if ($result->num_rows == 0) {
            $all_tables_exist = false;
            break;
        }
    }
    
    if ($all_tables_exist) {
        echo "<div class='success-message'>
                <h3>✅ All Tables Created Successfully!</h3>
                <p>Tables: " . implode(', ', $tables) . "</p>
              </div>";
    } else {
        echo "<div class='alert-error'>
                <h3>❌ Some Tables Missing</h3>
                <p>Please check the database setup.</p>
              </div>";
    }
    
    // Test user count
    $result = $conn->query("SELECT COUNT(*) as count FROM users");
    $user_count = $result->fetch_assoc()['count'];
    
    echo "<div class='profile-info'>
            <h3>📊 Database Statistics</h3>
            <p><strong>Total Users:</strong> $user_count</p>
          </div>";
    
} else {
    echo "<div class='alert-error'>
            <h3>❌ Database Connection Failed!</h3>
            <p>Please check your XAMPP MySQL service.</p>
          </div>";
}

echo "</div>
        <div class='nav'>
            <a href='index.html'>🏠 Go to Login</a>
            <a href='register.html'>📝 Register</a>
        </div>
    </div>
</body>
</html>";

$conn->close();
?>
