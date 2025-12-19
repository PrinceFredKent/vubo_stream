<?php
/**
 * Google OAuth Login Initiator
 * Redirects user to Google OAuth consent screen
 */
require_once '../config/config.php';
require_once '../config/google_config.php';

// Store redirect URL if provided
if (isset($_GET['redirect'])) {
    $_SESSION['google_redirect'] = $_GET['redirect'];
}

// Generate and store state token for CSRF protection
$state = bin2hex(random_bytes(16));
$_SESSION['google_oauth_state'] = $state;

// Build Google OAuth URL
$params = [
    'client_id' => GOOGLE_CLIENT_ID,
    'redirect_uri' => GOOGLE_REDIRECT_URI,
    'response_type' => 'code',
    'scope' => GOOGLE_SCOPES,
    'state' => $state,
    'access_type' => 'online',
    'prompt' => 'select_account'
];

$authUrl = 'https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query($params);
header('Location: ' . $authUrl);
exit;
?>
