<?php
/**
 * Google OAuth Callback Handler
 * Handles the OAuth callback from Google and logs in/registers the user
 */
require_once '../config/config.php';
require_once '../config/google_config.php';
require_once '../classes/Database.php';
require_once '../classes/User.php';

// Verify state token (CSRF protection)
if (!isset($_GET['state']) || !isset($_SESSION['google_oauth_state']) || $_GET['state'] !== $_SESSION['google_oauth_state']) {
    header('Location: ../login.php?error=invalid_state');
    exit;
}

// Clear state token
unset($_SESSION['google_oauth_state']);

// Check for authorization code
$code = $_GET['code'] ?? '';
if (!$code) {
    header('Location: ../login.php?error=no_code');
    exit;
}

// Exchange authorization code for access token
$tokenUrl = 'https://oauth2.googleapis.com/token';
$tokenData = [
    'code' => $code,
    'client_id' => GOOGLE_CLIENT_ID,
    'client_secret' => GOOGLE_CLIENT_SECRET,
    'redirect_uri' => GOOGLE_REDIRECT_URI,
    'grant_type' => 'authorization_code'
];

$ch = curl_init($tokenUrl);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($tokenData));
$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($httpCode !== 200) {
    header('Location: ../login.php?error=token_failed');
    exit;
}

$tokenInfo = json_decode($response, true);
if (!isset($tokenInfo['access_token'])) {
    header('Location: ../login.php?error=no_token');
    exit;
}

// Get user info from Google
$userInfoUrl = 'https://www.googleapis.com/oauth2/v2/userinfo';
$ch = curl_init($userInfoUrl);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Authorization: Bearer ' . $tokenInfo['access_token']
]);
$userInfoResponse = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($httpCode !== 200) {
    header('Location: ../login.php?error=userinfo_failed');
    exit;
}

$userInfo = json_decode($userInfoResponse, true);

// Validate required fields
if (!isset($userInfo['id']) || !isset($userInfo['email'])) {
    header('Location: ../login.php?error=invalid_userinfo');
    exit;
}

// Login or register user
$user = new User();
$result = $user->loginWithGoogle(
    $userInfo['id'],
    $userInfo['email'],
    $userInfo['name'] ?? $userInfo['email'],
    $userInfo['picture'] ?? null
);

if ($result['success']) {
    // Get redirect URL or default to index
    $redirect = isset($_SESSION['google_redirect']) ? $_SESSION['google_redirect'] : 'index.php';
    unset($_SESSION['google_redirect']);
    header('Location: ../' . $redirect);
} else {
    header('Location: ../login.php?error=login_failed&message=' . urlencode($result['message']));
}
exit;
?>
