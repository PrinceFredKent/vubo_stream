<?php
require_once 'config/config.php';
require_once 'classes/Database.php';
require_once 'classes/User.php';
require_once 'classes/Subscription.php';

$user = new User();
$subscription = new Subscription();

// Redirect if not logged in
if (!$user->isLoggedIn()) {
    header('Location: login.php');
    exit;
}

$userId = $user->getCurrentUserId();
$userData = $user->getUserById($userId);
$userSubscription = $subscription->getUserSubscription($userId);
$isSubscribed = $subscription->isSubscriptionActive($userId);
$trialWatches = $user->getTrialWatchesRemaining($userId);

// Handle profile update
$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        if ($_POST['action'] === 'update_profile') {
            $data = [
                'full_name' => trim($_POST['full_name'] ?? ''),
                'email' => trim($_POST['email'] ?? '')
            ];
            
            if (!empty($_POST['new_password'])) {
                if ($_POST['new_password'] === $_POST['confirm_password']) {
                    $data['password'] = $_POST['new_password'];
                } else {
                    $error = 'Passwords do not match.';
                }
            }
            
            if (!$error) {
                $result = $user->updateProfile($userId, $data);
                if (is_array($result) && isset($result['success']) && $result['success']) {
                    $message = 'Profile updated successfully!';
                    $userData = $user->getUserById($userId); // Refresh data
                } else {
                    $error = is_array($result) && isset($result['message']) ? $result['message'] : 'Failed to update profile.';
                }
            }
        }
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Account Settings - <?php echo SITE_NAME; ?></title>
    <link rel="icon" type="image/png" href="assets/img/favicon.png">
    <link rel="stylesheet" href="assets/css/style.css?v=<?php echo CSS_VERSION; ?>">
</head>
<body>
<?php require_once 'includes/header.php'; ?>

