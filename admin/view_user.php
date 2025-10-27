<?php
ini_set('session.cookie_httponly', 1); // Prevent JavaScript access to cookies
ini_set('session.cookie_secure', 1);   // Only allow cookies over HTTPS
ini_set('session.use_strict_mode', 1); // Prevent session fixation
session_start();
require_once __DIR__. "/../classes/Database.php";
require_once __DIR__. "/../classes/User.php";

if (!isset($_SESSION['vid']) || !isset($_SESSION['user_email']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}

$userClass = new User();


// ✅ Check email parameter
if (!isset($_GET['email'])) {
    header("Location: manage_user.php");
    exit;
}

$email = $_GET['email'];
$error = '';

// ✅ Handle accreditation toggle
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $status = $_POST['action'];
    $result = $userClass->verifyVoter($email, $status);

    if ($result !== false) {
        header("Location: view_user.php?email=" . urlencode($email));
        exit;
    } else {
        $error = "Failed to update accreditation status.";
    }
}

// ✅ Fetch user data
$user = $userClass->getUserByEmail($email);

if (!$user) {
    echo "<div class='container mt-5 text-center'><h4>User not found.</h4></div>";
    exit;
}
?>

<?php include __DIR__.'/../includes/header.php'; ?>
<?php include __DIR__.'/../includes/navbar.php'; ?>

<div class="container mt-5">
    <div class="card shadow-sm">
        <div class="card-body">
            <h3 class="mb-4 text-center">Voter Details</h3>

            <?php if (!empty($error)): ?>
                <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <div class="row">
                <div class="col-md-6">
                    <p><strong>Full Name:</strong> <?= htmlspecialchars($user['full_name']) ?></p>
                    <p><strong>Email:</strong> <?= htmlspecialchars($user['email']) ?></p>
                    <p><strong>Matric No:</strong> <?= htmlspecialchars($user['matricno']) ?></p>
                    <p><strong>FIBSU No:</strong> <?= htmlspecialchars($user['assoc_id']) ?></p>
                    <p><strong>Voters Status:</strong>
                        <?php
                        switch ($user['is_acredit']) {
                            case 0: echo '<span class="badge bg-warning text-dark">Pending</span>'; break;
                            case 1: echo '<span class="badge bg-primary">Accredited</span>'; break;
                            case 2: echo '<span class="badge bg-danger">Revoked</span>'; break;
                        }
                        ?>
                    </p>
                </div>

                <div class="col-md-6 text-center">
                    <h5>Receipts</h5>
                    <div class="d-flex justify-content-center gap-3 flex-wrap">
                        <?php if (!empty($user['image1'])): ?>
                            <a href="<?= htmlspecialchars($user['image1']) ?>" target="_blank">
                                <img src="<?= htmlspecialchars($user['image1']) ?>" 
                                     alt="Image 1" class="img-thumbnail" style="width: 180px; height: 180px; object-fit: cover;">
                            </a>
                        <?php endif; ?>

                        <?php if (!empty($user['image2'])): ?>
                            <a href="<?= htmlspecialchars($user['image2']) ?>" target="_blank">
                                <img src="<?= htmlspecialchars($user['image2']) ?>" 
                                     alt="Image 2" class="img-thumbnail" style="width: 180px; height: 180px; object-fit: cover;">
                            </a>
                        <?php endif; ?>

                        <?php if (empty($user['image1']) && empty($user['image2'])): ?>
                            <p class="text-muted">No images uploaded.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="mt-4 text-center">
                <form method="POST" action="" class="d-flex justify-content-center gap-3">
                    <input type="hidden" name="email" value="<?= htmlspecialchars($user['email']) ?>">

                    <!-- Accredit Button -->
                    <button type="submit" name="action" value="accredit" class="btn btn-success px-4"
                    <?= $user['is_acredit'] == 1 ? 'disabled' : '' ?>>
                        ✅ Accredit
                    </button>

                    <!-- Revoke Button -->
                    <button type="submit" name="action" value="revoke" class="btn btn-danger px-4"
                    <?= $user['is_acredit'] == 2 ? 'disabled' : '' ?>>
                        ❌ Revoke
                    </button>
                </form>

                <a href="manage_user.php" class="btn btn-secondary mt-3">← Back</a>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
