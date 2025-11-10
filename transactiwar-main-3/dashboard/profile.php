<?php
session_start();
require __DIR__ . '/../config/database.php';
require __DIR__ . '/../config/log_activity.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// ✅ Track uploads in the session
if (!isset($_SESSION['uploads_this_session'])) {
    $_SESSION['uploads_this_session'] = 0;
}

$max_uploads_per_session = 2; // Limit per session

// ✅ Fetch user details from the database
$stmt = $conn->prepare("SELECT username, bio, profile_image FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$stmt->close(); // ✅ Close statement after fetching data

if (!$user) {
    session_destroy();
    header("Location: ../login.php");
    exit();
}

// ✅ Set default values
$user['bio'] = $user['bio'] ?? ''; 
$user['profile_image'] = $user['profile_image'] ?? 'default.jpg';

// ✅ Profile update logic
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if ($_SESSION['uploads_this_session'] >= $max_uploads_per_session) {
        die("Upload limit reached! You can only upload 2 images per session.");
    }

    $bio = htmlspecialchars($_POST['bio']);
    $stmt = null; // ✅ Ensure $stmt is properly initialized

    if (!empty($_FILES['profile_image']['name'])) {
        $allowed_types = ['jpg', 'jpeg', 'png'];
        $ext = strtolower(pathinfo($_FILES['profile_image']['name'], PATHINFO_EXTENSION));
        $file_size = $_FILES['profile_image']['size'];

        if (!in_array($ext, $allowed_types)) {
            die("Invalid file type! Only JPG, JPEG, and PNG are allowed.");
        }

        if ($file_size > 2 * 1024 * 1024) { // 2MB Limit
            die("File is too large! Maximum allowed size is 2MB.");
        }

        $target_dir = __DIR__ . "/../uploads/";

        // ✅ Ensure the uploads directory exists
        if (!is_dir($target_dir)) {
            mkdir($target_dir, 0777, true);
        }

        $file_name = uniqid() . "." . $ext;  // Unique filename
        $target_file = $target_dir . $file_name;

        if (move_uploaded_file($_FILES["profile_image"]["tmp_name"], $target_file)) {
            $profile_image = $file_name;  // ✅ Store only the filename in DB

            $stmt = $conn->prepare("UPDATE users SET bio=?, profile_image=? WHERE id=?");
            $stmt->bind_param("ssi", $bio, $profile_image, $user_id);
            $_SESSION['uploads_this_session']++; // ✅ Increment session upload count
        }
    } else {
        $stmt = $conn->prepare("UPDATE users SET bio=? WHERE id=?");
        $stmt->bind_param("si", $bio, $user_id);
    }

    // ✅ Ensure $stmt is always executed if initialized
    if ($stmt) {
        $stmt->execute();
        $stmt->close(); // ✅ Close after execution
    }

    logActivity($user_id, "Updated Profile");
    header("Location: profile.php?success=1");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile | TransactiWar</title>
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

    <div class="container mt-5">
        <h2>Profile</h2>

        <!-- ✅ Display profile image -->
        <div class="mb-3">
            <label>Current Profile Picture:</label><br>
            <img src="<?php echo '../uploads/' . htmlspecialchars($user['profile_image']); ?>" 
                 alt="Profile Picture" class="img-thumbnail" width="150">
        </div>

        <p><strong>Remaining Uploads This Session:</strong> <?php echo $max_uploads_per_session - $_SESSION['uploads_this_session']; ?>/2</p>

        <form action="profile.php" method="POST" enctype="multipart/form-data">
            <label>Bio:</label>
            <input type="text" name="bio" value="<?php echo htmlspecialchars($user['bio']); ?>" class="form-control">
            
            <label>Profile Picture (Max: 2MB):</label>
            <input type="file" name="profile_image" class="form-control">
            
            <button type="submit" class="btn btn-primary mt-3">Update Profile</button>
        </form>
    </div>
</body>
</html>
