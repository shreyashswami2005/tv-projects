<?php
session_start();

// Simulate logged-in user for testing
$_SESSION['user_id'] = 1; // Simulate user ID

// Include the chatbot API logic
require_once 'chatbot_api.php';
?>
