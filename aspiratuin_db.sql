-- Main users table
CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100),
  email VARCHAR(100) UNIQUE,
  password VARCHAR(255),
  role ENUM('student','mentor') NOT NULL
);

-- Student Profile
CREATE TABLE IF NOT EXISTS student_profile (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT,
  gender VARCHAR(20),
  dob DATE,
  skill VARCHAR(255),
  address TEXT,
  current_course VARCHAR(255),
  personal_details TEXT,
  mentor_id INT DEFAULT NULL,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Mentor Profile
CREATE TABLE IF NOT EXISTS mentor_profile (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT,
  graduation VARCHAR(255),
  experience VARCHAR(255),
  details TEXT,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);
