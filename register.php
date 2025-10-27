<?php
// =======================
// SESSION & SECURITY
// =======================
ini_set('session.cookie_httponly', 1);
ini_set('session.cookie_secure', 1);
ini_set('session.use_strict_mode', 1);
session_start();

require_once "classes/User.php";
require_once "helper/upload.php";

$user = new User();

// =======================
// FLASH MESSAGES
// =======================
$error = $_SESSION['error'] ?? '';
$success = $_SESSION['success'] ?? '';
unset($_SESSION['error'], $_SESSION['success']); // show once

// =======================
// CSRF TOKEN
// =======================
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// =======================
// HANDLE FORM SUBMISSION
// =======================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        http_response_code(404);
        include __DIR__ . '/404.php';
        exit();
    }

    $full_name = htmlspecialchars(trim($_POST['full_name'] ?? ''), ENT_QUOTES, 'UTF-8');
    $email     = filter_var(trim($_POST['email'] ?? ''), FILTER_SANITIZE_EMAIL);
    $password  = $_POST['password'] ?? '';
    $matricno  = preg_replace('/[^A-Za-z0-9]/', '', $_POST['matricno'] ?? '');
    $assoc_id  = preg_replace('/[^A-Za-z0-9]/', '', $_POST['assoc_id'] ?? '');

    // Validation
    if (empty($full_name) || empty($email) || empty($password) || empty($matricno) || empty($assoc_id)) {
        $_SESSION['error'] = "All fields are required.";
    } elseif (strlen($full_name) > 150) {
        $_SESSION['error'] = "Full Name cannot exceed 150 characters.";
    } elseif (strlen($matricno) > 20) {
        $_SESSION['error'] = "Matric Number cannot exceed 20 characters.";
    } elseif (strlen($assoc_id) > 10) {
        $_SESSION['error'] = "FIBSU Receipt No. cannot exceed 10 characters.";
    } elseif (strlen($password) < 8 || strlen($password) > 16) {
        $_SESSION['error'] = "Password must be between 8 and 16 characters.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $_SESSION['error'] = "Invalid email format.";
    } elseif (empty($_FILES['image1']['tmp_name']) || empty($_FILES['image2']['tmp_name'])) {
        $_SESSION['error'] = "Both receipt images are required.";
    } else {
        $maxFileSize = 3 * 1024 * 1024; // 3MB
        if ($_FILES['image1']['size'] > $maxFileSize || $_FILES['image2']['size'] > $maxFileSize) {
            $_SESSION['error'] = "Images must be less than 3MB.";
        } else {
            try {
                $image1_url = uploadToCloudinary($_FILES['image1']['tmp_name'], 'election/users');
                $image2_url = uploadToCloudinary($_FILES['image2']['tmp_name'], 'election/users');

                $result = $user->register($full_name, $email, $password, $matricno, $assoc_id, $image1_url, $image2_url);
                if ($result['success']) {
                    $_SESSION['success'] = "Registration successful! Please check your email to verify your account.";
                    $_SESSION['csrf_token'] = bin2hex(random_bytes(32)); // regenerate CSRF
                } else {
                    $_SESSION['error'] = implode("<br>", $result['errors']);
                }
            } catch (Exception $e) {
                $_SESSION['error'] = "Error: " . $e->getMessage();
            }
        }
    }

    header("Location: " . $_SERVER['PHP_SELF']);
    exit();
}
?>

<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Voter Registration - Election System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container mt-5">
    <div class="row justify-content-center">
        <div class="col-md-6">
            <div class="card shadow-sm">
                <div class="card-body">
                    <h3 class="card-title text-center mb-4">Voter Registration</h3>

                    <?php if ($error): ?>
                        <div class="alert alert-danger fade show" id="alert-message"><?= htmlspecialchars($error) ?></div>
                    <?php endif; ?>
                    <?php if ($success): ?>
                        <div class="alert alert-success fade show" id="alert-message"><?= htmlspecialchars($success) ?></div>
                    <?php endif; ?>

                    <form method="POST" action="" enctype="multipart/form-data">
                        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">

                        <div class="mb-3">
                            <label class="form-label">Full Name</label>
                            <input type="text" class="form-control" name="full_name" maxlength="150" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Matric Number</label>
                            <input type="text" class="form-control" name="matricno" maxlength="20" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Receipt No. (FIBSU)</label>
                            <input type="text" class="form-control" name="assoc_id" maxlength="10" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Email Address</label>
                            <input type="email" class="form-control" name="email" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Password</label>
                            <input type="password" class="form-control" name="password" minlength="8" maxlength="16" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Upload Receipt (FIBSU)</label>
                            <input type="file" class="form-control" name="image1" accept="image/*" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Upload Receipt (SCHOOL FEE)</label>
                            <input type="file" class="form-control" name="image2" accept="image/*" required>
                        </div>

                        <button type="submit" class="btn btn-primary w-100">Register</button>
                    </form>

                    <div class="mt-3 text-center">
                        <a href="login.php">Already have an account? Login</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ✅ Auto-hide alert after 5 seconds -->
<script>
document.addEventListener('DOMContentLoaded', function () {
    const alertBox = document.getElementById('alert-message');
    if (alertBox) {
        setTimeout(() => {
            alertBox.classList.remove('show');
            alertBox.classList.add('fade');
            setTimeout(() => alertBox.remove(), 500); // remove from DOM after fade
        }, 5000); // 5 seconds
    }
});
</script>
</body>
</html>
