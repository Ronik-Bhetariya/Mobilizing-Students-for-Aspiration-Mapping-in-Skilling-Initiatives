<?php
session_start();
include('db_connect.php');
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'student') {
  header("Location: index.html");
  exit();
}

$user_id = $_SESSION['user_id'];

// Get student profile using prepared statement
$stmt = $conn->prepare("SELECT * FROM student_profile WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$profile = $result->fetch_assoc();
$stmt->close();

// Get available mentors
$mentors_query = "SELECT u.*, mp.graduation, mp.experience FROM users u 
                  JOIN mentor_profile mp ON u.id = mp.user_id 
                  WHERE u.role = 'mentor'";
$mentors_result = $conn->query($mentors_query);
$mentors = $mentors_result->fetch_all(MYSQLI_ASSOC);

// Check if student has selected a mentor
$assigned_mentor = null;
$assignment_status = null;
$assignment_stmt = $conn->prepare("SELECT mentor_id, status FROM student_mentor_assignments WHERE student_id = ?");
$assignment_stmt->bind_param("i", $user_id);
$assignment_stmt->execute();
$assignment_result = $assignment_stmt->get_result();
if ($assignment_result->num_rows > 0) {
    $assignment = $assignment_result->fetch_assoc();
    $assigned_mentor = $assignment['mentor_id'];
    $assignment_status = $assignment['status'];
}
$assignment_stmt->close();

// Get available assignments from student's mentor
$available_assignments = [];
if ($assigned_mentor && $assignment_status === 'accepted') {
    $assignments_stmt = $conn->prepare("
        SELECT ma.*, u.name as mentor_name,
               CASE WHEN ar.id IS NOT NULL THEN 'completed' ELSE 'available' END as student_status
        FROM mcq_assignments ma 
        JOIN users u ON u.id = ma.mentor_id 
        LEFT JOIN assignment_results ar ON ma.id = ar.assignment_id AND ar.student_id = ?
        WHERE ma.mentor_id = ? AND ma.status = 'active'
        ORDER BY ma.created_at DESC
    ");
    $assignments_stmt->bind_param("ii", $user_id, $assigned_mentor);
    $assignments_stmt->execute();
    $available_assignments = $assignments_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $assignments_stmt->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Student Dashboard - Aspiration Mapping</title>
  <link rel="stylesheet" href="style.css">
  <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>🎯</text></svg>">
</head>
<body>
<button class="menu-toggle">☰</button>
<div class="menu-overlay"></div>

<nav class="slide-menu">
  <ul class="menu-nav">
    <li><a href="#profile">👤 My Profile</a></li>
    <li><a href="#assignments">📋 Take Assignments</a></li>
    <li><a href="#progress">📈 Progress</a></li>
    <li><a href="#mentors">🎓 Select Mentor</a></li>
    <li><a href="#about">ℹ️ About Us</a></li>
    <li class="logout-menu"><a href="logout.php">🚪 Logout</a></li>
  </ul>
</nav>

<div class="container dashboard-content">
  <header class="dashboard-header">
    <div class="user-info">
      <h2>👋 Welcome, <?php echo htmlspecialchars($_SESSION['name']); ?>!</h2>
      <span class="user-role">Student</span>
    </div>
  </header>

  <main>
    <section id="profile">
    <?php if (!$profile) { ?>
      <div class="card">
        <div class="card-header">
          <h3>📝 Complete Your Profile</h3>
          <p>Help us understand your background and aspirations</p>
        </div>
        <form action="student_profile_save.php" method="POST">
          <div class="form-group">
            <label for="gender">Gender</label>
            <select id="gender" name="gender" required>
              <option value="">Select your gender</option>
              <option value="Male">Male</option>
              <option value="Female">Female</option>
              <option value="Other">Other</option>
            </select>
          </div>

          <div class="form-group">
            <label for="dob">Date of Birth</label>
            <input type="date" id="dob" name="dob" required>
          </div>

          <div class="form-group">
            <label for="skill">Primary Skill/Interest</label>
            <input type="text" id="skill" name="skill" required placeholder="e.g., Web Development, Data Science, Design">
          </div>

          <div class="form-group">
            <label for="address">Address</label>
            <textarea id="address" name="address" required placeholder="Enter your complete address"></textarea>
          </div>

          <div class="form-group">
            <label for="current_course">Current Course/Program</label>
            <input type="text" id="current_course" name="current_course" required placeholder="e.g., Computer Science, MBA, etc.">
          </div>

          <div class="form-group">
            <label for="personal_details" placeholder="Share your goals, interests, and what you hope to achieve">Tell us about yourself</label>
            <textarea id="personal_details" name="personal_details"></textarea>
          </div>

          <button type="submit" class="btn">Save Profile</button>
        </form>
      </div>
    <?php } else { ?>
      <div class="card">
        <div class="card-footer">
          <h3>👤 Your Profile</h3>
          <p>Your personal information and academic details</p>
        </div>
        <div class="profile-info">
          <p><strong>Gender:</strong> <?php echo htmlspecialchars($profile['gender']); ?></p>
          <p><strong>Date of Birth:</strong> <?php echo htmlspecialchars($profile['dob']); ?></p>
          <p><strong>Primary Skill:</strong> <?php echo htmlspecialchars($profile['skill']); ?></p>


</p>
          <p><strong>Address:</strong> <?php echo htmlspecialchars($profile['address']); ?></p>
          <p><strong>Current Course:</strong> <?php echo htmlspecialchars($profile['current_course']); ?></p>
          <?php if (!empty($profile['personal_details'])) { ?>
            <p><strong>About Me:</strong> <?php echo htmlspecialchars($profile['personal_details']); ?></p>
          <?php } ?>
        </div>
        <div class="nav">
          <a href="student_profile_edit.php">✏️ Edit Profile</a>
          <a href="home.php">🏠 Home</a>
        </div>
      </div>
    <?php } ?>
    </section>

    <section id="assignments">
      <div class="card">
        <div class="card-header">
          <h3>📋 Available Assignments</h3>
          <p>Take MCQ assignments from your mentor</p>
        </div>
        
        <?php if (!$assigned_mentor || $assignment_status != 'accepted') { ?>
          <div class="profile-info">
            <p style="text-align: center; color: #7f8c8d; padding: 20px;">
              You need to have an assigned mentor to access assignments. 
              Go to "Select Mentor" section to choose one!
            </p>
          </div>
        <?php } elseif (empty($available_assignments)) { ?>
          <div class="profile-info">
            <p style="text-align: center; color: #7f8c8d; padding: 20px;">
              No assignments available from your mentor yet. Check back later!
            </p>
          </div>
        <?php } else { ?>
          <div class="assignment-list">
            <?php foreach ($available_assignments as $assignment) { ?>
              <div class="assignment-card">
                <div class="assignment-title"><?php echo htmlspecialchars($assignment['title']); ?></div>
                <div class="assignment-meta">
                  <p><strong>Mentor:</strong> <?php echo htmlspecialchars($assignment['mentor_name']); ?></p>
                  <p><strong>Questions:</strong> <?php echo $assignment['total_questions']; ?></p>
                  <?php if ($assignment['time_limit'] > 0) { ?>
                    <p><strong>Time Limit:</strong> <?php echo $assignment['time_limit']; ?> minutes</p>
                  <?php } else { ?>
                    <p><strong>Time Limit:</strong> No limit</p>
                  <?php } ?>
                  <p><strong>Created:</strong> <?php echo date('M d, Y', strtotime($assignment['created_at'])); ?></p>
                  <p><strong>Status:</strong> 
                    <span class="assignment-status status-<?php echo $assignment['student_status']; ?>">
                      <?php echo ucfirst($assignment['student_status']); ?>
                    </span>
                  </p>
                </div>
                
                <?php if ($assignment['student_status'] === 'available') { ?>
                  <button onclick="takeAssignment(<?php echo $assignment['id']; ?>)" class="start-assignment-btn">
                    🚀 Start Assignment
                  </button>
                <?php } else { ?>
                  <button onclick="viewResult(<?php echo $assignment['id']; ?>)" class="btn" style="background: #27ae60;">
                    📊 View Result
                  </button>
                <?php } ?>
                
                <?php if (!empty($assignment['description'])) { ?>
                  <details style="margin-top: 15px;">
                    <summary style="cursor: pointer; color: #667eea; font-weight: 600;">📖 View Description</summary>
                    <div style="padding: 15px; margin-top: 10px; background: #f8f9fa; border-radius: 8px;">
                      <?php echo htmlspecialchars($assignment['description']); ?>
                    </div>
                  </details>
                <?php } ?>
              </div>
            <?php } ?>
          </div>
        <?php } ?>
      </div>
    </section>

    <section id="progress">
      <div class="progress-section">
        <h3>📈 Your Academic Progress</h3>
        <div class="progress-item">
          <span>Profile Completion</span>
          <div class="progress-bar">
            <div class="progress-fill" data-width="<?php echo $profile ? '100' : '20'; ?>"></div>
          </div>
        </div>
        <div class="progress-item">
          <span>Mentor Assignment</span>
          <div class="progress-bar">
            <div class="progress-fill" data-width="<?php echo $assigned_mentor ? '100' : '30'; ?>"></div>
          </div>
        </div>
        <div class="progress-item">
          <span>Learning Goals</span>
          <div class="progress-bar">
            <div class="progress-fill" data-width="<?php echo $assigned_mentor ? '75' : '40'; ?>"></div>
          </div>
        </div>
      </div>
    </section>

    <section id="mentors">
      <div class="card">
        <div class="card-header">
          <h3>🎓 Select Your Mentor</h3>
          <p>Choose a mentor who can guide you in your learning journey</p>
        </div>
        <?php if (!empty($mentors)) { ?>
          <div class="mentor-grid">
            <?php foreach ($mentors as $mentor) { ?>
              <div class="mentor-card <?php echo ($assigned_mentor == $mentor['id']) ? 'selected' : ''; ?>">
                <div class="mentor-header">
                  <div class="mentor-avatar"><?php echo strtoupper(substr($mentor['name'], 0, 1)); ?></div>
                  <div>
                    <div class="mentor-name"><?php echo htmlspecialchars($mentor['name']); ?></div>
                    <div class="mentor-specialization">Technical Mentor</div>
                  </div>
                </div>
                <div class="mentor-details">
                  <p><strong>Education:</strong> <?php echo htmlspecialchars($mentor['graduation']); ?></p>
                  <p><strong>Experience:</strong> <?php echo htmlspecialchars($mentor['experience']); ?></p>
                </div>
                <button class="select-mentor-btn <?php echo ($assigned_mentor == $mentor['id']) ? 'selected' : ''; ?>" 
                        data-mentor-id="<?php echo $mentor['id']; ?>" 
                        onclick="assignMentor(<?php echo $mentor['id']; ?>)">
                  <?php echo ($assigned_mentor == $mentor['id']) ? 'Selected ✓' : 'Select Mentor'; ?>
                </button>
              </div>
            <?php } ?>
          </div>
        <?php } else { ?>
          <p class="text-center">No mentors available at the moment.</p>
        <?php } ?>
      </div>
    </section>

    <section id="about">
      <div class="about-section">
        <h2>🎯 About Aspiration Mapping</h2>
        <p>Your learning journey starts here. Connect with experienced mentors who can guide you towards achieving your academic and career goals.</p>
        
        <div class="feature-list">
          <div class="feature-item">
            <span class="feature-icon">🎓</span>
            <h4>Expert Mentors</h4>
            <p>Learn from industry professionals and experienced educators</p>
          </div>
          <div class="feature-item">
            <span class="feature-icon">📚</span>
            <h4>Personalized Learning</h4>
            <p>Tailored guidance based on your skills and interests</p>
          </div>
          <div class="feature-item">
            <span class="feature-icon">🏆</span>
            <h4>Goal Achievement</h4>
            <p>Track your progress and achieve your learning objectives</p>
          </div>
        </div>
      </div>
    </section>
  </main>
</div>

<script src="script.js"></script>
<script>
function assignMentor(mentorId) {
  if (confirm('Are you sure you want to select this mentor?')) {
    fetch('assign_mentor.php', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/x-www-form-urlencoded',
      },
      body: 'mentor_id=' + mentorId
    })
    .then(response => response.text())
    .then(data => {
      if (data.includes('success')) {
        location.reload();
      } else {
        alert('Error assigning mentor. Please try again.');
      }
    });
  }
}

function takeAssignment(assignmentId) {
  if (confirm('Are you ready to start this assignment?')) {
    window.location.href = 'take_assignment.php?id=' + assignmentId;
  }
}

function viewResult(assignmentId) {
  window.location.href = 'assignment_result.php?id=' + assignmentId;
}
</script>
</body>
</html>