<?php
ini_set('session.cookie_httponly', 1);
ini_set('session.cookie_secure', 1);
ini_set('session.use_strict_mode', 1);
session_start();

require_once __DIR__ . "/../classes/Position.php";

// Ensure admin access
if (!isset($_SESSION['vid']) || !isset($_SESSION['user_email']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}

// ✅ CSRF token setup
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$position = new Position();

function sanitize_input($input) {
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}

// ✅ Add new position
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_position'])) {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        http_response_code(404);
        include __DIR__ . '/../404.php';
        exit();
    }

    $name = sanitize_input($_POST['name']);
    if ($position->create($name)) {
        header("Location: manage_post.php?success=1");
        exit;
    }
}

// ✅ Update position
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_position'])) {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        http_response_code(404);
        include __DIR__ . '/../404.php';
        exit();
    }

    $id = filter_var($_POST['id'], FILTER_VALIDATE_INT);
    $name = sanitize_input($_POST['name']);

    if ($id !== false && $position->update($id, $name)) {
        header("Location: manage_post.php?updated=1");
        exit;
    }
}

// ✅ Delete position (via POST only now)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_position'])) {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        http_response_code(404);
        include __DIR__ . '/../404.php';
        exit();
    }

    $id = filter_var($_POST['delete_id'], FILTER_VALIDATE_INT);
    if ($id !== false && $position->delete($id)) {
        header("Location: manage_post.php?deleted=1");
        exit;
    }
}

$positions = $position->getAll();
?>

<?php include __DIR__. '/../includes/header.php'; ?>
<?php include __DIR__. '/../includes/navbar.php'; ?>

<div class="container mt-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold">Manage Positions</h2>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addPositionModal">
            + Add New Position
        </button>
    </div>

    <!-- ALERT MESSAGES -->
    <?php if (isset($_GET['success'])): ?>
        <div class="alert alert-success">✅ Position added successfully!</div>
    <?php elseif (isset($_GET['updated'])): ?>
        <div class="alert alert-info">✏️ Position updated successfully!</div>
    <?php elseif (isset($_GET['deleted'])): ?>
        <div class="alert alert-danger">🗑️ Position deleted successfully!</div>
    <?php endif; ?>

    <!-- POSITION TABLE -->
    <div class="card shadow-sm">
        <div class="card-body">
            <table class="table table-striped align-middle text-center">
                <thead class="table-dark">
                    <tr>
                        <th>#</th>
                        <th>Position Name</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($positions)): ?>
                        <?php $count=1; foreach ($positions as $index => $pos): ?>
                            <tr>
                                <td><?= $count++ ?></td>
                                <td><?= htmlspecialchars($pos['name']) ?></td>
                                <td>
                                    <!-- Edit Button
                                    <button 
                                        class="btn btn-sm btn-warning edit-btn" 
                                        data-id="<?= $pos['id'] ?>" 
                                        data-name="<?= htmlspecialchars($pos['name']) ?>"
                                        data-bs-toggle="modal" 
                                        data-bs-target="#editPositionModal">
                                        Edit
                                    </button>

                                   Delete Form 
                                    <form method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this position?')">
                                        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                                        <input type="hidden" name="delete_id" value="<?= $pos['id'] ?>">
                                        <button type="submit" name="delete_position" class="btn btn-sm btn-danger">
                                            Delete
                                        </button> -->
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="3" class="text-muted">No positions found.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- ADD POSITION MODAL -->
<div class="modal fade" id="addPositionModal" tabindex="-1" aria-labelledby="addPositionModalLabel" aria-hidden="true">
  <div class="modal-dialog">
    <form method="POST" class="modal-content">
      <div class="modal-header bg-primary text-white">
        <h5 class="modal-title" id="addPositionModalLabel">Add New Position</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
        <div class="mb-3">
          <label for="positionName" class="form-label">Position Name</label>
          <input type="text" class="form-control" id="positionName" name="name" required>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" name="add_position" class="btn btn-primary">Add</button>
      </div>
    </form>
  </div>
</div>

<!-- EDIT POSITION MODAL -->
<div class="modal fade" id="editPositionModal" tabindex="-1" aria-labelledby="editPositionModalLabel" aria-hidden="true">
  <div class="modal-dialog">
    <form method="POST" class="modal-content">
      <div class="modal-header bg-warning">
        <h5 class="modal-title" id="editPositionModalLabel">Edit Position</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
        <input type="hidden" id="editId" name="id">
        <div class="mb-3">
          <label for="editName" class="form-label">Position Name</label>
          <input type="text" class="form-control" id="editName" name="name" required>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" name="update_position" class="btn btn-success">Update</button>
      </div>
    </form>
  </div>
</div>

<script>
// Pass position data into edit modal
document.querySelectorAll('.edit-btn').forEach(btn => {
    btn.addEventListener('click', function() {
        document.getElementById('editId').value = this.dataset.id;
        document.getElementById('editName').value = this.dataset.name;
    });
});
</script>

<?php include '../includes/footer.php'; ?>
