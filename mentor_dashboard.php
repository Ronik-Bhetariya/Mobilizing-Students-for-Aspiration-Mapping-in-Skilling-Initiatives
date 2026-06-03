<?php
session_start();
include('db_connect.php');
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'mentor') {
  header("Location: index.html");
  exit();
}

$user_id = $_SESSION['user_id'];

// Get mentor profile using prepared statement
$stmt = $conn->prepare("SELECT * FROM mentor_profile WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$profile = $result->fetch_assoc();
$stmt->close();

// Get mentor's media
$media_stmt = $conn->prepare("SELECT * FROM mentor_media WHERE mentor_id = ? ORDER BY created_at DESC");
$media_stmt->bind_param("i", $user_id);
$media_stmt->execute();
$media_result = $media_stmt->get_result();
$media_files = $media_result->fetch_all(MYSQLI_ASSOC);
$media_stmt->close();

// Get assigned students
$students_stmt = $conn->prepare("
    SELECT u.name, sp.skill, sp.current_course, sp.id as profile_id
    FROM users u 
    JOIN student_mentor_assignments sma ON u.id = sma.student_id 
    JOIN student_profile sp ON u.id = sp.user_id 
    WHERE sma.mentor_id = ? AND sma.status = 'accepted'
");
$students_stmt->bind_param("i", $user_id);
$students_stmt->execute();
$students_result = $students_stmt->get_result();
$assigned_students = $students_result->fetch_all(MYSQLI_ASSOC);
$students_stmt->close();

// Get all mentor assignments (including pending)
$all_assignments_stmt = $conn->prepare("
    SELECT sma.*, u.name as student_name, sp.skill, sp.current_course
    FROM student_mentor_assignments sma 
    JOIN users u ON u.id = sma.student_id 
    LEFT JOIN student_profile sp ON u.id = sp.user_id 
    WHERE sma.mentor_id = ?
    ORDER BY sma.assigned_at DESC
");
$all_assignments_stmt->bind_param("i", $user_id);
$all_assignments_stmt->execute();
$all_assignments_result = $all_assignments_stmt->get_result();
$all_assignments = $all_assignments_result->fetch_all(MYSQLI_ASSOC);
$all_assignments_stmt->close();

// Get mentor's MCQ assignments
$mcq_assignments_stmt = $conn->prepare("
    SELECT ma.*, 
           COUNT(mq.id) as question_count,
           COUNT(ar.student_id) as submissions_count
    FROM mcq_assignments ma 
    LEFT JOIN mcq_questions mq ON ma.id = mq.assignment_id 
    LEFT JOIN assignment_results ar ON ma.id = ar.assignment_id
    WHERE ma.mentor_id = ?
    GROUP BY ma.id
    ORDER BY ma.created_at DESC
");
$mcq_assignments_stmt->bind_param("i", $user_id);
$mcq_assignments_stmt->execute();
$mcq_assignments_result = $mcq_assignments_stmt->get_result();
$mcq_assignments = $mcq_assignments_result->fetch_all(MYSQLI_ASSOC);
$mcq_assignments_stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Mentor Dashboard - Aspiration Mapping</title>
  <link rel="stylesheet" href="style.css">
  <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>🎯</text></svg>">
</head>
<body>
<button class="menu-toggle">☰</button>
<div class="menu-overlay"></div>

<nav class="slide-menu">
  <ul class="menu-nav">
    <li><a href="#profile">👤 My Profile</a></li>
    <li><a href="#create-assignment">📝 Create Assignment</a></li>
    <li><a href="#assignments">📋 Manage Assignments</a></li>
    <li><a href="#media">📁 Media Library</a></li>
    <li><a href="#students">🎓 My Students</a></li>
    <li><a href="#upload">📤 Upload Content</a></li>
    <li><a href="#about">ℹ️ About Us</a></li>
    <li class="logout-menu"><a href="logout.php">🚪 Logout</a></li>
  </ul>
</nav>

<div class="container dashboard-content">
  <header class="dashboard-header">
    <div class="user-info">
      <h2>👋 Welcome, <?php echo htmlspecialchars($_SESSION['name']); ?>!</h2>
      <span class="user-role">Mentor</span>
    </div>
  </header>

  <main>
    <section id="profile">
    <?php if (!$profile) { ?>
      <div class="card">
        <div class="card-header">
          <h3>📝 Complete Your Mentor Profile</h3>
          <p>Share your expertise to help students achieve their goals</p>
        </div>
        <form action="mentor_profile_save.php" method="POST">
          <div class="form-group">
            <label for="graduation">Educational Background</label>
            <input type="text" id="graduation" name="graduation" required placeholder="e.g., B.Tech Computer Science, MBA, PhD">
          </div>

          <div class="form-group">
            <label for="experience">Professional Experience</label>
            <input type="text" id="experience" name="experience" required placeholder="e.g., 5 years in Software Development, 3 years as Team Lead">
          </div>

          <div class="form-group">
            <label for="details">About Your Expertise</label>
            <textarea id="details" name="details" placeholder="Tell us about your skills, achievements, and how you can help students"></textarea>
          </div>

          <button type="submit" class="btn">Save Profile</button>
        </form>
      </div>
    <?php } else { ?>
      <div class="card">
        <div class="card-header">
          <h3>👤 Your Profile</h3>
          <p>Your professional information and expertise</p>
        </div>
        <div class="profile-info">
          <p><strong>Education:</strong> <?php echo htmlspecialchars($profile['graduation']); ?></p>
          <p><strong>Experience:</strong> <?php echo htmlspecialchars($profile['experience']); ?></p>
          <?php if (!empty($profile['details'])) { ?>
            <p><strong>About Me:</strong> <?php echo htmlspecialchars($profile['details']); ?></p>
          <?php } ?>
        </div>
        <div class="nav">
          <a href="mentor_profile_edit.php">✏️ Edit Profile</a>
          <a href="home.php">🏠 Home</a>
        </div>
      </div>
    <?php } ?>
    </section>

    <section id="create-assignment">
      <div class="assignment-form">
        <div class="card-header">
          <h3>📝 Create New MCQ Assignment</h3>
          <p>Create educational assignments for your students</p>
        </div>
        
        <form id="assignmentForm" action="create_assignment.php" method="POST">
          <div class="form-group">
            <label for="title">Assignment Title</label>
            <input type="text" id="title" name="title" required placeholder="Enter assignment title">
          </div>
          
          <div class="form-group">
            <label for="description">Description</label>
            <textarea id="description" name="description" placeholder="Describe the assignment objectives and topics"></textarea>
          </div>
          
          <div class="form-group">
            <label for="time_limit">Time Limit (minutes) - Leave 0 for no limit</label>
            <input type="number" id="time_limit" name="time_limit" min="0" value="0">
          </div>
          
          <div id="questions-container">
            <h4>Questions</h4>
            <div class="question-item" data-question="1">
              <button type="button" class="remove-question-btn" onclick="removeQuestion(1)">Remove</button>
              <div class="form-group">
                <label>Question 1</label>
                <textarea name="questions[1][text]" required placeholder="Enter your question"></textarea>
              </div>
              
              <div class="form-group">
                <label>Option A</label>
                <input type="text" name="questions[1][options][a]" required placeholder="Option A">
              </div>
              
              <div class="form-group">
                <label>Option B</label>
                <input type="text" name="questions[1][options][b]" required placeholder="Option B">
              </div>
              
              <div class="form-group">
                <label>Option C</label>
                <input type="text" name="questions[1][options][c]" required placeholder="Option C">
              </div>
              
              <div class="form-group">
                <label>Option D</label>
                <input type="text" name="questions[1][options][d]" required placeholder="Option D">
              </div>
              
              <div class="form-group">
                <label>Correct Answer</label>
                <select name="questions[1][correct]" required>
                  <option value="">Select correct answer</option>
                  <option value="a">Option A</option>
                  <option value="b">Option B</option>
                  <option value="c">Option C</option>
                  <option value="d">Option D</option>
                </select>
              </div>
            </div>
          </div>
          
          <button type="button" class="add-question-btn" onclick="addQuestion()">➕ Add Another Question</button>
          
          <div style="display: flex; gap: 15px; margin-top: 30px;">
            <button type="submit" name="action" value="save_draft" class="btn" style="background: #f39c12;">
              💾 Save as Draft
            </button>
            <button type="submit" name="action" value="publish" class="btn">
              🚀 Publish Assignment
            </button>
          </div>
        </form>
      </div>
    </section>

    <section id="assignments">
      <div class="card">
        <div class="card-header">
          <h3>📋 Manage MCQ Assignments</h3>
          <p>View and manage your published assignments</p>
        </div>
        
        <?php if (!empty($mcq_assignments)) { ?>
          <div class="assignment-list">
            <?php foreach ($mcq_assignments as $assignment) { ?>
              <div class="assignment-card">
                <div class="assignment-title"><?php echo htmlspecialchars($assignment['title']); ?></div>
                <div class="assignment-meta">
                  <p><strong>Status:</strong> 
                    <span class="assignment-status status-<?php echo $assignment['status']; ?>">
                      <?php echo ucfirst($assignment['status']); ?>
                    </span>
                  </p>
                  <p><strong>Questions:</strong> <?php echo $assignment['question_count']; ?></p>
                  <p><strong>Submissions:</strong> <?php echo $assignment['submissions_count']; ?></p>
                  <p><strong>Created:</strong> <?php echo date('M d, Y', strtotime($assignment['created_at'])); ?></p>
                </div>
                <div style="display: flex; gap: 10px; margin-top: 15px;">
                  <?php if ($assignment['status'] == 'draft') { ?>
                    <button onclick="activateAssignment(<?php echo $assignment['id']; ?>)" class="btn" style="flex: 1; background: #27ae60;">
                      🚀 Activate
                    </button>
                    <button onclick="editAssignment(<?php echo $assignment['id']; ?>)" class="btn" style="flex: 1; background: #f39c12;">
                      ✏️ Edit
                    </button>
                    <button onclick="deleteAssignment(<?php echo $assignment['id']; ?>)" class="btn" style="flex: 1; background: #e74c3c;">
                      🗑️ Delete
                    </button>
                  <?php } elseif ($assignment['status'] == 'active') { ?>
                    <button onclick="viewResults(<?php echo $assignment['id']; ?>)" class="btn" style="flex: 1;">
                      📊 View Results
                    </button>
                    <button onclick="closeAssignment(<?php echo $assignment['id']; ?>)" class="btn" style="flex: 1; background: #95a5a6;">
                      🔒 Close
                    </button>
                  <?php } else { ?>
                    <button onclick="viewResults(<?php echo $assignment['id']; ?>)" class="btn" style="flex: 1;">
                      📊 View Results
                    </button>
                  <?php } ?>
                </div>
              </div>
            <?php } ?>
          </div>
        <?php } else { ?>
          <p class="text-center">No assignments created yet. Create your first assignment!</p>
        <?php } ?>
      </div>
      
      <div class="card mt-20">
        <div class="card-header">
          <h3>🎓 Student Mentorship Requests</h3>
          <p>Review and manage student mentorship requests</p>
        </div>
        <?php if (!empty($all_assignments)) { ?>
          <div class="mentor-grid">
            <?php foreach ($all_assignments as $assignment) { ?>
              <div class="mentor-card">
                <div class="mentor-header">
                  <div class="mentor-avatar"><?php echo strtoupper(substr($assignment['student_name'], 0, 1)); ?></div>
                  <div>
                    <div class="mentor-name"><?php echo htmlspecialchars($assignment['student_name']); ?></div>
                    <div class="mentor-specialization"><?php echo htmlspecialchars($assignment['skill'] ?? 'No skill specified'); ?></div>
                  </div>
                </div>
                <div class="mentor-details">
                  <p><strong>Course:</strong> <?php echo htmlspecialchars($assignment['current_course'] ?? 'Not specified'); ?></p>
                  <p><strong>Status:</strong> 
                    <span class="user-role" style="background: <?php 
                      echo $assignment['status'] == 'accepted' ? '#27ae60' : 
                           ($assignment['status'] == 'pending' ? '#f39c12' : '#e74c3c'); 
                    ?>">
                      <?php echo ucfirst($assignment['status']); ?>
                    </span>
                  </p>
                  <p><strong>Requested:</strong> <?php echo date('M d, Y', strtotime($assignment['assigned_at'])); ?></p>
                </div>
                <?php if ($assignment['status'] == 'pending') { ?>
                  <div style="display: flex; gap: 10px; margin-top: 15px;">
                    <button onclick="updateAssignment(<?php echo $assignment['id']; ?>, 'accepted')" 
                            class="btn" style="flex: 1; background: #27ae60;">
                      ✅ Accept
                    </button>
                    <button onclick="updateAssignment(<?php echo $assignment['id']; ?>, 'rejected')" 
                            class="btn" style="flex: 1; background: #e74c3c;">
                      ❌ Reject
                    </button>
                  </div>
                <?php } ?>
              </div>
            <?php } ?>
          </div>
        <?php } else { ?>
          <p class="text-center">No student assignments yet.</p>
        <?php } ?>
      </div>
    </section>

    <section id="upload">
      <div class="card">
        <div class="card-header">
          <h3>📤 Upload Educational Content</h3>
          <p>Share videos and images to help your students learn</p>
        </div>
        
        <div class="upload-section">
          <form action="upload_media.php" method="POST" enctype="multipart/form-data">
            <div class="form-group">
              <label for="title">Content Title</label>
              <input type="text" id="title" name="title" required placeholder="Enter a descriptive title">
            </div>
            
            <div class="form-group">
              <label for="description">Description (Optional)</label>
              <textarea id="description" name="description" placeholder="Add a description or instructions"></textarea>
            </div>
            
            <div class="file-upload">
              <input type="file" id="media_file" name="media_file" accept="image/*,video/*" required>
              <label for="media_file" class="file-upload-label">
                <i>📁</i>
                Click to upload image or video<br>
                <small>Supports JPG, PNG, MP4, MOV formats</small>
              </label>
            </div>
            
            <button type="submit" class="btn">Upload Content</button>
          </form>
        </div>
      </div>
    </section>

    <section id="media">
      <div class="card">
        <div class="card-header">
          <h3>📁 Your Media Library</h3>
          <p>Manage your uploaded educational content</p>
        </div>
        <?php if (!empty($media_files)) { ?>
          <div class="media-gallery">
            <?php foreach ($media_files as $media) { ?>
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
                  <?php if (!empty($media['description'])) { ?>
                    <div class="media-date"><?php echo htmlspecialchars($media['description']); ?></div>
                  <?php } ?>
                  <div class="media-date"><?php echo date('M d, Y', strtotime($media['created_at'])); ?></div>
                  <button onclick="deleteMedia(<?php echo $media['id']; ?>)" class="btn" style="background: #e74c3c; margin-top: 10px; padding: 5px 10px; font-size: 12px;">Delete</button>
                </div>
              </div>
            <?php } ?>
          </div>
        <?php } else { ?>
          <p class="text-center">No media uploaded yet. Start by uploading some educational content!</p>
        <?php } ?>
      </div>
    </section>

    <section id="students">
      <div class="card">
        <div class="card-header">
          <h3>🎓 Students You Guide</h3>
          <p>Students who are benefiting from your mentorship</p>
        </div>
        <?php if (!empty($assigned_students)) { ?>
          <div class="student-list">
            <?php foreach ($assigned_students as $student) { ?>
              <div class="student-item">
                <strong><?php echo htmlspecialchars($student['name']); ?></strong>
                <p>Skill: <?php echo htmlspecialchars($student['skill']); ?></p>
                <p>Course: <?php echo htmlspecialchars($student['current_course']); ?></p>
              </div>
            <?php } ?>
          </div>
        <?php } else { ?>
          <p class="text-center">No students assigned yet. Complete your profile to attract students!</p>
        <?php } ?>
      </div>
    </section>

    <section id="about">
      <div class="about-section">
        <h2>🎯 About Aspiration Mapping</h2>
        <p>Share your expertise and help students achieve their academic and career goals through personalized mentorship.</p>
        
        <div class="feature-list">
          <div class="feature-item">
            <span class="feature-icon">👨‍🏫</span>
            <h4>Share Knowledge</h4>
            <p>Upload educational content and guide students</p>
          </div>
          <div class="feature-item">
            <span class="feature-icon">🎓</span>
            <h4>Help Students</h4>
            <p>Make a real impact on students' learning journey</p>
          </div>
          <div class="feature-item">
            <span class="feature-icon">📈</span>
            <h4>Track Progress</h4>
            <p>Monitor your students' academic progress and achievements</p>
          </div>
        </div>
      </div>
    </section>
  </main>
</div>

<script src="script.js"></script>
<script>
function deleteMedia(mediaId) {
  if (confirm('Are you sure you want to delete this content?')) {
    fetch('delete_media.php', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/x-www-form-urlencoded',
      },
      body: 'media_id=' + mediaId
    })
    .then(response => response.text())
    .then(data => {
      if (data.includes('success')) {
        location.reload();
      } else {
        alert('Error deleting media. Please try again.');
      }
    });
  }
}

function updateAssignment(assignmentId, status) {
  const action = status === 'accepted' ? 'accept' : 'reject';
  if (confirm(`Are you sure you want to ${action} this student assignment?`)) {
    fetch('update_assignment.php', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/x-www-form-urlencoded',
      },
      body: 'assignment_id=' + assignmentId + '&status=' + status
    })
    .then(response => response.text())
    .then(data => {
      if (data.includes('success')) {
        alert(`Assignment ${action}ed successfully!`);
        location.reload();
      } else {
        alert('Error updating assignment. Please try again.');
      }
    });
  }
}

