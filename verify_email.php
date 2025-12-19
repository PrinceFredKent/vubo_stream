<?php
require_once 'config/config.php';
require_once 'classes/Database.php';
require_once 'classes/User.php';

$user = new User();

// Redirect if already logged in
if ($user->isLoggedIn()) {
    header('Location: index.php');
    exit;
}

// Check if email is in session
if (!isset($_SESSION['verification_email'])) {
    header('Location: signup.php');
    exit;
}

$email = $_SESSION['verification_email'];
$username = $_SESSION['verification_username'] ?? 'User';
$error = '';
$success = '';

// Handle verification code submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $code = trim($_POST['code'] ?? '');
    
    if (empty($code)) {
        $error = 'Please enter the verification code.';
    } else {
        $result = $user->verifyEmail($email, $code);
        
        if (is_array($result) && isset($result['success']) && $result['success']) {
            // Clear session variables
            unset($_SESSION['verification_email']);
            unset($_SESSION['verification_username']);
            
            // Redirect to profile selection
            header('Location: select_profile.php');
            exit;
        } else {
            $error = is_array($result) && isset($result['message']) ? $result['message'] : $result;
        }
    }
}

// Handle resend code
if (isset($_GET['resend'])) {
    $result = $user->sendVerificationCode($email, $username);
    if (is_array($result) && isset($result['success']) && $result['success']) {
        $success = 'Verification code resent to your email.';
    } else {
        $error = is_array($result) && isset($result['message']) ? $result['message'] : 'Failed to resend code.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify Email - <?php echo SITE_NAME; ?></title>
    <link rel="icon" type="image/png" href="assets/img/favicon.png">
    <link rel="stylesheet" href="assets/css/style.css?v=<?php echo CSS_VERSION; ?>">
    <style>
        .auth-page {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, var(--dark-bg) 0%, var(--dark-bg-secondary) 100%);
            padding: 2rem;
        }
        
        .auth-container {
            width: 100%;
            max-width: 500px;
            background: var(--glass-bg);
            backdrop-filter: blur(20px);
            border: 1px solid var(--glass-border);
            border-radius: var(--radius-xl);
            padding: 3rem;
            box-shadow: var(--shadow-xl);
            text-align: center;
        }
        
        .auth-logo img {
            height: 60px;
            margin: 0 auto 2rem;
        }
        
        .auth-title {
            font-size: 2rem;
            font-weight: 700;
            margin-bottom: 1rem;
        }
        
        .auth-subtitle {
            color: var(--text-secondary);
            margin-bottom: 2rem;
            line-height: 1.6;
        }
        
        .verification-icon {
            width: 80px;
            height: 80px;
            margin: 0 auto 2rem;
            background: linear-gradient(135deg, var(--primary-red), #ff4444);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2.5rem;
        }
        
        .code-input {
            font-size: 2rem;
            text-align: center;
            letter-spacing: 0.5rem;
            font-weight: 600;
            padding: 1rem;
            margin-bottom: 1.5rem;
        }
        
        .alert {
            padding: 1rem;
            border-radius: var(--radius-md);
            margin-bottom: 1.5rem;
        }
        
        .alert-error {
            background: rgba(229, 9, 20, 0.2);
            border: 1px solid var(--primary-red);
            color: var(--text-primary);
        }
        
        .alert-success {
            background: rgba(46, 125, 50, 0.2);
            border: 1px solid #4caf50;
            color: var(--text-primary);
        }
        
        .resend-link {
            color: var(--primary-red);
            font-weight: 600;
            cursor: pointer;
            margin-top: 1rem;
            display: inline-block;
        }
        
        .resend-link:hover {
            text-decoration: underline;
        }
        
        .email-display {
            color: var(--primary-red);
            font-weight: 600;
        }
    </style>
</head>
<body>
    <div class="auth-page">
        <div class="auth-container">
            <div class="auth-logo">
                <a href="<?php echo SITE_URL; ?>">
                    <img src="assets/img/logo.png" alt="<?php echo SITE_NAME; ?>">
                </a>
            </div>
            
            <div class="verification-icon">
                📧
            </div>
            
            <h1 class="auth-title">Verify Your Email</h1>
            <p class="auth-subtitle">
                We've sent a 6-digit verification code to<br>
                <span class="email-display"><?php echo htmlspecialchars($email); ?></span>
            </p>
            
            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
            <?php endif; ?>
            
            <form method="POST" action="">
                <div class="form-group">
                    <input type="text" 
                           id="code" 
                           name="code" 
                           class="form-control code-input" 
                           placeholder="000000"
                           maxlength="6"
                           pattern="\d{6}"
                           autocomplete="off"
                           required
                           autofocus>
                </div>
                
                <button type="submit" class="btn btn-primary" style="width: 100%;">
                    Verify Email
                </button>
            </form>
            
            <p style="margin-top: 1.5rem; color: var(--text-secondary);">
                Didn't receive the code?<br>
                <a href="?resend=1" class="resend-link">Resend Code</a>
            </p>
            
            <p style="margin-top: 1rem; color: var(--text-muted); font-size: 0.9rem;">
                <a href="signup.php" style="color: var(--text-muted);">← Back to Sign Up</a>
            </p>
        </div>
    </div>
    
    <script>
        // Auto-format code input
        const codeInput = document.getElementById('code');
        codeInput.addEventListener('input', function(e) {
            this.value = this.value.replace(/\D/g, '').substring(0, 6);
        });
        
        // Auto-submit when 6 digits entered
        codeInput.addEventListener('input', function(e) {
            if (this.value.length === 6) {
                this.form.submit();
            }
        });
    </script>
</body>
</html>
