<?php
require_once '../config/config.php';
require_once '../classes/Database.php';

$db = new Database();
$sql = file_get_contents('feedback_schema.sql');

try {
    $db->query($sql);
    echo "Feedback table created successfully!";
} catch (Exception $e) {
    echo "Error creating table: " . $e->getMessage();
}
?>
