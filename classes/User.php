<?php
/**
 * User Class
 * Handles user authentication and management
 */

class User {
    private $db;
    
    public function __construct() {
        $this->db = new Database();
    }
    
    /**
     * Register a new user
     */
    public function register($username, $email, $password, $full_name = '') {
        // Validate input
        if (empty($username) || empty($email) || empty($password)) {
            return 'All fields are required';
        }
        
        // Validate email
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return 'Invalid email format';
        }
        
        // Check if username exists
        $sql = "SELECT id FROM users WHERE username = ?";
        if ($this->db->single($sql, [$username])) {
            return 'Username already exists';
        }
        
        // Check if email exists
        $sql = "SELECT id FROM users WHERE email = ?";
        if ($this->db->single($sql, [$email])) {
            return 'Email already registered';
        }
        
        // Hash password
        $hashedPassword = password_hash($password, PASSWORD_BCRYPT);
        
        // Insert user
        $sql = "INSERT INTO users (username, email, password, full_name) VALUES (?, ?, ?, ?)";
        $result = $this->db->query($sql, [$username, $email, $hashedPassword, $full_name]);
        
        if ($result) {
            return true;
        } else {
            return 'Registration failed';
        }
    }
    
    /**
     * Login user
     */
    public function login($username, $password, $remember = false) {
        // Validate input
        if (empty($username) || empty($password)) {
            return 'Username and password are required';
        }
        
        // Get user by username or email
        $sql = "SELECT * FROM users WHERE username = ? OR email = ?";
        $user = $this->db->single($sql, [$username, $username]);
        
        if (!$user) {
            return 'Invalid credentials';
        }
        
        // Verify password
        if (password_verify($password, $user['password'])) {
            // Set session
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['is_admin'] = $user['is_admin'];
            $_SESSION['logged_in'] = true;
            
            // Handle remember me
            if ($remember) {
                $token = $this->rememberUser($user['id']);
                setcookie('remember_me', $token, time() + 30 * 24 * 60 * 60, '/', '', isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on', true);
            }
            
            return 'Login successful';
        } else {
            return 'Invalid credentials';
        }
    }

    /**
     * Get all profiles for a user
     */
    public function getProfiles($userId) {
        $sql = "SELECT * FROM profiles WHERE user_id = ? ORDER BY created_at ASC";
        return $this->db->fetchAll($sql, [$userId]);
    }

    /**
     * Alias for getProfiles() - Get all profiles for a user
     */
    public function getUserProfiles($userId) {
        return $this->getProfiles($userId);
    }

    /**
     * Get a specific profile
     */
    public function getProfile($profileId) {
        $sql = "SELECT * FROM profiles WHERE id = ?";
        return $this->db->single($sql, [$profileId]);
    }

    /**
     * Create a new profile
     */
    public function createProfile($userId, $name, $isKid = 0, $avatar = null) {
        // Check limit
        if (!$this->canAddProfile($userId)) {
            return 'Profile limit reached for your plan';
        }

        $sql = "INSERT INTO profiles (user_id, name, avatar, is_kid) VALUES (?, ?, ?, ?)";
        if ($this->db->query($sql, [$userId, $name, $avatar, $isKid])) {
            return true;
        }
        return 'Failed to create profile: ' . $this->db->getError();
    }

    /**
     * Update a profile
     */
    public function updateProfileEntity($profileId, $userId, $data) {
        // Verify ownership
        $sql = "SELECT id FROM profiles WHERE id = ? AND user_id = ?";
        if (!$this->db->single($sql, [$profileId, $userId])) {
            return ['success' => false, 'message' => 'Profile not found or access denied'];
        }

        $fields = [];
        $params = [];

        if (isset($data['name'])) {
            $fields[] = "name = ?";
            $params[] = trim($data['name']);
        }

        if (isset($data['is_kid'])) {
            $fields[] = "is_kid = ?";
            $params[] = (int)$data['is_kid'];
        }

        if (isset($data['avatar'])) {
            $fields[] = "avatar = ?";
            $params[] = $data['avatar'];
        }

        if (empty($fields)) {
            return ['success' => false, 'message' => 'No changes to save'];
        }

        $params[] = $profileId;
        $params[] = $userId;

        $sql = "UPDATE profiles SET " . implode(', ', $fields) . " WHERE id = ? AND user_id = ?";
        
        if ($this->db->query($sql, $params)) {
             // Update session if this is the active profile
             if (isset($_SESSION['profile_id']) && $_SESSION['profile_id'] == $profileId) {
                if (isset($data['name'])) $_SESSION['profile_name'] = $data['name'];
                if (isset($data['is_kid'])) $_SESSION['is_kid'] = $data['is_kid'];
                if (isset($data['avatar'])) $_SESSION['profile_avatar'] = $data['avatar'];
             }
            return ['success' => true, 'message' => 'Profile updated successfully'];
        }
        
        return ['success' => false, 'message' => 'Failed to update profile'];
    }

    /**
     * Delete a profile
     */
    public function deleteProfile($profileId, $userId) {
        // Prevent deleting the last profile maybe? Or simplify
        $sql = "DELETE FROM profiles WHERE id = ? AND user_id = ?";
        if ($this->db->query($sql, [$profileId, $userId])) {
            return ['success' => true, 'message' => 'Profile deleted successfully'];
        }
        return ['success' => false, 'message' => 'Failed to delete profile'];
    }

    /**
     * Check if user can add more profiles
     */
    public function canAddProfile($userId) {
        // Admins have no limits
        if ($this->isAdmin() && $this->getCurrentUserId() == $userId) {
            return true;
        }

        require_once __DIR__ . '/Subscription.php';
        $sub = new Subscription();
        $userSub = $sub->getUserSubscription($userId);

        // Get current profile count
        $sql = "SELECT COUNT(*) as count FROM profiles WHERE user_id = ?";
        $result = $this->db->single($sql, [$userId]);
        $currentCount = $result['count'];

        // Default limit for standard/no sub
        $limit = 1;

        if ($userSub && isset($userSub['max_devices'])) {
            // We use max_devices as proxy for max_profiles as per plan
            $limit = $userSub['max_devices'];
        }

        return $currentCount < $limit;
    }
    

    
    /**
     * Check if user is logged in
     */
    public function isLoggedIn() {
        return isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true;
    }
    
    /**
     * Check if user is admin
     */
    public function isAdmin() {
        // First check session
        if (isset($_SESSION['is_admin'])) {
            if ($_SESSION['is_admin'] == 1 || $_SESSION['is_admin'] === true || $_SESSION['is_admin'] === '1') {
                return true;
            }
        }
        
        // If not in session or session says no, check database
        $userId = $this->getCurrentUserId();
        if (!$userId) return false;
        
        $sql = "SELECT is_admin FROM users WHERE id = ?";
        $user = $this->db->single($sql, [$userId]);
        
        if ($user && ($user['is_admin'] == 1 || $user['is_admin'] === '1' || $user['is_admin'] === true)) {
            $_SESSION['is_admin'] = 1; // Sync session
            return true;
        }
        
        return false;
    }
    
    /**
     * Get current user ID
     */
    public function getCurrentUserId() {
        return $_SESSION['user_id'] ?? null;
    }
    
    /**
     * Get current username
     */
    public function getUsername() {
        return $_SESSION['username'] ?? 'User';
    }

    /**
     * Get current user email
     */
    public function getEmail() {
        return $_SESSION['email'] ?? '';
    }

    /**
     * Get user by ID
     */
    public function getUserById($id) {
        $sql = "SELECT id, username, email, full_name, profile_image, is_admin, created_at FROM users WHERE id = ?";
        return $this->db->single($sql, [$id]);
    }
    
    /**
     * Update user profile
     */
    public function updateProfile($userId, $data) {
        $fields = [];
        $params = [];
        
        if (isset($data['full_name'])) {
            $fields[] = "full_name = ?";
            $params[] = $data['full_name'];
        }
        
        if (isset($data['email'])) {
            // Check if email is already used by another user
            $sql = "SELECT id FROM users WHERE email = ? AND id != ?";
            if ($this->db->single($sql, [$data['email'], $userId])) {
                return ['success' => false, 'message' => 'Email already in use'];
            }
            $fields[] = "email = ?";
            $params[] = $data['email'];
        }
        
        if (isset($data['password']) && !empty($data['password'])) {
            $fields[] = "password = ?";
            $params[] = password_hash($data['password'], PASSWORD_BCRYPT);
        }
        
        if (isset($data['profile_image'])) {
            $fields[] = "profile_image = ?";
            $params[] = $data['profile_image'];
        }
        
        if (empty($fields)) {
            return ['success' => false, 'message' => 'No fields to update'];
        }
        
        $params[] = $userId;
        $sql = "UPDATE users SET " . implode(', ', $fields) . " WHERE id = ?";
        
        if ($this->db->query($sql, $params)) {
            return ['success' => true, 'message' => 'Profile updated successfully'];
        } else {
            return ['success' => false, 'message' => 'Update failed'];
        }
    }
    
    /**
     * Get user statistics
     */
    public function getUserStats($userId) {
        $stats = [];
        
        // Get favorites count
        $sql = "SELECT COUNT(*) as count FROM favorites WHERE user_id = ?";
        $result = $this->db->single($sql, [$userId]);
        $stats['favorites'] = $result['count'];
        
        // Get watch history count
        $sql = "SELECT COUNT(*) as count FROM watch_history WHERE user_id = ?";
        $result = $this->db->single($sql, [$userId]);
        $stats['watched'] = $result['count'];
        
        return $stats;
    }
    
    /**
     * Get trial watches remaining for user
     */
    public function getTrialWatchesRemaining($userId = null) {
        $userId = $userId ?? $this->getCurrentUserId();
        if (!$userId) return 0;
        
        $sql = "SELECT trial_watches_remaining FROM users WHERE id = ?";
        $result = $this->db->single($sql, [$userId]);
        return $result ? (int)$result['trial_watches_remaining'] : 0;
    }
    
    /**
     * Check if user has trial watches remaining
     */
    public function hasTrialWatchesRemaining($userId = null) {
        return $this->getTrialWatchesRemaining($userId) > 0;
    }
    
    /**
     * Decrement trial watch count
     */
    public function decrementTrialWatch($userId = null) {
        $userId = $userId ?? $this->getCurrentUserId();
        if (!$userId) return false;
        
        $sql = "UPDATE users SET trial_watches_remaining = GREATEST(trial_watches_remaining - 1, 0) WHERE id = ?";
        return $this->db->query($sql, [$userId]);
    }
    
    /**
     * Check if user can watch content (has subscription or trials)
     */
    public function canWatchContent($userId = null) {
        $userId = $userId ?? $this->getCurrentUserId();
        if (!$userId) return false;
        
        // Admin accounts have unrestricted access
        if ($this->isAdmin()) {
            return true;
        }
        
        // Check if user has active subscription
        require_once __DIR__ . '/Subscription.php';
        $subscription = new Subscription();
        if ($subscription->isSubscriptionActive($userId)) {
            return true;
        }
        
        // Check if user has trial watches remaining
        return $this->hasTrialWatchesRemaining($userId);
    }
    
    /**
     * Login or register user via Google OAuth
     */
    public function loginWithGoogle($googleId, $email, $name, $picture = null) {
        // Check if user exists by Google ID
        $sql = "SELECT * FROM users WHERE google_id = ?";
        $user = $this->db->single($sql, [$googleId]);
        
        if ($user) {
            // Existing Google user - log them in
            $this->setUserSession($user);
            return ['success' => true, 'message' => 'Login successful', 'user' => $user];
        }
        
        // Check if email already exists (account linking)
        $sql = "SELECT * FROM users WHERE email = ?";
        $existingUser = $this->db->single($sql, [$email]);
        
        if ($existingUser) {
            // Link Google account to existing user
            $sql = "UPDATE users SET google_id = ?, oauth_provider = 'google' WHERE id = ?";
            $this->db->query($sql, [$googleId, $existingUser['id']]);
            
            // Refresh user data
            $existingUser['google_id'] = $googleId;
            $existingUser['oauth_provider'] = 'google';
            
            $this->setUserSession($existingUser);
            return ['success' => true, 'message' => 'Account linked successfully', 'user' => $existingUser];
        }
        
        // New user - create account
        $username = $this->generateUsernameFromEmail($email);
        $sql = "INSERT INTO users (username, email, google_id, oauth_provider, full_name, password) 
                VALUES (?, ?, ?, 'google', ?, ?)";
        
        // Use random password for Google users (they won't use it)
        $randomPassword = password_hash(bin2hex(random_bytes(16)), PASSWORD_BCRYPT);
        
        if ($this->db->query($sql, [$username, $email, $googleId, $name, $randomPassword])) {
            $userId = $this->db->lastInsertId();
            $newUser = $this->getUserById($userId);
            $this->setUserSession($newUser);
            return ['success' => true, 'message' => 'Account created successfully', 'new_user' => true, 'user' => $newUser];
        }
        
        return ['success' => false, 'message' => 'Failed to create account'];
    }
    
    /**
     * Generate unique username from email
     */
    private function generateUsernameFromEmail($email) {
        $baseUsername = explode('@', $email)[0];
        $baseUsername = preg_replace('/[^a-zA-Z0-9]/', '', $baseUsername);
        
        $username = $baseUsername;
        $counter = 1;
        
        // Check if username exists and add number if needed
        while (true) {
            $sql = "SELECT id FROM users WHERE username = ?";
            if (!$this->db->single($sql, [$username])) {
                break;
            }
            $username = $baseUsername . $counter;
            $counter++;
        }
        
        return $username;
    }
    
    /**
     * Set user session data
     */
    private function setUserSession($user) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['email'] = $user['email'];
        $_SESSION['is_admin'] = $user['is_admin'];
        $_SESSION['logged_in'] = true;
    }
    
    // ==================== EMAIL VERIFICATION METHODS ====================
    
    /**
     * Generate 6-digit verification code
     */
    public function generateVerificationCode() {
        return str_pad(rand(0, 999999), 6, '0', STR_PAD_LEFT);
    }
    
    /**
     * Send verification code to email
     */
    public function sendVerificationCode($email, $userName = '') {
        // Check if email verification is enabled
        if (!EMAIL_VERIFICATION_ENABLED) {
            return ['success' => true, 'message' => 'Email verification is disabled'];
        }
        
        // Check rate limiting (max 1 email per minute)
        $sql = "SELECT verification_code_sent_at FROM users WHERE email = ?";
        $user = $this->db->single($sql, [$email]);
        
        if ($user && $user['verification_code_sent_at']) {
            $lastSent = strtotime($user['verification_code_sent_at']);
            $now = time();
            $timeDiff = $now - $lastSent;
            
            if ($timeDiff < 60) { // 60 seconds cooldown
                $waitTime = 60 - $timeDiff;
                return ['success' => false, 'message' => "Please wait {$waitTime} seconds before requesting a new code"];
            }
        }
        
        // Generate new code
        $code = $this->generateVerificationCode();
        $expiryTime = date('Y-m-d H:i:s', strtotime('+' . VERIFICATION_CODE_EXPIRY_MINUTES . ' minutes'));
        
        // Update user with new code
        $sql = "UPDATE users SET 
                verification_code = ?, 
                verification_code_expires = ?,
                verification_code_sent_at = NOW()
                WHERE email = ?";
        
        if (!$this->db->query($sql, [$code, $expiryTime, $email])) {
            return ['success' => false, 'message' => 'Failed to generate verification code'];
        }
        
        // Send email
        require_once __DIR__ . '/EmailService.php';
        $emailService = new EmailService();
        
        if ($emailService->sendVerificationEmail($email, $code, $userName)) {
            return ['success' => true, 'message' => 'Verification code sent to your email'];
        } else {
            return ['success' => false, 'message' => 'Failed to send verification email. Please try again.'];
        }
    }
    
    /**
     * Verify email with code
     */
    public function verifyEmail($email, $code) {
        // Validate code format
        if (!preg_match('/^\d{6}$/', $code)) {
            return ['success' => false, 'message' => 'Invalid code format'];
        }
        
        // Get user
        $sql = "SELECT * FROM users WHERE email = ?";
        $user = $this->db->single($sql, [$email]);
        
        if (!$user) {
            return ['success' => false, 'message' => 'User not found'];
        }
        
        // Check if already verified
        if ($user['email_verified'] == 1) {
            return ['success' => false, 'message' => 'Email already verified'];
        }
        
        // Check if code matches
        if ($user['verification_code'] !== $code) {
            return ['success' => false, 'message' => 'Invalid verification code'];
        }
        
        // Check if code has expired
        if (strtotime($user['verification_code_expires']) < time()) {
            return ['success' => false, 'message' => 'Verification code has expired. Please request a new one.'];
        }
        
        // Mark email as verified
        $sql = "UPDATE users SET 
                email_verified = 1,
                verification_code = NULL,
                verification_code_expires = NULL
                WHERE email = ?";
        
        if ($this->db->query($sql, [$email])) {
            // Auto-login the user after verification
            $this->setUserSession($user);
            
            // Send welcome email
            require_once __DIR__ . '/EmailService.php';
            $emailService = new EmailService();
            $emailService->sendWelcomeEmail($email, $user['full_name'] ?: $user['username']);
            
            return ['success' => true, 'message' => 'Email verified successfully! Redirecting...', 'user' => $user];
        } else {
            return ['success' => false, 'message' => 'Verification failed. Please try again.'];
        }
    }
    
    /**
     * Check if email is verified
     */
    public function isEmailVerified($userId = null) {
        $userId = $userId ?? $this->getCurrentUserId();
        if (!$userId) return false;
        
        $sql = "SELECT email_verified FROM users WHERE id = ?";
        $result = $this->db->single($sql, [$userId]);
        
        return $result && $result['email_verified'] == 1;
    }
    
    /**
     * Get user by email
     */
    public function getUserByEmail($email) {
        $sql = "SELECT * FROM users WHERE email = ?";
        return $this->db->single($sql, [$email]);
    }
    
    // ==================== PASSWORD RESET METHODS ====================
    
    /**
     * Send password reset code to email
     */
    public function sendPasswordResetCode($email) {
        // Check if email exists
        $user = $this->getUserByEmail($email);
        
        if (!$user) {
            return ['success' => false, 'message' => 'Email address not found'];
        }
        
        // Check rate limiting (max 1 email per minute)
        if ($user['reset_code_sent_at']) {
            $lastSent = strtotime($user['reset_code_sent_at']);
            $now = time();
            $timeDiff = $now - $lastSent;
            
            if ($timeDiff < 60) { // 60 seconds cooldown
                $waitTime = 60 - $timeDiff;
                return ['success' => false, 'message' => "Please wait {$waitTime} seconds before requesting a new code"];
            }
        }
        
        // Generate new reset code
        $code = $this->generateVerificationCode(); // Reuse the 6-digit generator
        $expiryTime = date('Y-m-d H:i:s', strtotime('+30 minutes')); // 30 minutes expiry
        
        // Update user with reset code
        $sql = "UPDATE users SET 
                reset_code = ?, 
                reset_code_expires = ?,
                reset_code_sent_at = NOW()
                WHERE email = ?";
        
        if (!$this->db->query($sql, [$code, $expiryTime, $email])) {
            return ['success' => false, 'message' => 'Failed to generate reset code'];
        }
        
        // Send email
        require_once __DIR__ . '/EmailService.php';
        $emailService = new EmailService();
        
        if ($emailService->sendPasswordResetEmail($email, $code, $user['full_name'] ?: $user['username'])) {
            return ['success' => true, 'message' => 'Password reset code sent to your email'];
        } else {
            return ['success' => false, 'message' => 'Failed to send reset email. Please try again.'];
        }
    }
    
    /**
     * Verify reset code and update password
     */
    public function resetPassword($email, $code, $newPassword) {
        // Validate inputs
        if (empty($email) || empty($code) || empty($newPassword)) {
            return ['success' => false, 'message' => 'All fields are required'];
        }
        
        // Validate code format
        if (!preg_match('/^\d{6}$/', $code)) {
            return ['success' => false, 'message' => 'Invalid code format'];
        }
        
        // Validate password length
        if (strlen($newPassword) < 6) {
            return ['success' => false, 'message' => 'Password must be at least 6 characters'];
        }
        
        // Get user
        $user = $this->getUserByEmail($email);
        
        if (!$user) {
            return ['success' => false, 'message' => 'User not found'];
        }
        
        // Check if code matches
        if ($user['reset_code'] !== $code) {
            return ['success' => false, 'message' => 'Invalid reset code'];
        }
        
        // Check if code has expired
        if (strtotime($user['reset_code_expires']) < time()) {
            return ['success' => false, 'message' => 'Reset code has expired. Please request a new one.'];
        }
        
        // Hash new password
        $hashedPassword = password_hash($newPassword, PASSWORD_BCRYPT);
        
        // Update password and clear reset code
        $sql = "UPDATE users SET 
                password = ?,
                reset_code = NULL,
                reset_code_expires = NULL,
                reset_code_sent_at = NULL
                WHERE email = ?";
        
        if ($this->db->query($sql, [$hashedPassword, $email])) {
            return ['success' => true, 'message' => 'Password reset successfully!'];
        } else {
            return ['success' => false, 'message' => 'Failed to reset password. Please try again.'];
        }
    }
    // ==================== REMEMBER ME METHODS ====================
    
    /**
     * Remember user login
     */
    public function rememberUser($userId) {
        $selector = bin2hex(random_bytes(6)); // 12 chars
        $validator = bin2hex(random_bytes(32)); // 64 chars
        $hashedValidator = hash('sha256', $validator);
        $expiresAt = date('Y-m-d H:i:s', time() + 30 * 24 * 60 * 60); // 30 days
        
        $sql = "INSERT INTO user_tokens (user_id, selector, hashed_validator, expires_at) VALUES (?, ?, ?, ?)";
        $this->db->query($sql, [$userId, $selector, $hashedValidator, $expiresAt]);
        
        return $selector . ':' . $validator;
    }
    
    /**
     * Login with remember me token
     */
    public function loginWithToken($token) {
        if (!$token || strpos($token, ':') === false) {
            return false;
        }
        
        list($selector, $validator) = explode(':', $token);
        
        $sql = "SELECT * FROM user_tokens WHERE selector = ? AND expires_at > NOW() LIMIT 1";
        $tokenData = $this->db->single($sql, [$selector]);
        
        if (!$tokenData) {
            return false;
        }
        
        if (hash_equals($tokenData['hashed_validator'], hash('sha256', $validator))) {
            // Token is valid, log user in
            $user = $this->getUserById($tokenData['user_id']);
            if ($user) {
                // Set session
                $this->setUserSession($user);
                
                // Refresh token (security practice)
                $this->db->query("DELETE FROM user_tokens WHERE id = ?", [$tokenData['id']]);
                
                // Set new token
                $newToken = $this->rememberUser($user['id']);
                
                // Return new token cookie value
                return $newToken;
            }
        }
        
        return false;
    }
    
    /**
     * Clear remember me tokens
     */
    public function clearRememberTokens($userId) {
        $sql = "DELETE FROM user_tokens WHERE user_id = ?";
        return $this->db->query($sql, [$userId]);
    }
    
    /**
     * Override logout to clear cookies
     */
    public function logout() {
        if ($this->isLoggedIn()) {
            $this->clearRememberTokens($this->getCurrentUserId());
        }
        
        // Clear cookie
        if (isset($_COOKIE['remember_me'])) {
            setcookie('remember_me', '', time() - 3600, '/', '', isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on', true);
            unset($_COOKIE['remember_me']);
        }
        
        session_unset();
        session_destroy();
        return true;
    }
}
?>
