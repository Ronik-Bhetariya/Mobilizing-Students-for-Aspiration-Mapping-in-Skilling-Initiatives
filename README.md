# 🎯 Aspiration Mapping Platform

A modern web application that connects students with mentors to help them achieve their academic and career goals.

## Features

- **User Registration & Authentication**: Secure registration and login system for both students and mentors
- **Role-based Access**: Different dashboards for students and mentors
- **Profile Management**: Complete profile setup for both user types
- **Modern UI/UX**: Responsive design with beautiful gradients and animations
- **Security**: SQL injection protection using prepared statements
- **Database Auto-setup**: Automatically creates database and tables on first run

## Requirements

- XAMPP (Apache + MySQL + PHP)
- Web browser (Chrome, Firefox, Safari, Edge)

## Installation

1. **Start XAMPP Services**:
   - Open XAMPP Control Panel
   - Start Apache and MySQL services

2. **Setup Database**:
   - The database and tables will be created automatically when you first access the website
   - Database name: `aspiration_db`

3. **Access the Website**:
   - Open your browser and go to: `http://localhost/WD_miniproject/`
   - The website will be ready to use!

## Usage

### For Students:
1. Register with your email and select "Student" role
2. Complete your profile with personal and academic details
3. Access your dashboard to view your information
4. Get matched with suitable mentors

### For Mentors:
1. Register with your email and select "Mentor" role
2. Complete your mentor profile with educational and professional background
3. Access your dashboard to view assigned students
4. Help guide students in their academic journey

## File Structure

```
WD_miniproject/
├── index.html              # Login page
├── register.html           # Registration page
├── login.php              # Login processing
├── register.php           # Registration processing
├── home.php               # Welcome page after login
├── student_dashboard.php  # Student dashboard
├── mentor_dashboars.php   # Mentor dashboard
├── student_profile_save.php # Student profile saving
├── mentor_profile_save.php  # Mentor profile saving
├── logout.php             # Logout functionality
├── db_connect.php         # Database connection
├── style.css              # Modern CSS styling
├── aspiratuin_db.sql      # Database schema (backup)
└── README.md              # This file
```

## Security Features

- ✅ SQL Injection Protection (Prepared Statements)
- ✅ Input Validation and Sanitization
- ✅ Password Hashing (BCrypt)
- ✅ Session Management
- ✅ XSS Protection (htmlspecialchars)
- ✅ CSRF Protection (Form validation)

## Technologies Used

- **Frontend**: HTML5, CSS3, JavaScript
- **Backend**: PHP 7.4+
- **Database**: MySQL
- **Server**: Apache (XAMPP)

## Browser Support

- Chrome 60+
- Firefox 55+
- Safari 12+
- Edge 79+

## Troubleshooting

### Database Connection Issues:
- Ensure MySQL is running in XAMPP
- Check if the database `aspiration_db` exists
- Verify MySQL credentials in `db_connect.php`

### Page Not Loading:
- Ensure Apache is running in XAMPP
- Check if the file path is correct: `http://localhost/WD_miniproject/`
- Clear browser cache and try again

### Registration/Login Issues:
- Check if all required fields are filled
- Ensure email format is valid
- Password must be at least 6 characters long

## Contributing

This is a student project for learning purposes. Feel free to suggest improvements or report issues.

## License

This project is for educational purposes only.
