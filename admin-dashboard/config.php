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
?>