let questionCount = 1;

function addQuestion() {
  questionCount++;
  const container = document.getElementById('questions-container');
  const newQuestion = document.createElement('div');
  newQuestion.className = 'question-item';
  newQuestion.setAttribute('data-question', questionCount);
  
  newQuestion.innerHTML = `
    <button type="button" class="remove-question-btn" onclick="removeQuestion(${questionCount})">Remove</button>
    <div class="form-group">
      <label>Question ${questionCount}</label>
      <textarea name="questions[${questionCount}][text]" required placeholder="Enter your question"></textarea>
    </div>
    
    <div class="form-group">
      <label>Option A</label>
      <input type="text" name="questions[${questionCount}][options][a]" required placeholder="Option A">
    </div>
    
    <div class="form-group">
      <label>Option B</label>
      <input type="text" name="questions[${questionCount}][options][b]" required placeholder="Option B">
    </div>
    
    <div class="form-group">
      <label>Option C</label>
      <input type="text" name="questions[${questionCount}][options][c]" required placeholder="Option C">
    </div>
    
    <div class="form-group">
      <label>Option D</label>
      <input type="text" name="questions[${questionCount}][options][d]" required placeholder="Option D">
    </div>
    
    <div class="form-group">
      <label>Correct Answer</label>
      <select name="questions[${questionCount}][correct]" required>
        <option value="">Select correct answer</option>
        <option value="a">Option A</option>
        <option value="b">Option B</option>
        <option value="c">Option C</option>
        <option value="d">Option D</option>
      </select>
    </div>
  `;
  
  container.appendChild(newQuestion);
}

function removeQuestion(questionNum) {
  if (questionCount > 1) {
    const questionItem = document.querySelector(`[data-question="${questionNum}"]`);
    questionItem.remove();
  } else {
    alert('You must have at least one question.');
  }
}
</script>
</body>
</html>