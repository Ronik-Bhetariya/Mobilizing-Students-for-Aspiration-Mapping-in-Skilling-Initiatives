<?php
session_start();
include('db_connect.php');

if (!isset($_SESSION['user_id'])) {
    header("Location: index.html");
    exit();
}

// Get mentor media for display
$mentor_media = [];
if ($_SESSION['role'] == 'student') {
    // Get student's assigned mentor's media
    $stmt = $conn->prepare("
        SELECT mm.*, u.name as mentor_name 
        FROM mentor_media mm 
        JOIN users u ON u.id = mm.mentor_id 
        JOIN student_mentor_assignments sma ON sma.mentor_id = mm.mentor_id 
        WHERE sma.student_id = ? AND sma.status = 'accepted'
        ORDER BY mm.created_at DESC 
        LIMIT 6
    ");
    $stmt->bind_param("i", $_SESSION['user_id']);
    $stmt->execute();
    $mentor_media = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
} else {
    // Get mentor's own media
    $stmt = $conn->prepare("SELECT * FROM mentor_media WHERE mentor_id = ? ORDER BY created_at DESC LIMIT 6");
    $stmt->bind_param("i", $_SESSION['user_id']);
    $stmt->execute();
    $mentor_media = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Welcome - Aspiration Mapping Platform</title>
  <link rel="stylesheet" href="style.css">
  <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>🎯</text></svg>">
</head>
<body>
  <div class="container">
    <header>
      <h1>🎯 Aspiration Mapping</h1>
      <p class="text-center" style="color: #7f8c8d; margin-bottom: 30px;">Your journey to success starts here</p>
    </header>
    
    <main>
      <div class="card">
        <div class="card-header">
          <h2>👋 Welcome back, <?php echo htmlspecialchars($_SESSION['name']); ?>!</h2>
          <p>You are logged in as <span class="user-role"><?php echo ucfirst($_SESSION['role']); ?></span></p>
        </div>
        
        <div class="nav">
          <?php if ($_SESSION['role'] == 'student') { ?>
            <a href="student_dashboard.php">📚 Student Dashboard</a>
            <a href="student_profile_edit.php">✏️ Edit Profile</a>
          <?php } else { ?>
            <a href="mentor_dashboard.php">🎓 Mentor Dashboard</a>
            <a href="mentor_profile_edit.php">✏️ Edit Profile</a>
          <?php } ?>
          <a href="logout.php" class="logout-btn">Logout</a>
        </div>
      </div>

      <?php if (!empty($mentor_media)) { ?>
        <div class="card">
          <div class="card-header">
            <h3><?php echo $_SESSION['role'] == 'student' ? '📚 Learning Resources' : '📸 Your Recent Media'; ?></h3>
            <p><?php echo $_SESSION['role'] == 'student' ? 'Educational content from your mentor' : 'Your latest uploads'; ?></p>
          </div>
          <div class="media-gallery">
            <?php foreach ($mentor_media as $media) { ?>
              <div class="media-item">
                <?php if ($media['file_type'] == 'image') { ?>
                  <img src="<?php echo htmlspecialchars($media['file_path']); ?>" class="media-preview" alt="<?php echo htmlspecialchars($media['title']); ?>">
                <?php } else { ?>
                  <video class="media-preview" controls>
                    <source src="<?php echo htmlspecialchars($media['file_path']); ?>">
                  </video>
                <?php } ?>
                <div class="media-info">
                  <div class="media-title"><?php echo htmlspecialchars($media['title']); ?></div>
                  <?php if ($_SESSION['role'] == 'student' && isset($media['mentor_name'])) { ?>
                    <div class="media-date">By: <?php echo htmlspecialchars($media['mentor_name']); ?></div>
                  <?php } ?>
                  <div class="media-date"><?php echo date('M d, Y', strtotime($media['created_at'])); ?></div>
                </div>
              </div>
            <?php } ?>
          </div>
        </div>
      <?php } ?>
    </main>
  </div>
</body>
</html>
