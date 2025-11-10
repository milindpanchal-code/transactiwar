<?php
session_start();
require __DIR__ . '/../config/database.php';
require __DIR__ . '/../config/log_activity.php';

// Secure session management
if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

session_regenerate_id(true); // Prevent session fixation attacks

// Generate CSRF token if not set
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$transaction_success = false;
$transaction_status = null;
$latest_transaction = null;
$user_id = $_SESSION['user_id'];

// Handle form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $transaction_status = "CSRF validation failed!";
    } else {
        $receiver_id = trim($_POST['receiver_id']);
        $receiver_username = trim($_POST['receiver_username']);
        $amount = floatval($_POST['amount']);
        $comment = trim($_POST['comment']) ?: "N/A"; // Handle optional comment

        // ✅ Ensure only one of the fields is filled
        if (!empty($receiver_id) && !empty($receiver_username)) {
            $transaction_status = "Error: Please provide either a User ID or Username, not both.";
        } elseif (empty($receiver_id) && empty($receiver_username)) {
            $transaction_status = "Error: Please provide either a User ID or Username.";
        } elseif ($amount <= 0) {
            $transaction_status = "Error: Transfer amount must be greater than zero.";
        } else {
            // ✅ Determine receiver details based on input
            if (!empty($receiver_username)) {
                $stmt = $conn->prepare("SELECT id FROM users WHERE username=?");
                $stmt->bind_param("s", $receiver_username);
            } else {
                $stmt = $conn->prepare("SELECT id FROM users WHERE id=?");
                $stmt->bind_param("i", $receiver_id);
            }

            $stmt->execute();
            $receiver_result = $stmt->get_result();

            if ($receiver_result->num_rows === 0) {
                $transaction_status = "Error: Receiver not found.";
            } else {
                $receiver = $receiver_result->fetch_assoc();
                $receiver_id = $receiver['id'];
                $stmt->close();

                // ✅ Check sender's balance
                $stmt = $conn->prepare("SELECT balance FROM users WHERE id=?");
                $stmt->bind_param("i", $user_id);
                $stmt->execute();
                $result = $stmt->get_result();
                $sender = $result->fetch_assoc();
                $stmt->close();

                // ✅ Ensure sender has enough balance
                if ($sender && $sender['balance'] >= $amount) {
                    $conn->begin_transaction();

                    // ✅ Deduct balance from sender
                    $stmt = $conn->prepare("UPDATE users SET balance = balance - ? WHERE id = ? AND balance >= ?");
                    $stmt->bind_param("dii", $amount, $user_id, $amount);
                    $stmt->execute();

                    if ($stmt->affected_rows === 0) {
                        $conn->rollback();
                        $transaction_status = "Error: Insufficient funds.";
                    } else {
                        $stmt->close();

                        // ✅ Add balance to receiver
                        $stmt = $conn->prepare("UPDATE users SET balance = balance + ? WHERE id = ?");
                        $stmt->bind_param("di", $amount, $receiver_id);
                        $stmt->execute();
                        $stmt->close();

                        // ✅ Insert into transactions table
                        $stmt = $conn->prepare("INSERT INTO transactions (sender_id, receiver_id, amount, comment) VALUES (?, ?, ?, ?)");
                        $stmt->bind_param("iids", $user_id, $receiver_id, $amount, $comment);
                        $stmt->execute();
                        $transaction_id = $stmt->insert_id;
                        $stmt->close();

                        // ✅ Log transaction
                        logActivity($user_id, "Transferred Rs. $amount to User ID: $receiver_id");

                        $conn->commit();
                        header("Location: transfer.php?success=1&tid=$transaction_id");
                        exit();
                    }
                } else {
                    $transaction_status = "Error: Insufficient funds.";
                }
            }
        }
    }
}

// ✅ Fetch the latest transaction for the current user
$stmt = $conn->prepare("
    SELECT t.id, u1.username AS sender, u2.username AS receiver, t.amount, t.comment, t.timestamp 
    FROM transactions t
    JOIN users u1 ON t.sender_id = u1.id
    JOIN users u2 ON t.receiver_id = u2.id
    WHERE t.sender_id = ? OR t.receiver_id = ?
    ORDER BY t.timestamp DESC
    LIMIT 1
");
$stmt->bind_param("ii", $user_id, $user_id);
$stmt->execute();
$latest_transaction = $stmt->get_result()->fetch_assoc();
$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transfer Money | TransactiWar</title>
    <link rel="stylesheet" href="../css/styles.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container">
            <a class="navbar-brand" href="dashboard.php">TransactiWar</a>
            <div class="navbar-nav">
                <a class="nav-link" href="profile.php">Profile</a>
                <a class="nav-link active" href="transfer.php">Transfer Money</a>
                <a class="nav-link" href="transactions.php">Transaction History</a>
                <a class="nav-link" href="users.php">Users</a>
                <a class="nav-link text-danger" href="../auth/logout.php">Logout</a>
            </div>
        </div>
    </nav>

    <div class="container mt-5">
        <div class="card mx-auto" style="max-width: 500px;">
            <div class="card-body">
                <h2 class="text-center">Transfer Money</h2>

                <?php if ($transaction_status): ?>
                    <div class="alert alert-danger text-center"><?php echo $transaction_status; ?></div>
                <?php endif; ?>

                <form action="transfer.php" method="POST">
                    <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">

                    <div class="mb-3">
                        <label class="form-label">Receiver User ID</label>
                        <input type="number" name="receiver_id" class="form-control">
                    </div>
                    <div class="text-center"><strong>OR</strong></div>
                    <div class="mb-3">
                        <label class="form-label">Receiver Username</label>
                        <input type="text" name="receiver_username" class="form-control">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Amount (Rs.)</label>
                        <input type="number" name="amount" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Comment (optional)</label>
                        <input type="text" name="comment" class="form-control">
                    </div>
                    <button type="submit" class="btn btn-primary w-100">Transfer</button>
                </form>
            </div>
        </div>

        <?php if ($latest_transaction): ?>
        <div class="card mx-auto mt-4" style="max-width: 600px;">
            <div class="card-body">
                <h3 class="text-center text-success">Last Transaction</h3>
                <p><strong>From:</strong> <?php echo htmlspecialchars($latest_transaction['sender']); ?></p>
                <p><strong>To:</strong> <?php echo htmlspecialchars($latest_transaction['receiver']); ?></p>
                <p><strong>Amount:</strong> ₹<?php echo number_format($latest_transaction['amount'], 2); ?></p>
                <p><strong>Comment:</strong> <?php echo htmlspecialchars($latest_transaction['comment']); ?></p>
                <p><strong>Date:</strong> <?php echo date("d M Y, H:i", strtotime($latest_transaction['timestamp'])); ?></p>
            </div>
        </div>
        <?php endif; ?>
    </div>
</body>
</html>
