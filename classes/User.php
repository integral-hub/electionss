<?php
require_once "Database.php";
require_once "Mail.php";

class User {
    private $conn;
    private $baseCacheFile;

    public function __construct() {
        $this->conn = (new Database())->getConnection();
        if (!is_dir(__DIR__ . '/cache')) {
            mkdir(__DIR__ . '/cache', 0755, true);
        }
        $this->baseCacheFile = __DIR__ . '/cache/users_all.cache';
    }

    // ✅ Generate a cache key based on last update
private function getCacheKey() {
    // Get latest vote datetime
    $stmt1 = $this->conn->query("SELECT MAX(created_at) AS last_vote FROM votes");
    $lastVote = $stmt1->fetch(PDO::FETCH_ASSOC)['last_vote'] ?? '0';

    // Get latest is_acredit update time
    $stmt2 = $this->conn->query("SELECT MAX(updated_at) AS last_acredit FROM users WHERE role = 'voter'");
    $lastAcredit = $stmt2->fetch(PDO::FETCH_ASSOC)['last_acredit'] ?? '0';

    // Generate cache key
    return md5($lastVote . $lastAcredit);
}


    // ✅ Fetch and cache all users who voted at least once
    public function cacheAllUsers() {
        $cacheKeyFile = $this->baseCacheFile . '.key';
        $currentKey = $this->getCacheKey();

        // Check if cache exists and key matches
        if (file_exists($this->baseCacheFile) && file_exists($cacheKeyFile)) {
            $cachedKey = file_get_contents($cacheKeyFile);
            if ($cachedKey === $currentKey) {
                return unserialize(file_get_contents($this->baseCacheFile));
            }
        }

        // Fetch fresh data
        $stmt = $this->conn->prepare("
            SELECT DISTINCT u.id, u.full_name, u.email, u.matricno, u.assoc_id, u.is_acredit
            FROM users u
            JOIN votes v ON u.id = v.voter_id
            WHERE u.role = 'voter'
            ORDER BY u.full_name ASC
        ");
        $stmt->execute();
        $users = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Save cache and key
        file_put_contents($this->baseCacheFile, serialize($users));
        file_put_contents($cacheKeyFile, $currentKey);

        return $users;
    }

    // ✅ Filter and paginate cached users
    public function getUsersFromCache($search = '', $status = '', $perPage = 10, $page = 1) {
        $allUsers = $this->cacheAllUsers();
        $filtered = $allUsers;

        // Filter by search
        if ($search) {
            $filtered = array_filter($filtered, fn($u) =>
                str_contains(strtolower($u['full_name']), strtolower($search)) ||
                str_contains(strtolower($u['matricno']), strtolower($search)) ||
                str_contains(strtolower($u['assoc_id']), strtolower($search))
            );
        }

        // Filter by status
        if ($status !== '') {
            $filtered = array_filter($filtered, fn($u) => (string)$u['is_acredit'] === (string)$status);
        }

        // Pagination
        $total = count($filtered);
        $offset = ($page - 1) * $perPage;
        $paged = array_slice($filtered, $offset, $perPage);

        return [
            'data' => $paged,
            'total' => $total,
            'page' => $page,
            'perPage' => $perPage,
            'totalPages' => ceil($total / $perPage)
        ];
    }

    // ✅ Clear cache manually
    public function clearCache() {
        if (file_exists($this->baseCacheFile)) unlink($this->baseCacheFile);
        if (file_exists($this->baseCacheFile . '.key')) unlink($this->baseCacheFile . '.key');
    }

    // ✅ Register a new voter and send email verification
public function register($full_name, $email, $password, $matricno, $assoc_id, $image1 = null, $image2 = null) {
    // Check if email, matricno, or assoc_id already exist
    $checkStmt = $this->conn->prepare("
        SELECT email, matricno, assoc_id FROM users 
        WHERE email = :email OR matricno = :matricno OR assoc_id = :assoc_id
    ");
    $checkStmt->execute([
        ':email' => $email,
        ':matricno' => $matricno,
        ':assoc_id' => $assoc_id
    ]);

    if ($checkStmt->rowCount() > 0) {
        $existing = $checkStmt->fetch(PDO::FETCH_ASSOC);
        $errors = [];

        if ($existing['email'] === $email) {
            $errors[] = "Email already exists.";
        }
        if ($existing['matricno'] === $matricno) {
            $errors[] = "Matric number already exists.";
        }
        if ($existing['assoc_id'] === $assoc_id) {
            $errors[] = "Association ID already exists.";
        }

        return ['success' => false, 'errors' => $errors];
    }

    // Continue with registration
    $hash = password_hash($password, PASSWORD_DEFAULT);
    $token = bin2hex(random_bytes(6)); // Email verification token

    $stmt = $this->conn->prepare("
        INSERT INTO users (full_name, email, pass, matricno, assoc_id, image1, image2, role, is_verified, verify_token)
        VALUES (:full_name, :email, :pass, :matricno, :assoc_id, :image1, :image2, 'voter', 0, :token)
    ");

    $stmt->execute([
        ':full_name' => htmlspecialchars($full_name),
        ':email' => htmlspecialchars($email),
        ':pass' => $hash,
        ':matricno' => htmlspecialchars($matricno),
        ':assoc_id' => $assoc_id,
        ':image1' => $image1,
        ':image2' => $image2,
        ':token' => $token
    ]);

    // Send verification email
$mailSent = (new Mail())
    ->to($email)
    ->from('no-reply@tuwco.org', 'FIBSU')
    ->subject('Verify your email')
    ->body("Hello $full_name,<br><a href='http://tuwco.org/root-aws-election.site/verify.php?token=$token'>Verify Email</a>")
    ->send();

if (!$mailSent) {
    return ['success' => false, 'errors' => ['Failed to send verification email']];
}

    return ['success' => true];
}

    // ✅ Verify email using token
    public function verifyEmail($token) {
        $stmt = $this->conn->prepare("SELECT * FROM users WHERE verify_token = :token");
        $stmt->execute([':token' => $token]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user) {
        $stmt = $this->conn->prepare("UPDATE users SET is_verified = 1 WHERE email = :email AND is_verified = 0");
        $stmt->execute([':email' => $user['email']]);
        return $stmt->rowCount() > 0;  // ✅ only true if row was modified
    }
        return false;
    }

    // ✅ Login user using email
    public function login($email, $password) {
        $stmt = $this->conn->prepare("SELECT * FROM users WHERE email = :email");
        $stmt->execute([':email' => $email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user && password_verify($password, $user['pass'])) {
            if (!$user['is_verified']) {
                return "Email not verified";
            }

            $_SESSION['user_email'] = $user['email'];
            $_SESSION['role'] = $user['role'];
            return true;
        }
        return false;
    }

    // ✅ Verify (accredit) voter by email
public function verifyVoter($email, $action = null)
{
    // Get current accreditation status
    $stmt = $this->conn->prepare("SELECT id, is_acredit FROM users WHERE email = :email AND role = 'voter'");
    $stmt->execute([':email' => $email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        return false; // user not found
    }

    // Determine new status based on action
    if ($action === 'accredit') {
        $newStatus = 1; // Accredited
    } elseif ($action === 'revoke') {
        $newStatus = 2; // Revoked
    } else {
        // Default toggle if no action provided
        $newStatus = $user['is_acredit'] == 1 ? 2 : 1;
    }

    // Update user accreditation
    $updateUser = $this->conn->prepare("
        UPDATE users SET is_acredit = :status WHERE id = :id
    ");
    $updateUser->execute([
        ':status' => $newStatus,
        ':id' => $user['id']
    ]);

    // Also update is_valid in votes table for this voter
    $updateVotes = $this->conn->prepare("
        UPDATE votes SET is_valid = :status WHERE voter_id = :voter_id
    ");
    $updateVotes->execute([
        ':status' => $newStatus == 1 ? 1 : 0, // only valid if accredited
        ':voter_id' => $user['id']
    ]);

    return $newStatus;
}



    // ✅ Get user info by email
    public function getUserByEmail($email) {
        $stmt = $this->conn->prepare("
            SELECT id, full_name, email, matricno, assoc_id, image1, image2, role, is_verified, is_acredit 
            FROM users WHERE email = :email
        ");
        $stmt->execute([':email' => $email]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // ✅ Check if user is admin
    public function isAdmin($email) {
        $stmt = $this->conn->prepare("SELECT role FROM users WHERE email = :email");
        $stmt->execute([':email' => $email]);
        $role = $stmt->fetchColumn();
        return $role === 'admin';
    }

    // ✅ Get all verified users
    public function getAllUsers() {
        $stmt = $this->conn->query("
            SELECT full_name, matricno, assoc_id, email, image1, image2, is_verified, is_acredit 
            FROM users
            WHERE role != 'admin'
            ORDER BY full_name ASC
        ");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // ✅ Get total users count
    public function getTotalUsers() {
        $stmt = $this->conn->query("SELECT COUNT(*) AS total FROM users WHERE role != 'admin'");
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result ? $result['total'] : 0;
    }

    // ✅ Get total verified users
    public function getTotalVerifiedUsers() {
        $stmt = $this->conn->query("SELECT COUNT(*) AS total FROM users WHERE is_verified = 1 AND role != 'admin'");
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result ? $result['total'] : 0;
    }

    // ✅ Get total accredited voters
    public function getTotalAccreditedVoters() {
        $stmt = $this->conn->query("SELECT COUNT(*) AS total FROM users WHERE is_acredit = 1");
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result ? $result['total'] : 0;
    }

    // ✅ Logout
    public function logout() {
        session_unset();
        session_destroy();
    }
}
?>
