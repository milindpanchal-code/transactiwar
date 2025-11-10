<?php
$host = "db"; // Use "mysql" as host if running in Docker
$username = "user"; 
$password = "password"; 
$database = "transactiwar";

// Create MySQLi connection
$conn = new mysqli($host, $username, $password, $database);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
?>