<main class="main-content" style="padding-top: 100px; min-height: 100vh;">
    <div class="container" style="max-width: 900px;">
        <h1 class="page-title" style="font-size: 2.5rem; margin-bottom: 2rem;">Account Settings</h1>
        
        <?php if ($message): ?>
            <div class="alert alert-success" style="margin-bottom: 1.5rem;">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert alert-error" style="margin-bottom: 1.5rem;">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>
        
        <!-- User Profile Card -->
        <div class="profile-card" style="background: var(--glass-bg); border: 1px solid var(--glass-border); border-radius: var(--radius-xl); padding: 2rem; margin-bottom: 2rem;">
            <div style="display: flex; align-items: center; gap: 1.5rem; margin-bottom: 2rem;">
                <div class="avatar" style="width: 80px; height: 80px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 2rem; font-weight: 700; color: white;">
                    <?php echo strtoupper(substr($userData['username'] ?? 'U', 0, 1)); ?>
                </div>
                <div>
                    <h2 style="font-size: 1.5rem; margin-bottom: 0.25rem;"><?php echo htmlspecialchars($userData['full_name'] ?: $userData['username']); ?></h2>
                    <p style="color: var(--text-secondary);"><?php echo htmlspecialchars($userData['email']); ?></p>
                    <p style="color: var(--text-muted); font-size: 0.9rem;">Member since <?php echo date('F Y', strtotime($userData['created_at'])); ?></p>
                </div>
            </div>
            
            <form method="POST" action="">
                <input type="hidden" name="action" value="update_profile">
                
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem; margin-bottom: 1.5rem;">
                    <div class="form-group">
                        <label class="form-label">Username</label>
                        <input type="text" class="form-control" value="<?php echo htmlspecialchars($userData['username']); ?>" disabled style="opacity: 0.6;">
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Full Name</label>
                        <input type="text" name="full_name" class="form-control" value="<?php echo htmlspecialchars($userData['full_name'] ?? ''); ?>" placeholder="Enter your full name">
                    </div>
                </div>
                
                <div class="form-group" style="margin-bottom: 1.5rem;">
                    <label class="form-label">Email Address</label>
                    <input type="email" name="email" class="form-control" value="<?php echo htmlspecialchars($userData['email']); ?>">
                </div>
                
                <hr style="border-color: var(--glass-border); margin: 2rem 0;">
                
                <h3 style="font-size: 1.2rem; margin-bottom: 1rem;">Change Password</h3>
                
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem; margin-bottom: 1.5rem;">
                    <div class="form-group">
                        <label class="form-label">New Password</label>
                        <input type="password" name="new_password" class="form-control" placeholder="Leave blank to keep current">
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Confirm Password</label>
                        <input type="password" name="confirm_password" class="form-control" placeholder="Confirm new password">
                    </div>
                </div>
                
                <button type="submit" class="btn btn-primary">Save Changes</button>
            </form>
        </div>
        
        <!-- Subscription Status -->
        <div class="subscription-card" style="background: var(--glass-bg); border: 1px solid var(--glass-border); border-radius: var(--radius-xl); padding: 2rem; margin-bottom: 2rem;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem;">
                <h2 style="font-size: 1.3rem;">Subscription</h2>
                <?php if ($isSubscribed): ?>
                    <span class="badge" style="background: rgba(46, 125, 50, 0.2); color: #4caf50; padding: 0.5rem 1rem; border-radius: 50px; font-weight: 600;">Active</span>
                <?php else: ?>
                    <span class="badge" style="background: rgba(229, 9, 20, 0.2); color: var(--primary-red); padding: 0.5rem 1rem; border-radius: 50px; font-weight: 600;">Free</span>
                <?php endif; ?>
            </div>
            
            <?php if ($isSubscribed && $userSubscription): ?>
                <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 1rem; margin-bottom: 1.5rem;">
                    <div style="background: rgba(255,255,255,0.05); padding: 1rem; border-radius: var(--radius-md); text-align: center;">
                        <p style="color: var(--text-muted); font-size: 0.85rem;">Plan</p>
                        <p style="font-size: 1.2rem; font-weight: 600;"><?php echo htmlspecialchars($userSubscription['plan_name'] ?? 'Premium'); ?></p>
                    </div>
                    <div style="background: rgba(255,255,255,0.05); padding: 1rem; border-radius: var(--radius-md); text-align: center;">
                        <p style="color: var(--text-muted); font-size: 0.85rem;">Devices</p>
                        <p style="font-size: 1.2rem; font-weight: 600;"><?php echo $userSubscription['max_devices'] ?? 1; ?></p>
                    </div>
                    <div style="background: rgba(255,255,255,0.05); padding: 1rem; border-radius: var(--radius-md); text-align: center;">
                        <p style="color: var(--text-muted); font-size: 0.85rem;">Expires</p>
                        <p style="font-size: 1.2rem; font-weight: 600;"><?php echo date('M d, Y', strtotime($userSubscription['end_date'])); ?></p>
                    </div>
                </div>
                <a href="subscription.php" class="btn btn-outline" style="width: 100%;">Manage Subscription</a>
            <?php else: ?>
                <div style="text-align: center; padding: 1rem;">
                    <p style="color: var(--text-secondary); margin-bottom: 0.5rem;">You're on the free plan</p>
                    <p style="font-size: 1.5rem; font-weight: 600; color: var(--primary-red); margin-bottom: 1rem;"><?php echo $trialWatches; ?> trial watches remaining</p>
                    <a href="subscription.php" class="btn btn-primary" style="width: 100%;">Upgrade to Premium</a>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- Quick Links -->
        <div class="quick-links" style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 1rem; margin-bottom: 2rem;">
            <a href="my_list.php" class="quick-link-card" style="background: var(--glass-bg); border: 1px solid var(--glass-border); border-radius: var(--radius-lg); padding: 1.5rem; display: flex; align-items: center; gap: 1rem; transition: all 0.3s ease;">
                <span style="font-size: 2rem;">❤️</span>
                <div>
                    <h3 style="font-size: 1.1rem; margin-bottom: 0.25rem;">My List</h3>
                    <p style="color: var(--text-secondary); font-size: 0.9rem;">View your favorites</p>
                </div>
            </a>
            
            <a href="notifications.php" class="quick-link-card" style="background: var(--glass-bg); border: 1px solid var(--glass-border); border-radius: var(--radius-lg); padding: 1.5rem; display: flex; align-items: center; gap: 1rem; transition: all 0.3s ease;">
                <span style="font-size: 2rem;">🔔</span>
                <div>
                    <h3 style="font-size: 1.1rem; margin-bottom: 0.25rem;">Notifications</h3>
                    <p style="color: var(--text-secondary); font-size: 0.9rem;">View alerts & updates</p>
                </div>
            </a>
            
            <a href="feedback.php" class="quick-link-card" style="background: var(--glass-bg); border: 1px solid var(--glass-border); border-radius: var(--radius-lg); padding: 1.5rem; display: flex; align-items: center; gap: 1rem; transition: all 0.3s ease;">
                <span style="font-size: 2rem;">💬</span>
                <div>
                    <h3 style="font-size: 1.1rem; margin-bottom: 0.25rem;">Feedback</h3>
                    <p style="color: var(--text-secondary); font-size: 0.9rem;">Send us feedback</p>
                </div>
            </a>
            
            <a href="logout.php" class="quick-link-card" style="background: var(--glass-bg); border: 1px solid var(--glass-border); border-radius: var(--radius-lg); padding: 1.5rem; display: flex; align-items: center; gap: 1rem; transition: all 0.3s ease;">
                <span style="font-size: 2rem;">🚪</span>
                <div>
                    <h3 style="font-size: 1.1rem; margin-bottom: 0.25rem;">Sign Out</h3>
                    <p style="color: var(--text-secondary); font-size: 0.9rem;">Log out of your account</p>
                </div>
            </a>
        </div>
    </div>
</main>

<style>
    .alert {
        padding: 1rem;
        border-radius: var(--radius-md);
    }
    
    .alert-success {
        background: rgba(46, 125, 50, 0.2);
        border: 1px solid #4caf50;
        color: var(--text-primary);
    }
    
    .alert-error {
        background: rgba(229, 9, 20, 0.2);
        border: 1px solid var(--primary-red);
        color: var(--text-primary);
    }
    
    .quick-link-card:hover {
        background: rgba(255, 255, 255, 0.1);
        transform: translateY(-3px);
        border-color: var(--primary-red);
    }
    
    @media (max-width: 768px) {
        .quick-links {
            grid-template-columns: 1fr !important;
        }
        
        .profile-card form > div[style*="grid-template-columns"] {
            grid-template-columns: 1fr !important;
        }
    }
</style>

<?php require_once 'includes/footer.php'; ?>
