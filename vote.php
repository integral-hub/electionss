<?php
ini_set('session.cookie_httponly', 1); // Prevent JavaScript access to cookies
ini_set('session.cookie_secure', 1);   // Only allow cookies over HTTPS
ini_set('session.use_strict_mode', 1); // Prevent session fixation
session_start();

require_once __DIR__ . "/classes/User.php";
require_once __DIR__ . "/classes/Vote.php";
require_once __DIR__ . "/classes/Position.php";
require_once __DIR__ . "/classes/Candidate.php";

// ✅ Ensure voter is logged in
if (!isset($_SESSION['vid']) || $_SESSION['vid'] !== $_SESSION['csrf_token'] || $_SESSION['role'] !== 'voter') {
    header("Location: login.php");
    exit;
}

// ✅ CSRF token setup
if (empty($_SESSION['csrf_token'])) {
    http_response_code(404);
    include __DIR__ . '/404.php';
    exit();
}

$vote = new Vote();
$user = new User();
$position = new Position();
$candidate = new Candidate();

$userInst = $user->getUserByEmail($_SESSION['user_email']);
$user_id = $userInst['id'];
$fullName = $userInst['full_name'];

$success = '';
$error = '';
$hasVoted = $vote->hasVoted($user_id);

// ✅ Handle vote submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$hasVoted) {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        http_response_code(404);
        include __DIR__. '/404.php';
        exit();
    }

    if (isset($_POST['votes']) && is_array($_POST['votes'])) {
        $candidate_ids = array_values($_POST['votes']);
        $result = $vote->castVote($user_id, $candidate_ids);

        if ($result['status']) {
            $success = $result['message'];
            $hasVoted = true;
        } else {
            $error = $result['message'];
        }
    } else {
        $error = "Please select at least one candidate per position.";
    }
}

// ✅ Fetch all positions
$positions = $position->getAll();
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Election System - Vote</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
  <link rel="stylesheet" href="../asset/style.css" />
  <style>
    .vote-header {
      background-color: #e9ecef;
      padding: 1rem 1.5rem;
      border-radius: 8px;
      font-weight: 700;
      font-size: 1.8rem;
      box-shadow: 0 2px 6px rgb(0 0 0 / 0.1);
      max-width: 320px;
      margin: 0 auto 2rem;
      user-select: none;
      letter-spacing: 0.03em;
    }

    .position-box {
      border: 2px solid #0d6efd;
      border-radius: 12px;
      padding: 1.5rem 2rem 2rem;
      margin-bottom: 2.5rem;
      background-color: #f9fbfe;
      box-shadow: 0 2px 8px rgb(13 110 253 / 0.1);
      max-width: 900px;
      margin-left: auto;
      margin-right: auto;
    }

    .position-title {
      text-align: center;
      font-weight: 700;
      font-size: 1.5rem;
      color: #0d6efd;
      margin-bottom: 1.8rem;
      user-select: none;
    }

    .candidate-option {
      border: 1.5px solid #dee2e6;
      border-radius: 10px;
      padding: 1rem;
      text-align: center;
      transition: border-color 0.3s ease, box-shadow 0.3s ease;
      background-color: #fff;
      cursor: pointer;
      position: relative;
      height: 100%;
      display: flex;
      flex-direction: column;
      justify-content: flex-start;
      user-select: none;
    }

    .candidate-option:hover {
      border-color: #0d6efd;
      box-shadow: 0 0 12px rgba(13,110,253,0.25);
    }

    .candidate-option input[type="radio"]:checked + img {
      outline: 4px solid #0d6efd;
      outline-offset: 2px;
    }

    .candidate-option input[type="radio"]:checked ~ .badge {
      display: inline-block;
    }

    .candidate-option input[type="radio"] {
      pointer-events: none;
      position: absolute;
      top: 12px;
      right: 12px;
      width: 20px;
      height: 20px;
      z-index: 10;
    }

    .candidate-photo {
      width: 100%;
      height: auto;
      border-radius: 8px;
      object-fit: contain;
      margin-bottom: 0.75rem;
      flex-grow: 1;
      user-select: none;
    }

    .candidate-option .fw-semibold {
      font-weight: 700;
      font-size: 1.1rem;
      color: #212529;
      margin-top: 0.3rem;
      min-height: 2.8rem;
      user-select: text;
    }

    .candidate-option .badge {
      position: absolute;
      bottom: 12px;
      left: 50%;
      transform: translateX(-50%);
      font-weight: 600;
      display: none;
      user-select: none;
    }

    .btn-primary {
      font-weight: 700;
      font-size: 1.1rem;
      padding: 0.65rem 0;
    }

    .instruction-box {
      background-color: #fff3cd;
      border: 1px solid #ffeeba;
      color: #664d03;
      padding: 1rem 1.5rem;
      border-radius: 8px;
      font-weight: 600;
      font-size: 1.1rem;
      text-align: center;
      margin-bottom: 1.5rem;
      max-width: 900px;
      margin-left: auto;
      margin-right: auto;
      user-select: none;
      box-shadow: 0 1px 5px rgb(255 193 7 / 0.3);
    }
  </style>
