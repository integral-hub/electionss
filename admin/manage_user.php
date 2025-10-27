<?php

ini_set('session.cookie_httponly', 1); // Prevent JavaScript access to cookies
ini_set('session.cookie_secure', 1);   // Only allow cookies over HTTPS
ini_set('session.use_strict_mode', 1); // Prevent session fixation
session_start();
require_once __DIR__. "/../classes/Database.php";
require_once __DIR__. "/../classes/User.php";
require_once __DIR__. "/../classes/Vote.php";

// ✅ Ensure only admin access
if (!isset($_SESSION['vid']) || !isset($_SESSION['user_email']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}

$userClass = new User();
$vote = new Vote();

// ✅ Get counts
$totalUsers = $userClass->getTotalVerifiedUsers();
$totalVotes = $vote->getTotalVotes();

// ✅ Handle search, filter, pagination
$search = $_GET['search'] ?? '';
$status = $_GET['status'] ?? '';
$perPage = (int)($_GET['perPage'] ?? 10);
$page = max(1, (int)($_GET['page'] ?? 1));

// ✅ Fetch users from cache with filter & pagination
$usersData = $userClass->getUsersFromCache($search, $status, $perPage, $page);
$users = $usersData['data'];
$totalFilteredUsers = $usersData['total'];
$totalPages = $usersData['totalPages'];
$offset = ($page - 1) * $perPage;
?>

<?php include __DIR__. '/../includes/header.php'; ?>
<?php include __DIR__. '/../includes/navbar.php'; ?>

<div class="container mt-5">
    <h2 class="text-center mb-4">Manage Voters</h2>

    <div class="row mb-4">
        <div class="col-md-6">
            <div class="card bg-info text-white shadow-sm">
                <div class="card-body text-center">
                    <h4>Total Registered Voters</h4>
                    <h2><?= htmlspecialchars($totalUsers) ?></h2>
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="card bg-success text-white shadow-sm">
                <div class="card-body text-center">
                    <h4>Total Voters <span style="color: black;">(without Revoked)</span></h4>
                    <h2><?= htmlspecialchars($totalVotes) ?></h2>
                </div>
            </div>
        </div>
    </div>

    <!-- Search & Filters -->
    <div class="card shadow-sm mb-4">
        <div class="card-body">
            <form method="GET" class="row g-3 align-items-end">
                <div class="col-md-4">
                    <label for="search" class="form-label">Search</label>
                    <input type="text" name="search" id="search" class="form-control" value="<?= htmlspecialchars($search) ?>" placeholder="Name, Matric No, FIBSU No, Email">
                </div>
                <div class="col-md-3">
                    <label for="status" class="form-label">Status</label>
                    <select name="status" id="status" class="form-select">
                        <option value="">All</option>
                        <option value="0" <?= $status === '0' ? 'selected' : '' ?>>Pending</option>
                        <option value="1" <?= $status === '1' ? 'selected' : '' ?>>Accredited</option>
                        <option value="2" <?= $status === '2' ? 'selected' : '' ?>>Revoked</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label for="perPage" class="form-label">Per Page</label>
                    <select name="perPage" id="perPage" class="form-select">
                        <?php foreach ([5,10,20,50] as $num): ?>
                            <option value="<?= $num ?>" <?= $perPage === $num ? 'selected' : '' ?>><?= $num ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <button type="submit" class="btn btn-primary w-100">Filter</button>
                </div>
            </form>
        </div>
    </div>

    <!-- User Table -->
    <div class="card shadow-sm">
        <div class="card-body">
            <h4 class="mb-4 text-center">Voters List</h4>

            <table class="table table-bordered table-striped align-middle">
                <thead class="table-dark">
                    <tr>
                        <th>#</th>
                        <th>Full Name</th>
                        <th>Matric No</th>
                        <th>FIBSU No</th>
                        <th>Voter Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($users)): ?>
                        <?php foreach ($users as $index => $usr): ?>
                            <tr>
                                <td><?= $offset + $index + 1 ?></td>
                                <td><?= htmlspecialchars($usr['full_name']) ?></td>
                                <td><?= htmlspecialchars($usr['matricno']) ?></td>
                                <td><?= htmlspecialchars($usr['assoc_id']) ?></td>
                                <td>
                                    <?php if ($usr['is_acredit'] === 1): ?>
                                        <span class="badge bg-primary">Accredited</span>
                                    <?php elseif ($usr['is_acredit'] === 2): ?>
                                        <span class="badge bg-danger">Revoked</span>
                                    <?php else: ?>
                                        <span class="badge bg-warning text-dark">Pending</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <a href="view_user.php?email=<?= urlencode($usr['email']) ?>" class="btn btn-sm btn-outline-primary">
                                        View
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" class="text-center text-muted">No users found.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>

            <!-- Pagination -->
            <?php if ($totalPages > 1): ?>
                <nav>
                    <ul class="pagination justify-content-center">
                        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                            <li class="page-item <?= $i == $page ? 'active' : '' ?>">
                                <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page'=>$i])) ?>"><?= $i ?></a>
                            </li>
                        <?php endfor; ?>
                    </ul>
                </nav>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
