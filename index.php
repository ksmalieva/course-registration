<?php
session_start();

// If already logged in, redirect to appropriate dashboard
if (isset($_SESSION['sess_username'])) {
    if ($_SESSION['sess_role'] == 'administrator') {
        header('Location: admin/welcomeAdmin.php');
    } else {
        header('Location: user/welcome.php');
    }
    exit();
}

$error = isset($_GET['error']) ? $_GET['error'] : '';
$success = isset($_GET['success']) ? $_GET['success'] : '';

// Determine which tab to show based on error
$active_tab = 'login';
if (in_array($error, ['username_taken', 'email_taken', 'register_failed', 'weak_password'])) {
    $active_tab = 'register';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>UniEnroll - Course Registration System</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #8669a4 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .container {
            background: rgba(255, 255, 255, 0.95);
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            width: 550px;
            max-width: 100%;
            overflow: hidden;
            animation: fadeIn 0.5s ease;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(-20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .header {
            background: linear-gradient(135deg, #667eea 0%, #8e69b3 100%);
            color: white;
            text-align: center;
            padding: 30px;
        }

        .header h1 {
            font-size: 28px;
            font-weight: 600;
            margin-bottom: 5px;
        }

        .header p {
            font-size: 14px;
            opacity: 0.9;
        }

        .tabs {
            display: flex;
            background: #f8f9fa;
            border-bottom: 1px solid #e9ecef;
        }

        .tab-btn {
            flex: 1;
            padding: 15px;
            border: none;
            background: none;
            font-size: 16px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s ease;
            color: #6c757d;
        }

        .tab-btn.active {
            color: #667eea;
            border-bottom: 3px solid #667eea;
            background: white;
        }

        .form-container {
            padding: 30px;
        }

        .form-section {
            display: none;
        }

        .form-section.active {
            display: block;
            animation: slideIn 0.3s ease;
        }

        @keyframes slideIn {
            from { opacity: 0; transform: translateX(20px); }
            to { opacity: 1; transform: translateX(0); }
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: #333;
            font-size: 14px;
        }

        .form-group input,
        .form-group select {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e9ecef;
            border-radius: 10px;
            font-size: 14px;
            transition: all 0.3s ease;
            font-family: 'Poppins', sans-serif;
        }

        .form-group input:focus,
        .form-group select:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        .form-group input.error {
            border-color: #dc3545;
        }

        .form-group input.success {
            border-color: #28a745;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
        }

        .btn-submit {
            width: 100%;
            padding: 14px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }

        .btn-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(102, 126, 234, 0.4);
        }

        .alert {
            padding: 12px 15px;
            border-radius: 10px;
            margin-bottom: 20px;
            font-size: 14px;
            display: none;
        }

        .alert.show {
            display: block;
        }

        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .field-hint {
            font-size: 12px;
            margin-top: 5px;
        }

        .field-hint.success {
            color: #28a745;
        }

        .field-hint.error {
            color: #dc3545;
        }

        .field-hint.info {
            color: #6c757d;
        }

        .forgot-link {
            text-align: right;
            margin-top: -10px;
            margin-bottom: 20px;
        }

        .forgot-link a {
            color: #667eea;
            text-decoration: none;
            font-size: 13px;
        }

        .forgot-link a:hover {
            text-decoration: underline;
        }

        /* Modal Styles */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            align-items: center;
            justify-content: center;
            z-index: 1000;
        }

        .modal.show {
            display: flex;
        }

        .modal-content {
            background: white;
            border-radius: 20px;
            padding: 30px;
            width: 400px;
            max-width: 90%;
            animation: fadeIn 0.3s ease;
        }

        .modal-content h3 {
            margin-bottom: 10px;
            color: #333;
        }

        .modal-content p {
            color: #6c757d;
            margin-bottom: 20px;
            font-size: 14px;
        }

        .modal-close {
            float: right;
            font-size: 24px;
            cursor: pointer;
            color: #999;
        }

        .modal-close:hover {
            color: #333;
        }
        
        @media (max-width: 600px) {
            .form-row {
                grid-template-columns: 1fr;
                gap: 0;
            }
            .container {
                margin: 10px;
            }
            .form-container {
                padding: 20px;
            }
        }
    </style>
</head>
<body>
<div class="container">
    <div class="header">
        <h1>UniEnroll</h1>
        <p>Course Registration System</p>
    </div>

    <div class="tabs">
        <button class="tab-btn <?php echo $active_tab == 'login' ? 'active' : ''; ?>" onclick="switchTab('login')">Sign In</button>
        <button class="tab-btn <?php echo $active_tab == 'register' ? 'active' : ''; ?>" onclick="switchTab('register')">Create Account</button>
    </div>

    <div class="form-container">
        <!-- Login Form -->
        <div class="form-section <?php echo $active_tab == 'login' ? 'active' : ''; ?>" id="login-section">
            <div id="login-error" class="alert alert-error <?php echo ($error == 'invalid' || $error == 'empty') ? 'show' : ''; ?>">
                <?php 
                if ($error == 'invalid') echo 'Invalid username or password. Please try again.';
                elseif ($error == 'empty') echo 'Please enter both username and password.';
                ?>
            </div>

            <form action="auth.php" method="POST" onsubmit="return validateLogin()">
                <div class="form-group">
                    <label>Username / Net ID</label>
                    <input type="text" name="username" id="login-username" placeholder="Enter your username" required>
                </div>
                <div class="form-group">
                    <label>Password</label>
                    <input type="password" name="password" id="login-password" placeholder="Enter your password" required>
                </div>
                <div class="forgot-link">
                    <a href="#" onclick="openForgotModal()">Forgot password?</a>
                </div>
                <button type="submit" class="btn-submit">Sign In →</button>
            </form>
        </div>

        <!-- Registration Form -->
        <div class="form-section <?php echo $active_tab == 'register' ? 'active' : ''; ?>" id="register-section">
            <div id="reg-error" class="alert alert-error <?php echo (in_array($error, ['username_taken', 'email_taken', 'register_failed', 'weak_password'])) ? 'show' : ''; ?>">
                <?php 
                if ($error == 'username_taken') echo 'Username already taken. Please choose another.';
                elseif ($error == 'email_taken') echo 'Email already registered. Please use another email.';
                elseif ($error == 'weak_password') echo 'Password must be at least 6 characters.';
                elseif ($error == 'register_failed') echo 'Registration failed. Please try again.';
                ?>
            </div>
            
            <?php if ($success == 'registered'): ?>
            <div id="reg-success" class="alert alert-success show">
                Registration successful! Please login.
            </div>
            <?php endif; ?>

            <form action="register.php" method="POST" onsubmit="return validateRegister()">
                <div class="form-row">
                    <div class="form-group">
                        <label>First Name *</label>
                        <input type="text" name="fname" id="reg-fname" required>
                    </div>
                    <div class="form-group">
                        <label>Last Name *</label>
                        <input type="text" name="lname" id="reg-lname" required>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Gender *</label>
                        <select name="gender" id="reg-gender" required>
                            <option value="">Select</option>
                            <option value="M">Male</option>
                            <option value="F">Female</option>
                            <option value="O">Other</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Contact Number *</label>
                        <input type="tel" name="contact" id="reg-contact" placeholder="10-digit number" required>
                    </div>
                </div>

                <div class="form-group">
                    <label>Department *</label>
                    <select name="department" id="reg-department" required>
                        <option value="">Select Department</option>
                        <option value="CS">Computer Science</option>
                        <option value="CE">Computer Engineering</option>
                        <option value="ACCI">Accounting</option>
                        <option value="AHSI">Art History</option>
                        <option value="BIOL">Biology</option>
                        <option value="BUAN">Business Analytics</option>
                        <option value="ITM">IT Management</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Email Address *</label>
                    <input type="email" name="email" id="reg-email" placeholder="your@email.com" required>
                    <div class="field-hint info" id="email-hint"></div>
                </div>

                <div class="form-group">
                    <label>Username (Net ID) *</label>
                    <input type="text" name="username" id="reg-username" placeholder="Choose a username" required>
                    <div class="field-hint info" id="username-hint"></div>
                </div>

                <div class="form-group">
                    <label>Password *</label>
                    <input type="password" name="password" id="reg-password" placeholder="Min 6 characters" required>
                    <div class="field-hint info" id="password-hint">Password must be at least 6 characters</div>
                </div>

                <button type="submit" class="btn-submit">Create Account →</button>
            </form>
        </div>
    </div>
</div>

<!-- Forgot Password Modal -->
<div id="forgot-modal" class="modal">
    <div class="modal-content">
        <span class="modal-close" onclick="closeForgotModal()">&times;</span>
        <h3>Reset Password</h3>
        <p>Enter your registered email address and we'll send you a reset link.</p>
        <div id="forgot-error" class="alert alert-error"></div>
        <div class="form-group">
            <label>Email Address</label>
            <input type="email" id="forgot-email" placeholder="your@email.com">
        </div>
        <button class="btn-submit" onclick="sendResetLink()">Send Reset Link</button>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script>
let emailTimer, usernameTimer;

// Tab switching
function switchTab(tab) {
    const loginSection = document.getElementById('login-section');
    const registerSection = document.getElementById('register-section');
    const btns = document.querySelectorAll('.tab-btn');
    
    if (tab === 'login') {
        loginSection.classList.add('active');
        registerSection.classList.remove('active');
        btns[0].classList.add('active');
        btns[1].classList.remove('active');
        // Clear URL parameters when switching tabs
        if (window.location.href.includes('?')) {
            window.history.replaceState({}, document.title, window.location.pathname);
        }
    } else {
        loginSection.classList.remove('active');
        registerSection.classList.add('active');
        btns[0].classList.remove('active');
        btns[1].classList.add('active');
    }
}

// Validate Login
function validateLogin() {
    const username = $('#login-username').val().trim();
    const password = $('#login-password').val();
    
    if (!username || !password) {
        $('#login-error').text('Please enter both username and password').addClass('show');
        setTimeout(() => $('#login-error').removeClass('show'), 3000);
        return false;
    }
    return true;
}

// Validate Registration
function validateRegister() {
    const password = $('#reg-password').val();
    const username = $('#reg-username').val().trim();
    const email = $('#reg-email').val().trim();
    const fname = $('#reg-fname').val().trim();
    const lname = $('#reg-lname').val().trim();
    const contact = $('#reg-contact').val().trim();
    const gender = $('#reg-gender').val();
    const department = $('#reg-department').val();
    
    // Check required fields
    if (!fname || !lname || !gender || !contact || !department || !email || !username || !password) {
        $('#reg-error').text('Please fill in all required fields').addClass('show');
        setTimeout(() => $('#reg-error').removeClass('show'), 3000);
        return false;
    }
    
    // Validate password length
    if (password.length < 6) {
        $('#reg-error').text('Password must be at least 6 characters').addClass('show');
        setTimeout(() => $('#reg-error').removeClass('show'), 3000);
        return false;
    }
    
    // Validate contact number (10 digits)
    if (!/^\d{10}$/.test(contact)) {
        $('#reg-error').text('Contact number must be 10 digits').addClass('show');
        setTimeout(() => $('#reg-error').removeClass('show'), 3000);
        return false;
    }
    
    // Validate email format
    if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
        $('#reg-error').text('Please enter a valid email address').addClass('show');
        setTimeout(() => $('#reg-error').removeClass('show'), 3000);
        return false;
    }
    
    // Check username availability
    if ($('#username-hint').hasClass('error')) {
        $('#reg-error').text('Please choose a different username').addClass('show');
        setTimeout(() => $('#reg-error').removeClass('show'), 3000);
        return false;
    }
    
    // Check email availability
    if ($('#email-hint').hasClass('error')) {
        $('#reg-error').text('Email already registered').addClass('show');
        setTimeout(() => $('#reg-error').removeClass('show'), 3000);
        return false;
    }
    
    return true;
}

