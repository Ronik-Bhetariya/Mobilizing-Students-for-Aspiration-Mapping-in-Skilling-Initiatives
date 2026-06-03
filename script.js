// Slide Menu Functionality
document.addEventListener('DOMContentLoaded', function() {
    const menuToggle = document.querySelector('.menu-toggle');
    const slideMenu = document.querySelector('.slide-menu');
    const menuOverlay = document.querySelector('.menu-overlay');
    const dashboardContent = document.querySelector('.dashboard-content');
    const sections = document.querySelectorAll('section[id]');
    const menuLinks = document.querySelectorAll('.menu-nav a[href^="#"]');

    // Open menu
    function openMenu() {
        slideMenu.classList.add('open');
        menuOverlay.classList.add('open');
        dashboardContent.classList.add('shifted');
        document.body.style.overflow = 'hidden';
    }

    // Close menu
    function closeMenu() {
        slideMenu.classList.remove('open');
        menuOverlay.classList.remove('open');
        dashboardContent.classList.remove('shifted');
        document.body.style.overflow = 'auto';
    }

    // Show only selected section
    function showSection(sectionId) {
        sections.forEach(section => {
            if (section.id === sectionId) {
                section.style.display = 'block';
            } else {
                section.style.display = 'none';
            }
        });
        
        // Update active menu item
        menuLinks.forEach(link => {
            link.classList.remove('active');
            if (link.getAttribute('href') === '#' + sectionId) {
                link.classList.add('active');
            }
        });
        
        // Close menu after selection
        closeMenu();
    }

    // Menu toggle event
    if (menuToggle) {
        menuToggle.addEventListener('click', function() {
            if (slideMenu.classList.contains('open')) {
                closeMenu();
            } else {
                openMenu();
            }
        });
    }

    // Close menu on overlay click
    if (menuOverlay) {
        menuOverlay.addEventListener('click', closeMenu);
    }

    // Close menu on Escape key
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape' && slideMenu.classList.contains('open')) {
            closeMenu();
        }
    });

    // Handle menu link clicks
    menuLinks.forEach(link => {
        link.addEventListener('click', function(e) {
            e.preventDefault();
            const sectionId = this.getAttribute('href').substring(1);
            if (sectionId) {
                showSection(sectionId);
            }
        });
    });


    // Mentor selection functionality
    const mentorCards = document.querySelectorAll('.mentor-card');
    const selectButtons = document.querySelectorAll('.select-mentor-btn');
    
    mentorCards.forEach((card, index) => {
        const button = selectButtons[index];
        if (button) {
            button.addEventListener('click', function(e) {
                e.preventDefault();
                
                // Remove selected class from all cards
                mentorCards.forEach(c => c.classList.remove('selected'));
                selectButtons.forEach(b => {
                    b.classList.remove('selected');
                    b.textContent = 'Select Mentor';
                });
                
                // Add selected class to clicked card
                card.classList.add('selected');
                this.classList.add('selected');
                this.textContent = 'Selected ✓';
                
                // Get mentor ID from button's data attribute
                const mentorId = this.getAttribute('data-mentor-id');
                if (mentorId) {
                    // Store selected mentor in session storage
                    sessionStorage.setItem('selectedMentor', mentorId);
                }
        });
        };
    });

    // File upload preview
    const fileInputs = document.querySelectorAll('.file-upload input[type="file"]');
    fileInputs.forEach(input => {
        input.addEventListener('change', function() {
            const file = this.files[0];
            const label = this.parentElement;
            const labelText = label.querySelector('.file-upload-label');
            
            if (file) {
                // Check file type
                const fileType = file.type.split('/')[0];
                if (fileType === 'image' || fileType === 'video') {
                    labelText.innerHTML = `
                        <i>✓</i>
                        ${file.name}<br>
                        <small>Click to change</small>
                    `;
                    
                    // Show preview for images
                    if (fileType === 'image') {
                        const reader = new FileReader();
                        reader.onload = function(e) {
                            // You can add preview functionality here
                        };
                        reader.readAsDataURL(file);
                    }
                } else {
                    alert('Please select only image or video files.');
                    this.value = '';
                }
            }
        });
    });

    // Progress bar animation
    const progressBars = document.querySelectorAll('.progress-fill');
    progressBars.forEach(bar => {
        const width = bar.getAttribute('data-width');
        if (width) {
            setTimeout(() => {
                bar.style.width = width + '%';
            }, 500);
        }
    });

    // Form validation
    const forms = document.querySelectorAll('form');
    forms.forEach(form => {
        form.addEventListener('submit', function(e) {
            const requiredFields = form.querySelectorAll('[required]');
            let isValid = true;
            
            requiredFields.forEach(field => {
                if (!field.value.trim()) {
                    isValid = false;
                    field.classList.add('error');
                    
                    // Remove error class after user starts typing
                    field.addEventListener('input', function() {
                        this.classList.remove('error');
                    });
                }
            });
            
            if (!isValid) {
                e.preventDefault();
                alert('Please fill in all required fields.');
            }
        });
    });

    // Auto-hide alerts after 5 seconds
    const alerts = document.querySelectorAll('.alert, .success-message');
    alerts.forEach(alert => {
        setTimeout(() => {
            alert.style.opacity = '0';
            setTimeout(() => {
                alert.remove();
            }, 300);
        }, 5000);
    });
});
