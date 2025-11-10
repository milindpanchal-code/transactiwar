<?php
require __DIR__ . '/database.php'; // Ensure correct path

function logActivity($user_id, $action) {
    global $conn;  
    $ip_address = $_SERVER['REMOTE_ADDR'];

    // Convert invalid user IDs to NULL
    if ($user_id <= 0 || $user_id === NULL) {
        $user_id = NULL;
    }

    // Prepare SQL statement
    if ($stmt = $conn->prepare("INSERT INTO logs (user_id, action, ip_address) VALUES (?, ?, ?)")) {
        $stmt->bind_param("iss", $user_id, $action, $ip_address);
        $stmt->execute();
        $stmt->close();
    } else {
        error_log("MySQL Error: " . $conn->error);
    }

    // Ensure logs directory exists
    $log_dir = __DIR__ . "/../logs/";
    if (!is_dir($log_dir)) {
        mkdir($log_dir, 0777, true);
    }

    // Write log file
    $log_message = "[" . date("Y-m-d H:i:s") . "] UserID: " . ($user_id ?? 'NULL') . " | Action: $action | IP: $ip_address" . PHP_EOL;
    file_put_contents($log_dir . "activity.log", $log_message, FILE_APPEND);
}
?>
