<?php
session_start();
require '../config/database.php';
require '../config/log_activity.php';

// Secure session management
if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

session_regenerate_id(true); // Prevent session fixation attacks

$user_id = $_SESSION['user_id'];

// Fetch user details including profile image
$stmt = $conn->prepare("SELECT username, balance, profile_image FROM users WHERE id=?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$stmt->close();

// Set profile picture (default if none exists)
$profile_picture = !empty($user['profile_image']) ? '../uploads/' . $user['profile_image'] : '../images/default.jpg';

// Log user activity
logActivity($user_id, "Accessed Dashboard");

// Fetch last 5 transactions where the user is either sender or receiver
$stmt = $conn->prepare("
    SELECT sender_id, receiver_id, amount, comment, timestamp
    FROM transactions
    WHERE sender_id = ? OR receiver_id = ?
    ORDER BY timestamp DESC
    LIMIT 5
");
$stmt->bind_param("ii", $user_id, $user_id);
$stmt->execute();
$transactions = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard | TransactiWar</title>
    <link rel="stylesheet" href="../css/styles.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container">
            <a class="navbar-brand" href="dashboard.php">TransactiWar</a>
            <div class="navbar-nav">
                <a class="nav-link" href="profile.php">Profile</a>
                <a class="nav-link" href="transfer.php">Transfer Money</a>
                <a class="nav-link" href="transactions.php">Transaction History</a>
                <a class="nav-link" href="users.php">Users</a>
                <a class="nav-link text-danger" href="../auth/logout.php">Logout</a>
            </div>
        </div>
    </nav>

    <div class="container mt-5 text-center">
        <!-- ✅ Display Profile Picture -->
        <div>
            <img src="<?php echo htmlspecialchars($profile_picture); ?>" 
                 alt="Profile Picture" class="rounded-circle border" width="150" height="150">
        </div>
        
        <h2 class="mt-3">Welcome, <?php echo htmlspecialchars($user['username']); ?>!</h2>
        <div class="alert alert-info">
            <strong>Your Balance: ₹<?php echo number_format($user['balance'], 2); ?></strong>
        </div>
    </div>

    <div class="container mt-4">
        <h4>Recent Transactions</h4>
        <table class="table table-bordered table-striped">
            <thead class="table-dark">
                <tr>
                    <th>Type</th>
                    <th>Counterparty ID</th>
                    <th>Amount</th>
                    <th>Comment</th>
                    <th>Date</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($transaction = $transactions->fetch_assoc()): ?>
                    <tr>
                        <td>
                            <?php 
                                if ($transaction['sender_id'] == $user_id) {
                                    echo '<span class="text-danger">Sent</span>';
                                } else {
                                    echo '<span class="text-success">Received</span>';
                                }
                            ?>
                        </td>
                        <td>
                            <?php 
                                echo ($transaction['sender_id'] == $user_id) ? $transaction['receiver_id'] : $transaction['sender_id'];
                            ?>
                        </td>
                        <td>₹<?php echo number_format($transaction['amount'], 2); ?></td>
                        <td><?php echo htmlspecialchars($transaction['comment'] ?: "N/A"); ?></td>
                        <td><?php echo date("d M Y, H:i", strtotime($transaction['timestamp'])); ?></td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</body>
</html>
