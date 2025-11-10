<?php
session_start();
require '../config/database.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

session_regenerate_id(true);

if (!isset($_GET['user_id']) || !is_numeric($_GET['user_id'])) {
    header("Location: users.php");
    exit();
}

$user_id = $_GET['user_id'];

// Fetch user details excluding balance
$stmt = $conn->prepare("SELECT id, username, email, profile_image, bio FROM users WHERE id=?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$stmt->close();

if (!$user) {
    echo "User not found!";
    exit();
}

// Set profile picture (default if none exists)
$profile_picture = !empty($user['profile_image']) ? '../uploads/' . $user['profile_image'] : '../images/default.jpg';

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($user['username']); ?>'s Profile | TransactiWar</title>
    <link rel="stylesheet" href="../css/styles.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container">
            <a class="navbar-brand" href="#">TransactiWar</a>
            <div class="navbar-nav">
                <a class="nav-link" href="dashboard.php">Dashboard</a>
                <a class="nav-link" href="transfer.php">Transfer Money</a>
                <a class="nav-link" href="transactions.php">Transaction History</a>
                <a class="nav-link active" href="users.php">Users</a>
                <a class="nav-link text-danger" href="../auth/logout.php">Logout</a>
            </div>
        </div>
    </nav>

    <div class="container mt-5">
        <h2 class="text-center"><?php echo htmlspecialchars($user['username']); ?>'s Profile</h2>

        <div class="text-center">
            <img src="<?php echo htmlspecialchars($profile_picture); ?>" alt="Profile Picture" class="rounded-circle border" width="150">
        </div>

        <table class="table mt-4">
            <tr>
                <th>User ID</th>
                <td><?php echo $user['id']; ?></td>
            </tr>
            <tr>
                <th>Username</th>
                <td><?php echo htmlspecialchars($user['username']); ?></td>
            </tr>
            <tr>
                <th>Email</th>
                <td><?php echo htmlspecialchars($user['email']); ?></td>
            </tr>
            <tr>
                <th>Bio</th>
                <td><?php echo !empty($user['bio']) ? htmlspecialchars($user['bio']) : "No bio available."; ?></td>
            </tr>
        </table>

        <a href="users.php" class="btn btn-secondary">Back to Users</a>
    </div>
</body>
</html>
