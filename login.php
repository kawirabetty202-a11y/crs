<?php
/*
 * KENYA CIVIL REGISTRATION SYSTEM
 * Login Page
 * Ministry of Interior - Kenya
 */

session_start();
date_default_timezone_set('Africa/Nairobi');

// Database Configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'kenya_civil_registration');
define('MINISTRY_NAME', 'Ministry of Interior - Kenya');
define('DEPARTMENT_NAME', 'Civil Registration Services');

// Error Reporting (Disable in production)
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Create database connection
function getDBConnection() {
    static $conn = null;
    if ($conn === null) {
        $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        if ($conn->connect_error) {
            die("Connection failed: " . $conn->connect_error);
        }
    }
    return $conn;
}

// Handle login form submission
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    
    // Validate input
    if (empty($username) || empty($password)) {
        $error = "Please enter both username and password";
    } else {
        // Authenticate user
        $conn = getDBConnection();
        
        // First, check if user exists
        $check = $conn->prepare("SELECT id, username, password, full_name, role, is_active FROM users WHERE username = ?");
        $check->bind_param("s", $username);
        $check->execute();
        $result = $check->get_result();
        
        if ($result->num_rows == 0) {
            $error = "User not found. Please check your username.";
        } else {
            $user = $result->fetch_assoc();
            
            if (!$user['is_active']) {
                $error = "Your account is inactive. Please contact administrator.";
            } else {
                // Verify password
                if (password_verify($password, $user['password'])) {
                    // Password is correct - login successful
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['username'] = $user['username'];
                    $_SESSION['full_name'] = $user['full_name'];
                    $_SESSION['role'] = $user['role'];
                    
                    // Update last login
                    $update = $conn->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
                    $update->bind_param("i", $user['id']);
                    $update->execute();
                    $update->close();
                    
                    // Redirect to index.php
                    header('Location: index.php');
                    exit;
                } else {
                    // Password is incorrect
                    $error = "Invalid password. Please try again.";
                    
                    // For debugging - remove in production
                    error_log("Password verification failed for user: $username");
                    error_log("Stored hash: " . $user['password']);
                    error_log("Provided password: $password");
                }
            }
        }
        $check->close();
    }
}

// Check if user is already logged in
if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

