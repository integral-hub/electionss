<?php
ini_set('session.cookie_httponly', 1); // Prevent JavaScript access to cookies
ini_set('session.cookie_secure', 1);   // Only allow cookies over HTTPS
ini_set('session.use_strict_mode', 1); // Prevent session fixation
session_start();
require_once __DIR__."/classes/User.php";
require_once __DIR__."/classes/Vote.php";
require_once __DIR__."/classes/Position.php";
require_once __DIR__."/classes/Candidate.php";

// Ensure voter is logged in
if (!isset($_SESSION['vid']) || $_SESSION['vid'] !== $_SESSION['csrf_token'] || $_SESSION['role'] !== 'voter') {
    header("Location: login.php");
    exit;
}
$user =new User();
$candidateObj = new Candidate();
$userInst =  $user->getUserByEmail($_SESSION['user_email']);
$user_id = $userInst['id'];
$vote = new Vote();

// Get user votes (flat list with position and candidate names)
$userVotes = $vote->getVotesByVoter($user_id);

// Group votes by position for display
$votesByPosition = [];
foreach ($userVotes as $voteEntry) {
    $votesByPosition[$voteEntry['position']][] = $voteEntry['candidate'];
}

// Include header
include __DIR__.'/includes/header.php';
?>

<style>
  /* Header styling */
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

  /* Position container box */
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

  /* Position title styling */
  .position-title {
    text-align: center;
    font-weight: 700;
    font-size: 1.5rem;
    color: #0d6efd;
    margin-bottom: 1.8rem;
    user-select: none;
  }

  /* Candidate card */
  .candidate-card {
    border: 2px solid #28a745;
    border-radius: 10px;
    padding: 1rem;
    text-align: center;
    background-color: #e8f5e9;
    box-shadow: 0 2px 6px rgb(40 167 69 / 0.15);
    max-width: 220px;
    margin: 0 auto;
    user-select: none;
  }

  /* Candidate name */
  .candidate-name {
    font-weight: 700;
    font-size: 1.1rem;
    color: #212529;
    margin-bottom: 0.5rem;
    user-select: text;
  }

  /* Voted badge */
  .badge {
    font-weight: 600;
    user-select: none;
  }

  /* Container for candidates row */
  .candidate-row {
    display: flex;
    flex-wrap: wrap;
    gap: 1.5rem;
    justify-content: center;
  }

  /* Button container */
  .btn-container {
    margin-top: 2rem;
    text-align: center;
  }
</style>

<div class="container mt-5">
  <div class="card shadow border-0">
    <div class="card-body">
      <h3 class="text-center text-primary mb-4 vote-header">MY VOTES</h3>

      <?php if (empty($votesByPosition)): ?>
        <div class="alert alert-warning text-center">
          You have not voted yet.
        </div>
      <?php else: ?>
        <?php foreach ($votesByPosition as $positionName => $candidates): ?>
          <div class="position-box">
            <div class="position-title"><?= htmlspecialchars($positionName) ?></div>
            <div class="candidate-row">
              <?php foreach ($candidates as $candidateName): 
                $c = $candidateObj->getByName($candidateName);
              ?>
                <div class="candidate-card">
                  <img src="<?= htmlspecialchars($c['image'] ?? 'asset/avatar.jpg') ?>" alt="<?= htmlspecialchars($candidateName) ?>" class="candidate-photo" style="height: 140px; object-fit: contain;">
                  <div class="candidate-name"><?= htmlspecialchars($candidateName) ?></div>
                  <span class="badge bg-success mt-1">Voted</span>
                </div>
              <?php endforeach; ?>
            </div>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>

      <div class="btn-container">
        <a href="vote.php" class="btn btn-secondary me-2">← Back to Voting Page</a>
        <a href="logout.php" class="btn btn-danger">Logout</a>
      </div>
    </div>
  </div>
</div>

<?php include 'includes/footer.php'; ?>