// Check username availability
$('#reg-username').on('input', function() {
    clearTimeout(usernameTimer);
    const val = $(this).val().trim();
    const hint = $('#username-hint');
    
    if (val.length < 3) {
        hint.text('Username must be at least 3 characters').removeClass('success error').addClass('info');
        $(this).removeClass('success error');
        return;
    }
    
    usernameTimer = setTimeout(() => {
        $.get('checkUser.php', { username: val }, function(res) {
            if ($.trim(res) === '1') {
                hint.text('✗ Username already taken').removeClass('success info').addClass('error');
                $('#reg-username').addClass('error').removeClass('success');
            } else {
                hint.text('✓ Username available').removeClass('error info').addClass('success');
                $('#reg-username').addClass('success').removeClass('error');
            }
        });
    }, 500);
});

// Check email availability
$('#reg-email').on('input', function() {
    clearTimeout(emailTimer);
    const val = $(this).val().trim();
    const hint = $('#email-hint');
    
    if (!val.includes('@') || !val.includes('.')) {
        hint.text('Enter a valid email').removeClass('success error').addClass('info');
        $(this).removeClass('success error');
        return;
    }
    
    emailTimer = setTimeout(() => {
        $.get('checkEmail.php', { email: val }, function(res) {
            if ($.trim(res) === '1') {
                hint.text('✗ Email already registered').removeClass('success info').addClass('error');
                $('#reg-email').addClass('error').removeClass('success');
            } else {
                hint.text('✓ Email available').removeClass('error info').addClass('success');
                $('#reg-email').addClass('success').removeClass('error');
            }
        });
    }, 500);
});

