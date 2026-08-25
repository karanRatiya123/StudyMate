<?php
// contact.php
require_once __DIR__ . '/core/auth_check.php';
require_once __DIR__ . '/config/db.php';

$user_name = $_SESSION['name'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact Us - AI Study Notes</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <script src="assets/js/theme.js"></script>
    <style>
        /* Contact specific styles */
        .contact-container {
            position: relative;
            z-index: 10;
            max-width: 600px;
            margin: 40px auto;
            padding-bottom: 40px;
        }
        .contact-card {
            background: var(--card);
            border: 1px solid var(--border-color);
            border-radius: 1.5rem;
            padding: 3rem;
            text-align: center;
            position: relative;
            overflow: hidden;
            box-shadow:
                0 4px 6px -1px rgba(0, 0, 0, 0.02),
                0 10px 15px -3px rgba(0, 0, 0, 0.04),
                0 0 0 1px rgba(201, 100, 66, 0.05);
        }
        .contact-title {
            font-size: 2.5rem;
            margin-bottom: 10px;
            font-family: var(--font-heading);
        }
        .contact-subtitle {
            color: var(--text-muted);
            margin-bottom: 30px;
        }
        .form-group {
            text-align: left;
            margin-bottom: 20px;
        }
        .response-message {
            margin-top: 20px;
            padding: 15px;
            border-radius: var(--radius-sm);
            display: none;
            font-weight: 600;
        }
        .response-message.success {
            background-color: rgba(46, 164, 79, 0.1);
            color: var(--success-color);
            border: 1px solid var(--success-color);
        }
        .response-message.error {
            background-color: rgba(248, 81, 73, 0.1);
            color: var(--danger-color);
            border: 1px solid var(--danger-color);
        }

        /* Decorative elements */
        .card-accent {
            position: absolute;
            top: -1px;
            left: 2rem;
            right: 2rem;
            height: 3px;
            background: linear-gradient(90deg, transparent, var(--primary), transparent);
            border-radius: 1.5rem 1.5rem 0 0;
        }

        .corner-decor {
            position: absolute;
            width: 60px;
            height: 60px;
            border: 1px solid var(--border-color);
            opacity: 0.4;
        }

        .corner-decor.top-right {
            top: 1rem;
            right: 1rem;
            border-left: none;
            border-bottom: none;
        }

        .corner-decor.bottom-left {
            bottom: 1rem;
            left: 1rem;
            border-right: none;
            border-top: none;
        }
    </style>
</head>
<body style="min-height: 100vh;">
    <?php include 'components/background.php'; ?>
    <?php include 'components/navbar.php'; ?>

    <!-- Main Content -->
    <main class="container" style="margin-top: 40px;">
        <div class="contact-container">
            <div class="card contact-card">
                <h1 class="contact-title">Get in Touch</h1>
                <p class="contact-subtitle">Have a question or want to work together? We'd love to hear from you.</p>

                <form id="contactForm">
                    <div class="form-group">
                        <label for="name" class="form-label">Your Name</label>
                        <input type="text" id="name" name="name" class="form-control" placeholder="John Doe" required value="<?php echo htmlspecialchars($user_name); ?>">
                    </div>

                    <div class="form-group">
                        <label for="email" class="form-label">Email Address</label>
                        <input type="email" id="email" name="email" class="form-control" placeholder="john@example.com" required>
                    </div>

                    <div class="form-group">
                        <label for="phone" class="form-label">Phone Number</label>
                        <input type="tel" id="phone" name="phone" class="form-control" placeholder="10-digit phone number (e.g. 9876543210)" required pattern="\d{10}" title="Phone number must be exactly 10 digits">
                    </div>

                    <div class="form-group">
                        <label for="message" class="form-label">Your Message</label>
                        <textarea id="message" name="message" class="form-control" style="min-height: 120px;" placeholder="Tell us about your project..." required></textarea>
                    </div>

                    <button type="submit" class="btn btn-primary" style="width: 100%;">
                        <span class="btn-text">Send Message</span>
                    </button>
                </form>

                <div id="responseMessage" class="response-message"></div>
            </div>
        </div>
    </main>

    <script>
        // --- Contact Form Submission Logic ---
        document.getElementById('contactForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const submitButton = this.querySelector('button[type="submit"]');
            const btnText = submitButton.querySelector('.btn-text');
            const responseDiv = document.getElementById('responseMessage');
            
            const name = document.getElementById('name').value.trim();
            const email = document.getElementById('email').value.trim();
            const phone = document.getElementById('phone').value.trim();
            const message = document.getElementById('message').value.trim();

            if (!name || !email || !phone || !message) {
                showMsg('Please fill in all fields', 'error');
                return;
            }

            const phonePattern = /^\d{10}$/;
            if (!phonePattern.test(phone)) {
                showMsg('Phone number must be exactly 10 digits (e.g. 9876543210)', 'error');
                return;
            }

            btnText.textContent = 'Sending...';
            submitButton.disabled = true;

            // Save to local Database
            fetch('core/save_feedback.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ name, email, phone, message })
            })
            .then(res => res.json())
            .then(dbData => {
                if (!dbData.success) {
                    console.error('Database save error:', dbData.error || 'Unknown error');
                }
            })
            .catch(err => {
                console.error('Database connection error:', err);
            });

            const formData = { name, email, 'phone number': phone, message };
            const scriptURL = 'https://script.google.com/macros/s/AKfycbwxHT8AMnWd1sEm93TqRWnjIOiMxJWD1yNUMKMT6xeZMfRN2MfW8h1kbZVih38KSBKd/exec';

            fetch(scriptURL, {
                method: 'POST',
                redirect: 'follow',
                headers: { 'Content-Type': 'text/plain;charset=utf-8' },
                body: JSON.stringify(formData)
            })
            .then(response => response.text())
            .then(text => {
                btnText.textContent = 'Send Message';
                submitButton.disabled = false;
                showMsg('Message sent successfully! We\'ll get back to you soon.', 'success');
                document.getElementById('contactForm').reset();
            })
            .catch(error => {
                btnText.textContent = 'Send Message';
                submitButton.disabled = false;
                // Treat as success because data usually goes through despite CORS in Apps Script
                showMsg('Message sent successfully! We\'ll get back to you soon.', 'success');
                document.getElementById('contactForm').reset();
                console.error('Submission error:', error);
            });
        });

        function showMsg(message, type) {
            const responseDiv = document.getElementById('responseMessage');
            responseDiv.textContent = message;
            responseDiv.className = 'response-message ' + type;
            responseDiv.style.display = 'block';

            setTimeout(() => {
                responseDiv.style.display = 'none';
            }, 5000);
        }
    </script>
</body>
</html>
