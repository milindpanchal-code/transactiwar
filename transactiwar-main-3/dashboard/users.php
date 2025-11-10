<?php
session_start();
require '../config/database.php';

// Secure session management
if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

session_regenerate_id(true); // Prevent session fixation attacks

$search = isset($_GET['search']) ? $_GET['search'] : "";

// Fetch users based on search
if (!empty($search)) {
    $query = "SELECT id, username, email, profile_image FROM users WHERE username LIKE ? OR id = ?";
    $stmt = $conn->prepare($query);
    $searchTerm = "%" . $search . "%";
    $stmt->bind_param("si", $searchTerm, $search);
} else {
    $query = "SELECT id, username, email, profile_image FROM users";
    $stmt = $conn->prepare($query);
}

$stmt->execute();
$users = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>All Users | TransactiWar</title>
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
                <a class="nav-link active" href="users.php">Users</a>
                <a class="nav-link text-danger" href="../auth/logout.php">Logout</a>
            </div>
        </div>
    </nav>

    <div class="container mt-5">
        <h2 class="text-center">All Users</h2>

        <form method="GET" action="users.php" class="d-flex mb-3">
            <input type="text" name="search" class="form-control me-2" placeholder="Search by Username or ID" value="<?php echo htmlspecialchars($search); ?>">
            <button type="submit" class="btn btn-primary">Search</button>
        </form>

        <table class="table table-bordered table-striped">
            <thead class="table-dark">
                <tr>
                    <th>User ID</th>
                    <th>Username</th>
                    <th>Email</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($user = $users->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo $user['id']; ?></td>
                        <td>
                            <a href="view_profile.php?user_id=<?php echo $user['id']; ?>" class="text-decoration-none">
                                <?php echo htmlspecialchars($user['username']); ?>
                            </a>
                        </td>
                        <td><?php echo htmlspecialchars($user['email']); ?></td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</body>
</html>
