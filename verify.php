<?php

session_start();
require_once "classes/User.php"; // Ensure this has token verification logic

$token = preg_replace('/[^a-zA-Z0-9]/', '', $token);
$status = '';
$message = '';

// ✅ Check if token exists
if ($token) {
    $user = new User();
    $result = $user->verifyEmail($token); // Implement this in your User class

    if ($result) {
        $status = 'success';
        $message = "✅ Your email has been successfully verified!";
    } else {
        $status = 'danger';
        $message = "❌ Invalid or expired verification token.";
    }
} else {
    $status = 'warning';
    $message = "⚠️ No verification token provided.";
}
?>

<!doctype html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Email Verification</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    body {
      background: #f4f6f9;
      display: flex;
      align-items: center;
      justify-content: center;
      min-height: 100vh;
      font-family: 'Segoe UI', sans-serif;
    }

    .verify-box {
      background: #ffffff;
      border-radius: 10px;
      padding: 2.5rem 2rem;
      max-width: 450px;
      width: 100%;
      box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
      text-align: center;
    }

    .verify-box h1 {
      font-size: 1.8rem;
      font-weight: bold;
      margin-bottom: 1rem;
      color: #0d6efd;
    }

    .verify-box .status-message {
      font-size: 1.1rem;
      margin-top: 1.5rem;
    }

    .btn-home {
      margin-top: 2rem;
      font-weight: 600;
      padding: 0.6rem 1.2rem;
    }

    .icon-success {
      font-size: 3rem;
      color: #28a745;
    }

    .icon-error {
      font-size: 3rem;
      color: #dc3545;
    }

    .icon-warning {
      font-size: 3rem;
      color: #ffc107;
    }
  </style>
</head>
<body>

<div class="verify-box">
  <h1>Email Verification</h1>

  <?php if ($status === 'success'): ?>
    <div class="icon-success">✔️</div>
  <?php elseif ($status === 'danger'): ?>
    <div class="icon-error">❌</div>
  <?php else: ?>
    <div class="icon-warning">⚠️</div>
  <?php endif; ?>

  <div class="status-message text-<?= $status ?>">
    <?= htmlspecialchars($message) ?>
  </div>

  <a href="login.php" class="btn btn-primary btn-home">Go to Login</a>
</div>

</body>
</html>