</head>
<body class="bg-light d-flex flex-column min-vh-100">

<!-- NAVBAR -->
<header class="bg-dark text-white shadow-sm">
  <div class="container-fluid py-3">
    <div class="d-flex justify-content-between align-items-center">
      <h1 class="h4 mb-0">🗳️ Election Portal</h1>
      <nav>
        <ul class="nav">
          <li class="nav-item"><a href="vote.php" class="nav-link text-white"><?= htmlspecialchars($fullName) ?></a></li>
          <li class="nav-item"><a href="logout.php" class="nav-link text-white">Logout</a></li>
        </ul>
      </nav>
    </div>
  </div>
</header>

<!-- MAIN CONTENT -->
<main class="flex-fill">
  <div class="container mt-5">
    <div class="card shadow border-0">
      <div class="card-body">
        <h3 class="text-center text-primary vote-header">Cast Vote</h3>

        <?php if ($error): ?>
          <div class="alert alert-danger text-center"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <?php if ($success): ?>
          <div class="alert alert-success text-center"><?= htmlspecialchars($success) ?></div>
        <?php endif; ?>

        <?php if ($hasVoted): ?>
          <div class="text-center">
            <p class="text-success fw-bold mb-3">✅ You have already voted.</p>
            <a href="preview_votes.php" class="btn btn-outline-primary">View My Votes</a>
          </div>
        <?php else: ?>
          <form method="POST" action="">
            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">

            <?php foreach ($positions as $p): ?>
              <?php 
              $candidates = $candidate->getByPosition($p['id']);
              if (empty($candidates)) continue; // Skip positions without candidates
              ?>
              <div class="position-box">
                <div class="position-title"><?= htmlspecialchars($p['name']) ?></div>
                <div class="row g-3 justify-content-center">
                  <?php foreach ($candidates as $c): ?>
                    <div class="col-6 col-md-4 col-lg-3 d-flex">
                      <label class="candidate-option w-100">
                        <input type="radio"
                               name="votes[<?= $p['id'] ?>]"
                               value="<?= $c['id'] ?>"
                               class="form-check-input"
                               onclick="this.checked=true;"
                               onkeydown="return false;">
                        <img src="<?= htmlspecialchars($c['image'] ?? 'asset/avatar.jpg') ?>"
                             class="candidate-photo"
                             alt="Avatar">
                        <div class="fw-semibold"><?= htmlspecialchars($c['name']) ?></div>
                        <span class="badge bg-secondary mt-2">Selected</span>
                      </label>
                    </div>
                  <?php endforeach; ?>
                </div>
              </div>
            <?php endforeach; ?>

            <div class="instruction-box">
              ⚠️ Please review your selected candidates carefully before submitting your vote. Make sure your choices match your intentions.
            </div>

            <button type="submit" class="btn btn-primary w-100 py-2 fw-bold mt-3">Submit Votes</button>
          </form>
        <?php endif; ?>
      </div>
    </div>
  </div>
</main>

<!-- FOOTER -->
<footer class="bg-dark text-white text-center py-3 mt-auto">
  <div class="container">
    <small>© <?= date('Y') ?> Election System. All rights reserved.</small>
  </div>
</footer>

</body>
</html>