// Get current year for copyright
$currentYear = date('Y');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes">
    <title><?php echo MINISTRY_NAME; ?> | <?php echo DEPARTMENT_NAME; ?> Login</title>
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Merriweather:wght@700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-color: #1e3a6f;
            --secondary-color: #b8860b;
            --accent-color: #c41e3a;
            --light-bg: #f4f6f9;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        html, body {
            width: 100%;
            min-height: 100vh;
        }
        
        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #1e3a6f 0%, #2c3e50 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            position: relative;
            overflow-y: auto;
        }
        
        body::before {
            content: "";
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-image: url('data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100" opacity="0.1"><path fill="white" d="M50 3L1 33v34l49 30 49-30V33L50 3z"/></svg>');
            background-size: 60px 60px;
            background-repeat: repeat;
            pointer-events: none;
            z-index: 0;
        }
        
        .login-container {
            max-width: 500px;
            width: 100%;
            position: relative;
            z-index: 1;
            margin: 20px auto;
        }
        
        .login-card {
            background: rgba(255, 255, 255, 0.98);
            backdrop-filter: blur(10px);
            border-radius: 24px;
            box-shadow: 0 30px 60px rgba(0, 0, 0, 0.4);
            padding: 40px 35px;
            animation: fadeIn 0.5s ease-in;
            border: 1px solid rgba(255, 255, 255, 0.3);
            width: 100%;
            max-height: calc(100vh - 80px);
            overflow-y: auto;
        }
        
        /* Custom scrollbar styling */
        .login-card::-webkit-scrollbar {
            width: 8px;
        }
        
        .login-card::-webkit-scrollbar-track {
            background: #f1f1f1;
            border-radius: 10px;
        }
        
        .login-card::-webkit-scrollbar-thumb {
            background: var(--secondary-color);
            border-radius: 10px;
        }
        
        .login-card::-webkit-scrollbar-thumb:hover {
            background: var(--primary-color);
        }
        
        /* Firefox scrollbar */
        .login-card {
            scrollbar-width: thin;
            scrollbar-color: var(--secondary-color) #f1f1f1;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(30px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .coat-of-arms {
            width: 100px;
            height: 100px;
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            color: white;
            font-size: 48px;
            border: 4px solid var(--secondary-color);
            box-shadow: 0 10px 20px rgba(0,0,0,0.2);
        }
        
        .ministry-name {
            font-family: 'Merriweather', serif;
            color: var(--primary-color);
            font-size: 1.5rem;
            font-weight: 700;
            margin-bottom: 5px;
            line-height: 1.3;
            text-align: center;
            word-wrap: break-word;
        }
        
        .department-name {
            color: var(--secondary-color);
            font-size: 1rem;
            font-weight: 500;
            margin-bottom: 20px;
            padding-bottom: 20px;
            border-bottom: 2px dashed #dee2e6;
            text-align: center;
        }
        
        .form-label {
            font-weight: 600;
            color: var(--primary-color);
            margin-bottom: 8px;
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .form-control {
            border: 2px solid #e0e0e0;
            border-radius: 12px;
            padding: 14px 16px;
            transition: all 0.3s;
            font-size: 1rem;
        }
        
        .form-control:focus {
            border-color: var(--secondary-color);
            box-shadow: 0 0 0 4px rgba(184, 134, 11, 0.2);
            outline: none;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            border: none;
            padding: 16px 20px;
            border-radius: 12px;
            font-weight: 600;
            transition: all 0.3s;
            text-transform: uppercase;
            letter-spacing: 1px;
            font-size: 1rem;
        }
        
        .btn-primary:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.2);
            background: linear-gradient(135deg, var(--secondary-color), var(--primary-color));
        }
        
        .input-group-text {
            background-color: #f8f9fa;
            border: 2px solid #e0e0e0;
            border-right: none;
            border-radius: 12px 0 0 12px;
            color: var(--primary-color);
            padding: 14px 16px;
        }
        
        .input-group .form-control {
            border-left: none;
            border-radius: 0 12px 12px 0;
        }
        
        .input-group .btn-outline-secondary {
            border: 2px solid #e0e0e0;
            border-left: none;
            border-radius: 0 12px 12px 0;
            color: var(--primary-color);
            padding: 14px 16px;
            background-color: #f8f9fa;
        }
        
        .input-group .btn-outline-secondary:hover {
            background-color: var(--primary-color);
            color: white;
            border-color: var(--primary-color);
        }
        
        .alert {
            border-radius: 12px;
            border: none;
            padding: 16px 20px;
            animation: slideIn 0.3s ease-in;
            margin-bottom: 20px;
        }
        
        @keyframes slideIn {
            from { opacity: 0; transform: translateX(-10px); }
            to { opacity: 1; transform: translateX(0); }
        }
        
        .alert-danger {
            background-color: #fff2f0;
            color: var(--accent-color);
            border-left: 4px solid var(--accent-color);
        }
        
        .credentials-box {
            background: #f8f9fa;
            border-radius: 16px;
            padding: 20px;
            margin-top: 25px;
            border: 2px dashed var(--secondary-color);
        }
        
        .credentials-title {
            font-weight: 700;
            color: var(--primary-color);
            margin-bottom: 15px;
            font-size: 1rem;
            text-transform: uppercase;
            letter-spacing: 1px;
            text-align: center;
        }
        
        .credentials-list {
            max-height: 300px;
            overflow-y: auto;
            padding-right: 5px;
        }
        
        /* Scrollbar for credentials list */
        .credentials-list::-webkit-scrollbar {
            width: 6px;
        }
        
        .credentials-list::-webkit-scrollbar-track {
            background: #e9ecef;
            border-radius: 10px;
        }
        
        .credentials-list::-webkit-scrollbar-thumb {
            background: var(--secondary-color);
            border-radius: 10px;
        }
        
        .credential-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 12px 10px;
            border-bottom: 1px solid #e9ecef;
            font-size: 0.95rem;
            transition: background-color 0.2s;
            border-radius: 8px;
            flex-wrap: wrap;
            gap: 8px;
        }
        
        .credential-item:last-child {
            border-bottom: none;
        }
        
        .credential-item:hover {
            background-color: #e9ecef;
            cursor: pointer;
            transform: translateX(5px);
        }
        
        .credential-label {
            color: #666;
            font-weight: 600;
            min-width: 90px;
        }
        
        .credential-value {
            font-family: 'Courier New', monospace;
            font-weight: 600;
            color: var(--primary-color);
            background: #fff;
            padding: 4px 12px;
            border-radius: 20px;
            border: 1px solid var(--secondary-color);
            font-size: 0.9rem;
            flex: 1;
            text-align: center;
            min-width: 140px;
        }
        
        .role-badge {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            min-width: 70px;
            text-align: center;
        }
        
        .role-badge.admin { 
            background: #dc3545; 
            color: white;
            box-shadow: 0 2px 5px rgba(220, 53, 69, 0.3);
        }
        .role-badge.registrar { 
            background: #007bff; 
            color: white;
            box-shadow: 0 2px 5px rgba(0, 123, 255, 0.3);
        }
        .role-badge.clerk { 
            background: #28a745; 
            color: white;
            box-shadow: 0 2px 5px rgba(40, 167, 69, 0.3);
        }
        .role-badge.viewer { 
            background: #6c757d; 
            color: white;
            box-shadow: 0 2px 5px rgba(108, 117, 125, 0.3);
        }
        
        .reset-link {
            text-align: center;
            margin-top: 20px;
        }
        
        .reset-link a {
            color: var(--secondary-color);
            text-decoration: none;
            font-size: 0.95rem;
            font-weight: 500;
            padding: 8px 16px;
            border-radius: 20px;
            background: rgba(184, 134, 11, 0.1);
            display: inline-block;
            transition: all 0.3s;
        }
        
        .reset-link a:hover {
            background: rgba(184, 134, 11, 0.2);
            text-decoration: none;
            transform: translateY(-2px);
        }
        
        .footer {
            margin-top: 20px;
            text-align: center;
            color: rgba(255, 255, 255, 0.9);
            font-size: 0.9rem;
            padding: 10px;
        }
        
        /* Responsive adjustments */
        @media (max-width: 768px) {
            body {
                padding: 15px;
                align-items: flex-start;
            }
            
            .login-card {
                padding: 30px 25px;
                max-height: calc(100vh - 40px);
            }
            
            .coat-of-arms {
                width: 80px;
                height: 80px;
                font-size: 36px;
            }
            
            .ministry-name {
                font-size: 1.3rem;
            }
            
            .credential-item {
                flex-direction: column;
                align-items: flex-start;
            }
            
            .credential-label {
                min-width: auto;
            }
            
            .credential-value {
                width: 100%;
                text-align: left;
            }
            
            .role-badge {
                align-self: flex-start;
            }
        }
        
        @media (max-width: 480px) {
            .login-card {
                padding: 25px 20px;
            }
            
            .form-control, 
            .input-group-text, 
            .btn-outline-secondary {
                padding: 12px !important;
            }
            
            .btn-primary {
                padding: 14px;
            }
            
            .credentials-box {
                padding: 15px;
            }
            
            .credentials-list {
                max-height: 250px;
            }
        }
        
        @media (max-width: 360px) {
            .ministry-name {
                font-size: 1.1rem;
            }
            
            .department-name {
                font-size: 0.9rem;
            }
            
            .credential-value {
                font-size: 0.8rem;
                min-width: 120px;
            }
        }
        
        /* Smooth scrolling for iOS */
        .login-card {
            -webkit-overflow-scrolling: touch;
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-card fade-in">
            <div class="text-center">
            <div class="text-center">
    <img src="Gvrt.png" 
         alt="Government Logo"
         class="img-fluid rounded-circle shadow-sm"
         style="width:60px; height:60px; object-fit:cover;">
</div>
                <div class="ministry-name"><?php echo MINISTRY_NAME; ?></div>
                <div class="department-name"><?php echo DEPARTMENT_NAME; ?></div>
            </div>
            
            <?php if ($error): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="fas fa-exclamation-circle me-2"></i><?php echo $error; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            
            <form method="POST" action="" id="loginForm">
                <div class="mb-3">
                    <label class="form-label">
                        <i class="fas fa-user me-1"></i>Username
                    </label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fas fa-user"></i></span>
                        <input type="text" 
                               name="username" 
                               class="form-control" 
                               placeholder="Enter your username" 
                               required 
                               autofocus
                               value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>">
                    </div>
                </div>
                
                <div class="mb-4">
                    <label class="form-label">
                        <i class="fas fa-lock me-1"></i>Password
                    </label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fas fa-lock"></i></span>
                        <input type="password" name="password" class="form-control" placeholder="Enter your password" required id="password">
                        <button class="btn btn-outline-secondary" type="button" id="togglePassword">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                </div>
                
                <button type="submit" class="btn btn-primary w-100 mb-3">
                    <i class="fas fa-sign-in-alt me-2"></i>Access System
                </button>
                
                 
                
                <div class="reset-link">
                    <a href="reset_passwords.php"><i class="fas fa-sync-alt me-1"></i>Reset all passwords to default</a>
                </div>
            </form>
        </div>
        
        <div class="footer">
            <p class="mb-1">
                &copy; <?php echo $currentYear; ?> <?php echo MINISTRY_NAME; ?>. All rights reserved.
            </p>
            <p class="mb-0">
                <small>
                    <i class="fas fa-shield-alt me-1"></i>
                    Official Government System
                </small>
            </p>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // Toggle password visibility
        const togglePassword = document.getElementById('togglePassword');
        const passwordInput = document.getElementById('password');
        
        if (togglePassword && passwordInput) {
            togglePassword.addEventListener('click', function() {
                const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
                passwordInput.setAttribute('type', type);
                
                // Toggle icon
                const icon = this.querySelector('i');
                icon.classList.toggle('fa-eye');
                icon.classList.toggle('fa-eye-slash');
            });
        }

        // Fill credentials function
        function fillCredentials(role) {
            const usernameInput = document.querySelector('input[name="username"]');
            const passwordInput = document.getElementById('password');
            
            if (!usernameInput || !passwordInput) return;
            
            switch(role) {
                case 'admin':
                    usernameInput.value = 'admin';
                    passwordInput.value = 'admin123';
                    break;
                case 'registrar':
                    usernameInput.value = 'registrar';
                    passwordInput.value = 'registrar123';
                    break;
                case 'clerk':
                    usernameInput.value = 'clerk';
                    passwordInput.value = 'clerk123';
                    break;
                case 'viewer':
                    usernameInput.value = 'viewer';
                    passwordInput.value = 'viewer123';
                    break;
                case 'edward':
                    usernameInput.value = 'EDWARD';
                    passwordInput.value = 'edward123';
                    break;
            }
        }

        // Add loading state on form submit
        const loginForm = document.getElementById('loginForm');
        if (loginForm) {
            loginForm.addEventListener('submit', function(e) {
                const submitBtn = this.querySelector('button[type="submit"]');
                const originalText = submitBtn.innerHTML;
                
                submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Authenticating...';
                submitBtn.disabled = true;
            });
        }

        // Auto-scroll to top on page load
        window.onload = function() {
            const loginCard = document.querySelector('.login-card');
            if (loginCard) {
                loginCard.scrollTop = 0;
            }
        };
    </script>
</body>
</html>