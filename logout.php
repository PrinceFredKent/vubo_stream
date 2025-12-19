<?php
require_once 'config/config.php';
require_once 'classes/Database.php';
require_once 'classes/User.php';
$user = new User();
// Perform logout
if ($user->isLoggedIn()) {
    $user->logout();
}
// Redirect to home page
header('Location: ' . SITE_URL);
exit;
?>