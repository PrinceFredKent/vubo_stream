<?php
require_once 'config/config.php';
require_once 'classes/Database.php';
require_once 'classes/User.php';
$user = new User();
// Redirect if not logged in
if (!$user->isLoggedIn()) {
    header('Location: login.php');
    exit;
}
$userId = $user->getCurrentUserId();

// Get all profiles for this user
$profiles = $user->getUserProfiles($userId);

// Auto-skip "Who's Watching" for single-profile users (Standard/Free Trial)
// Only skip if not explicitly trying to switch (via ?switch=1)
$isSwitching = isset($_GET['switch']) && $_GET['switch'] == '1';

if (!$isSwitching && count($profiles) === 1) {
    // Check if user is limited to 1 profile (Standard or Trial)
    // canAddProfile returns true if they can add MORE (limit > current)
    // We want to skip if their limit is 1
    require_once 'classes/Subscription.php';
    $sub = new Subscription();
    $userSub = $sub->getUserSubscription($userId);
    $limit = ($userSub && isset($userSub['max_devices'])) ? $userSub['max_devices'] : 1;

    if ($limit === 1) {
        $profile = $profiles[0];
        $_SESSION['profile_id'] = $profile['id'];
        $_SESSION['profile_name'] = $profile['name'];
        $_SESSION['profile_avatar'] = $profile['avatar'];
        $_SESSION['is_kid'] = $profile['is_kid'];
        
        header('Location: ' . SITE_URL);
        exit;
    }
}
// Handle profile creation
$error = '';
$success = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'create_profile') {
        $profileName = trim($_POST['profile_name'] ?? '');
        $isKids = isset($_POST['is_kids']) ? 1 : 0;
        
        if (empty($profileName)) {
            $error = 'Please enter a profile name.';
        } else {
            $result = $user->createProfile($userId, $profileName, $isKids);
            if ($result === true) {
                $success = 'Profile created successfully!';
                // Refresh profiles
                $profiles = $user->getUserProfiles($userId);
            } else {
                $error = $result;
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
    <title>Who's Watching? - <?php echo SITE_NAME; ?></title>
    <link rel="icon" type="image/png" href="assets/img/favicon.png">
    <link rel="stylesheet" href="assets/css/style.css?v=<?php echo CSS_VERSION; ?>">
    <link rel="stylesheet" href="assets/css/profiles.css?v=<?php echo CSS_VERSION; ?>">
</head>
<body>
    <div class="profiles-entry">
        <div class="profiles-container">
            <div class="profiles-logo" style="margin-bottom: 2rem;">
                <a href="<?php echo SITE_URL; ?>">
                    <img src="assets/img/logo.png" alt="<?php echo SITE_NAME; ?>" style="height: 50px;">
                </a>
            </div>
            
            <h1 class="profiles-title">Who's watching?</h1>
            
            <?php if ($error): ?>
                <div class="alert alert-error" style="max-width: 600px; margin: 0 auto 2rem;">
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="alert alert-success" style="max-width: 600px; margin: 0 auto 2rem;">
                    <?php echo htmlspecialchars($success); ?>
                </div>
            <?php endif; ?>
            
            <div class="profile-list">
                <?php if (!empty($profiles)): ?>
                    <?php foreach ($profiles as $profile): ?>
                        <div class="profile-item" onclick="selectProfile(<?php echo $profile['id']; ?>)">
                            <div class="profile-avatar" style="<?php echo !empty($profile['avatar']) && file_exists($profile['avatar']) ? 'background-image: url(' . htmlspecialchars($profile['avatar']) . ');' : 'background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); display: flex; align-items: center; justify-content: center; font-size: 3rem; font-weight: 700; color: white;'; ?>">
                                <?php if (empty($profile['avatar']) || !file_exists($profile['avatar'])): ?>
                                    <?php echo strtoupper(substr($profile['name'], 0, 1)); ?>
                                <?php endif; ?>
                            </div>
                            <h3 class="profile-name"><?php echo htmlspecialchars($profile['name']); ?></h3>
                            <?php if (isset($profile['is_kids']) && $profile['is_kids']): ?>
                                <span class="kids-badge" style="background: rgba(229, 9, 20, 0.2); color: var(--primary-red); padding: 0.25rem 0.75rem; border-radius: 4px; font-size: 0.8rem; font-weight: 600;">Kids</span>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
                
                <!-- Add Profile Button -->
                <div class="profile-item" onclick="showAddProfileModal()">
                    <div class="profile-avatar add-profile-btn">
                        <span style="font-size: 4rem; font-weight: 300;">+</span>
                    </div>
                    <h3 class="profile-name">Add Profile</h3>
                </div>
            </div>
            
            <div style="margin-top: 4rem; text-align: center;">
                <a href="logout.php" class="manage-btn">Sign Out</a>
            </div>
        </div>
    </div>
    
    <!-- Add Profile Modal -->
    <div id="addProfileModal" class="profile-modal">
        <div class="profile-modal-content">
            <h2 class="modal-title">Create Profile</h2>
            <form method="POST" action="">
                <input type="hidden" name="action" value="create_profile">
                
                <div class="profile-form-group">
                    <input type="text" 
                           id="profile_name" 
                           name="profile_name" 
                           class="profile-input" 
                           placeholder="Name"
                           required>
                </div>
                
                <div class="form-check" style="margin-bottom: 1.5rem; display: flex; align-items: center; gap: 0.75rem;">
                    <input type="checkbox" id="is_kids" name="is_kids" value="1" style="width: 20px; height: 20px; cursor: pointer;">
                    <label for="is_kids" style="cursor: pointer; color: var(--text-secondary); font-size: 1.1rem;">Kids profile</label>
                </div>
                
                <div class="profile-actions-row">
                    <button type="submit" class="btn btn-save">Create</button>
                    <button type="button" class="btn btn-cancel" onclick="hideAddProfileModal()">Cancel</button>
                </div>
            </form>
        </div>
    </div>
    
    <script>
        function selectProfile(profileId) {
            // Send AJAX request to set profile session
            fetch('api/profile_actions.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'action=select_profile&profile_id=' + profileId
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    window.location.href = '<?php echo SITE_URL; ?>';
                } else {
                    alert(data.message || 'Failed to select profile');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('An error occurred');
            });
        }
        
        function showAddProfileModal() {
            document.getElementById('addProfileModal').classList.add('show');
        }
        
        function hideAddProfileModal() {
            document.getElementById('addProfileModal').classList.remove('show');
        }
        
        // Close modal on outside click
        window.onclick = function(event) {
            const modal = document.getElementById('addProfileModal');
            if (event.target === modal) {
                hideAddProfileModal();
            }
        }
        
        // Add stagger animation to profile items
        document.addEventListener('DOMContentLoaded', function() {
            const profileItems = document.querySelectorAll('.profile-item');
            profileItems.forEach((item, index) => {
                item.style.opacity = '0';
                item.style.transform = 'translateY(20px)';
                setTimeout(() => {
                    item.style.transition = 'all 0.5s cubic-bezier(0.175, 0.885, 0.32, 1.275)';
                    item.style.opacity = '1';
                    item.style.transform = 'translateY(0)';
                }, index * 100);
            });
        });
    </script>
    
    <style>
        .alert {
            padding: 1rem;
            border-radius: var(--radius-md);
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
        
        .profile-item {
            animation: none !important;
        }
    </style>
</body>
</html>
