<?php
// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 🔒 Restrict access to admins only
if (!isset($_SESSION['vid']) || !isset($_SESSION['user_email']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}

// Get current page name for active highlighting
$currentPage = basename($_SERVER['PHP_SELF']);
?>

<!-- Bootstrap Navbar -->
<nav class="navbar navbar-expand-lg navbar-dark bg-dark shadow-sm">
    <div class="container-fluid px-4">
        <a class="navbar-brand fw-bold" href="dashboard.php">🗳️ Election Admin</a>

        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#adminNavbar" aria-controls="adminNavbar" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="adminNavbar">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0">

                <li class="nav-item">
                    <a class="nav-link <?= $currentPage === 'index.php' ? 'active' : '' ?>" href="index.php">
                        Dashboard
                    </a>
                </li>

                <li class="nav-item">
                    <a class="nav-link <?= $currentPage === 'manage_user.php' ? 'active' : '' ?>" href="manage_user.php">
                        Manage Voters
                    </a>
                </li>

                <li class="nav-item">
                    <a class="nav-link <?= $currentPage === 'manage_candidate.php' ? 'active' : '' ?>" href="manage_candidate.php">
                        Manage Candidates
                    </a>
                </li>

                <li class="nav-item">
                    <a class="nav-link <?= $currentPage === 'manage_post.php' ? 'active' : '' ?>" href="manage_post.php">
                        Manage Positions
                    </a>
                </li>

            </ul>

            <ul class="navbar-nav">
                <li class="nav-item me-3 text-light">
                    <span class="navbar-text">
                        Welcome, <strong><?= htmlspecialchars($_SESSION['full_name'] ?? 'Admin') ?></strong>
                    </span>
                </li>
                <li class="nav-item">
                    <a class="btn btn-outline-light btn-sm" href="../logout.php">Logout</a>
                </li>
            </ul>
        </div>
    </div>
</nav>