// Password strength check
$('#reg-password').on('input', function() {
    const val = $(this).val();
    const hint = $('#password-hint');
    
    if (val.length >= 6) {
        hint.text('✓ Password strength: Good').removeClass('info error').addClass('success');
        $(this).addClass('success').removeClass('error');
    } else if (val.length > 0) {
        hint.text('✗ Password must be at least 6 characters').removeClass('success info').addClass('error');
        $(this).addClass('error').removeClass('success');
    } else {
        hint.text('Password must be at least 6 characters').removeClass('success error').addClass('info');
        $(this).removeClass('success error');
    }
});

// Contact number validation
$('#reg-contact').on('input', function() {
    const val = $(this).val();
    if (/^\d{10}$/.test(val)) {
        $(this).addClass('success').removeClass('error');
    } else if (val.length > 0) {
        $(this).addClass('error').removeClass('success');
    } else {
        $(this).removeClass('success error');
    }
});

// Forgot password modal
function openForgotModal() {
    document.getElementById('forgot-modal').classList.add('show');
    $('#forgot-email').val('');
    $('#forgot-error').hide();
}

function closeForgotModal() {
    document.getElementById('forgot-modal').classList.remove('show');
}

function sendResetLink() {
    const email = $('#forgot-email').val().trim();
    if (!email) {
        showForgotError('Please enter your email address');
        return;
    }
    
    if (!email.includes('@') || !email.includes('.')) {
        showForgotError('Please enter a valid email address');
        return;
    }
    
    $.post('forgotPassword.php', { email: email }, function(res) {
        try {
            const result = JSON.parse(res);
            if (result.success) {
                showForgotError(result.message, 'success');
                setTimeout(() => closeForgotModal(), 2000);
            } else {
                showForgotError(result.message);
            }
        } catch(e) {
            showForgotError('An error occurred. Please try again.');
        }
    }).fail(function() {
        showForgotError('Unable to process request');
    });
}

function showForgotError(message, type = 'error') {
    const errorDiv = $('#forgot-error');
    errorDiv.text(message);
    errorDiv.removeClass('alert-success').addClass('alert-error');
    
    if (type === 'success') {
        errorDiv.removeClass('alert-error').addClass('alert-success');
    }
    
    errorDiv.show();
    
    setTimeout(() => errorDiv.fadeOut(3000), 3000);
}

// Close modal when clicking outside
window.onclick = function(event) {
    const modal = document.getElementById('forgot-modal');
    if (event.target === modal) {
        closeForgotModal();
    }
}

// Clear URL parameters on page load if no error
$(document).ready(function() {
    const urlParams = new URLSearchParams(window.location.search);
    if (!urlParams.has('error') && !urlParams.has('success') && window.location.href.includes('?')) {
        window.history.replaceState({}, document.title, window.location.pathname);
    }
});
</script>
</body>
</html>