<?php
//ini_set('session.cookie_httponly', 1); // Prevent JavaScript access to cookies
//ini_set('session.cookie_secure', 1);   // Only allow cookies over HTTPS
//ini_set('session.use_strict_mode', 1); // Prevent session fixation
session_start();
require_once __DIR__ . "/classes/User.php";

$user = new User();
$error = '';

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Handle login form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
                // Set 404 HTTP header
            http_response_code(404);
            // Include the 404 page and exit
            include __DIR__ . '/404.php';
            exit();
        }

    $email     = filter_var(trim($_POST['username'] ?? ''), FILTER_SANITIZE_EMAIL);
    $password = $_POST['password'] ?? '';

    $login = $user->login($email, $password);

    if ($login === true) {
        // Redirect based on role
         $_SESSION['vid'] = $_SESSION['csrf_token'];
        if ($_SESSION['role'] === 'admin') {
            header("Location: admin/");
        } else {
            header("Location: vote.php");
        }
        exit;
    } else {
        $error = $login === "Email not verified" ? "Please verify your email first." : "Invalid username or password.";
    }
}
?>

<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Election System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container mt-5">
    <div class="row justify-content-center">
        <div class="col-md-4">
            <div class="card shadow-sm">
                <div class="card-body">
                    <h3 class="card-title text-center mb-4">Login</h3>
                    <?php if ($error): ?>
                        <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
                    <?php endif; ?>
                    <form method="POST" action="">
                        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                        <div class="mb-3">
                            <label for="username" class="form-label">Username</label>
                            <input type="email" class="form-control" id="username" name="username" required>
                        </div>
                        <div class="mb-3">
                            <label for="password" class="form-label">Password</label>
                            <input type="password" class="form-control" id="password" name="password" required>
                        </div>
                        <button type="submit" class="btn btn-primary w-100">Login</button>
                    </form>
                    <div class="mt-3 text-center">
                        <a href="register.php">Register as Voter</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
</body>
</html>
