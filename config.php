<?php
// Database configuration
$host = 'localhost';
$user = 'root';
$password = '';
$database = 'orange_store'; // Change to your actual database name

$conn = new mysqli($host, $user, $password, $database);

// Check connection
if ($conn->connect_error) {
	die('Connection failed: ' . $conn->connect_error);
}
// Usage: include this file and use $conn for queries

// ===============================
// Paystack Configuration
// ===============================

// Replace with your real test keys from Paystack Dashboard
define("PAYSTACK_SECRET_KEY", "sk_test_11e67348332cdd39b26c2d7a77b3b4c3517325d5");
define("PAYSTACK_PUBLIC_KEY", "pk_test_6c4ddca4b5a95515134e605b85c537558dae6652");

// Callback URL (for redirect after payment)
define("PAYSTACK_CALLBACK_URL", "http://localhost/orangemodify/save_payment.php");

// Webhook URL (for server-to-server confirmation)
define("PAYSTACK_WEBHOOK_URL", "http://localhost/orangemodify/paystack_webhook.php");






?>
