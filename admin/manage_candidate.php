<?php
ini_set('session.cookie_httponly', 1); // Prevent JavaScript access to cookies
ini_set('session.cookie_secure', 1);   // Only allow cookies over HTTPS
ini_set('session.use_strict_mode', 1); // Prevent session fixation
session_start();

require_once __DIR__ . "/../classes/Candidate.php";
require_once __DIR__ ."/../classes/Position.php";
require_once __DIR__ ."/../helper/upload.php"; // helper for Cloudinary

if (!isset($_SESSION['vid']) || !isset($_SESSION['user_email']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}

// CSRF token setup
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$candidate = new Candidate();
$position = new Position();
function sanitize_input($data) {
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // CSRF token verification
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        header("Location: ../404.php");
        exit;
    }

    // Add new candidate
    if (isset($_POST['add_candidate'])) {
        $name = sanitize_input($_POST['name']);
        $position_id = filter_var($_POST['position_id'], FILTER_VALIDATE_INT);
        if ($position_id === false) {
            echo "<script>alert('Invalid position selected.');</script>";
            exit;
        }

        $imageUrl = null;
        if (!empty($_FILES['image']['name'])) {
            $imageUrl = uploadToCloudinary($_FILES['image']['tmp_name']);
        }

        $stmt = $candidate->create($name, $position_id, $imageUrl);
        if ($stmt) {
            echo "<script>alert('Candidate added successfully'); window.location='manage_candidate.php';</script>";
        } else {
            echo "<script>alert('Error adding candidate');</script>";
        }
    }

    // Update candidate
    if (isset($_POST['update_candidate'])) {
        $id = filter_var($_POST['id'], FILTER_VALIDATE_INT);
        if ($id === false) {
            echo "<script>alert('Invalid candidate ID.');</script>";
            exit;
        }

        $name = sanitize_input($_POST['name']);
        $position_id = filter_var($_POST['position_id'], FILTER_VALIDATE_INT);
        if ($position_id === false) {
            echo "<script>alert('Invalid position selected.');</script>";
            exit;
        }

        $candidateData = $candidate->getById($id);
        $imageUrl = $candidateData['image'] ?? null;

        if (!empty($_FILES['image']['name'])) {
            $imageUrl = uploadToCloudinary($_FILES['image']['tmp_name']);
        }

        $stmt = $candidate->update($id, $name, $position_id, $imageUrl);
        if ($stmt) {
            echo "<script>alert('Candidate updated successfully'); window.location='manage_candidate.php';</script>";
        } else {
            echo "<script>alert('Error updating candidate');</script>";
        }
    }
}

// Delete candidate - WARNING: Ideally should be POST with CSRF, but kept GET here for minimal changes
if (isset($_GET['delete'])) {
    $delete_id = filter_var($_GET['delete'], FILTER_VALIDATE_INT);
    if ($delete_id !== false) {
        $candidate->delete($delete_id);
    }
    header("Location: manage_candidate.php");
    exit;
}

$candidates = $candidate->getAll();
$positions = $position->getAll();
?>

<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Manage Candidates</title>
    <link rel="stylesheet" href="../style.css">
    <style>
        .navbar {
             position: relative;
             z-index: 1050; 
        }
        .popup {
            z-index: 1040; 
        }

        body { font-family: Arial, sans-serif; background: #f5f5f5; }
        .container { width: 90%; margin: 30px auto; background: #fff; padding: 20px; border-radius: 8px; }
        h2 { margin-bottom: 20px; }
        button { padding: 8px 15px; border: none; border-radius: 5px; cursor: pointer; }
        .btn-add { background: #28a745; color: #fff; }
        .btn-edit { background: #007bff; color: #fff; }
        .btn-delete { background: #dc3545; color: #fff; }
        table { width: 100%; border-collapse: collapse; margin-top: 15px; }
        table th, table td { border: 1px solid #ccc; padding: 10px; text-align: left; }
        table th { background: #eee; }
        .popup { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.6); justify-content: center; align-items: center; }
        .popup-content { background: #fff; padding: 20px; width: 400px; border-radius: 8px; }
        .popup-content input, select { width: 100%; padding: 8px; margin: 8px 0; }
        .close-btn { float: right; cursor: pointer; color: red; font-weight: bold; }
        img.preview { width: 60px; height: 60px; object-fit: cover; border-radius: 6px; }
    </style>
</head>
<body>

<?php include __DIR__. '/../includes/header.php'; ?>
<?php include __DIR__.'/../includes/navbar.php'; ?>

<div class="container">
    <h2>Manage Candidates</h2>
    <button class="btn-add" onclick="openAddPopup()">+ Add Candidate</button>

    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Passport</th>
                <th>Name</th>
                <th>Position</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php $count = 1; foreach ($candidates as $c): ?>
                <tr>
                    <td><?= $count++ ?></td>
                    <td>
                     <img src="<?= htmlspecialchars($c['image'] ?? '../asset/avatar.jpg') ?>" class="preview">      
                    </td>
                    <td><?= htmlspecialchars($c['name']) ?></td>
                    <td><?= htmlspecialchars($c['position']) ?></td>
                    <td>
                        <button class="btn-edit" onclick="openEditPopup(<?= $c['id'] ?>, '<?= addslashes(htmlspecialchars($c['name'])) ?>', <?= $c['position_id'] ?>, '<?= addslashes(htmlspecialchars($c['image'] ?? '')) ?>')">Edit</button>
                        <!--<a href="?delete=<?= $c['id'] ?>" onclick="return confirm('Are you sure?')"><button class="btn-delete">Delete</button></a> -->
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<!-- Add Popup -->
<div id="addPopup" class="popup">
    <div class="popup-content">
        <span class="close-btn" onclick="closeAddPopup()">×</span>
        <h3>Add Candidate</h3>
        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
            <input type="text" name="name" placeholder="Candidate Name" required>
            <select name="position_id" required>
                <option value="">Select Position</option>
                <?php foreach ($positions as $p): ?>
                    <option value="<?= $p['id'] ?>"><?= htmlspecialchars($p['name']) ?></option>
                <?php endforeach; ?>
            </select>
            <input type="file" name="image" accept="image/*">
            <button type="submit" name="add_candidate" class="btn-add">Save</button>
        </form>
    </div>
</div>

<!-- Edit Popup -->
<div id="editPopup" class="popup">
    <div class="popup-content">
        <span class="close-btn" onclick="closeEditPopup()">×</span>
        <h3>Edit Candidate</h3>
        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
            <input type="hidden" name="id" id="edit_id">
            <input type="text" name="name" id="edit_name" required>
            <select name="position_id" id="edit_position" required>
                <?php foreach ($positions as $p): ?>
                    <option value="<?= $p['id'] ?>"><?= htmlspecialchars($p['name']) ?></option>
                <?php endforeach; ?>
            </select>
            <img id="edit_preview" src="" class="preview" alt="Preview"><br>
            <input type="file" name="image" accept="image/*">
            <button type="submit" name="update_candidate" class="btn-edit">Update</button>
        </form>
    </div>
</div>

<script>
function openAddPopup() { document.getElementById('addPopup').style.display = 'flex'; }
function closeAddPopup() { document.getElementById('addPopup').style.display = 'none'; }

function openEditPopup(id, name, position_id, image) {
    document.getElementById('edit_id').value = id;
    document.getElementById('edit_name').value = name;
    document.getElementById('edit_position').value = position_id;
    document.getElementById('edit_preview').src = image || '';
    document.getElementById('editPopup').style.display = 'flex';
}
function closeEditPopup() { document.getElementById('editPopup').style.display = 'none'; }
</script>

</body>
</html>
