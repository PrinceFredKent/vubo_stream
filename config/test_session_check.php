<?php
require_once 'config.php';
$params = session_get_cookie_params();
echo "Lifetime: " . $params['lifetime'] . "\n";
echo "GC Maxlifetime: " . ini_get('session.gc_maxlifetime') . "\n";
?>
