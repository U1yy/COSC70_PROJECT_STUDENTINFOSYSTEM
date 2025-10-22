<?php
session_start();

include 'conn.php';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}

if (!isset($_SESSION['id']) || $_SESSION['role'] !== 'professor') {
    die("Access denied.");
}

$user_id = $_SESSION['id'];

// Fetch existing profile (if any)
$stmt = $pdo->prepare("SELECT * FROM users WHERE user_id = ? AND role = 'professor'");
$stmt->execute([$user_id]);
$profile = $stmt->fetch(PDO::FETCH_ASSOC);

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $first_name = trim($_POST['first_name']);
    $last_name = trim($_POST['last_name']);
    $email = trim($_POST['email']);

    if (!$first_name || !$last_name || !$email) {
        $error = "All fields are required.";
    } else {
        try {
            if ($profile) {
                // Update
                $stmt = $pdo->prepare("UPDATE users SET first_name = ?, last_name = ?, email = ? WHERE user_id = ?");
                $stmt->execute([$first_name, $last_name, $email, $user_id]);
                $message = "Profile updated successfully.";
            } else {
                // Create
                $stmt = $pdo->prepare("INSERT INTO users (user_id, first_name, last_name, email, role) VALUES (?, ?, ?, ?, 'professor')");
                $stmt->execute([$user_id, $first_name, $last_name, $email]);
                $message = "Profile created successfully.";
            }
        } catch(PDOException $e) {
            $error = "Database error: " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Professor Profile</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <div class="container mt-5">
        <h2 class="mb-4">Professor Profile</h2>

        <?php if ($message): ?>
            <div class="alert alert-success"><?php echo $message; ?></div>
        <?php elseif ($error): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>

        <form method="POST">
            <div class="mb-3">
                <label for="first_name" class="form-label">First Name</label>
                <input type="text" class="form-control" name="first_name" id="first_name" value="<?= $profile['first_name'] ?? '' ?>" required>
            </div>
            <div class="mb-3">
                <label for="last_name" class="form-label">last_name</label>
                <input type="text" class="form-control" name="last_name" id="last_name" value="<?= $profile['last_name'] ?? '' ?>" required>
            </div>
            <div class="mb-3">
                <label for="email" class="form-label">Contact Email</label>
                <input type="email" class="form-control" name="email" id="email" value="<?= $profile['email'] ?? '' ?>" required>
            </div>
            <button type="submit" class="btn btn-primary">Save Profile</button>
            <a href="instructor.php" class="btn btn-secondary">Back to Grade Upload</a>
        </form>
    </div>
</body>
</html>
