<?php
require_once __DIR__ . '/../classes/Database.php';
require_once 'upload.php';

$db = (new Database())->getConnection();

// Fetch next 10 pending uploads
$stmt = $db->query("
    SELECT q.id AS queue_id, q.user_id, q.file_path, q.file_column
    FROM upload_queue q
    WHERE q.status = 'pending'
    ORDER BY q.created_at ASC
    LIMIT 10
");
$jobs = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (!$jobs) {
    echo "No pending uploads.\n";
    exit;
}

foreach ($jobs as $job) {
    $file = __DIR__ . '/' . $job['file_path'];
    if (!file_exists($file)) {
        $db->prepare("UPDATE upload_queue SET status='failed' WHERE id=:id")
           ->execute([':id' => $job['queue_id']]);
        continue;
    }

    try {
        echo "⬆️ Uploading {$job['file_path']}...\n";
        $url = uploadToCloudinary($file, 'election/users');

        if ($url) {
            $update = $db->prepare("
                UPDATE users SET {$job['file_column']} = :url WHERE id = :uid
            ");
            $update->execute([':url' => $url, ':uid' => $job['user_id']]);

            unlink($file);

            $db->prepare("UPDATE upload_queue SET status='done', updated_at=NOW() WHERE id=:id")
               ->execute([':id' => $job['queue_id']]);
        } else {
            throw new Exception("Upload failed");
        }
    } catch (Exception $e) {
        $db->prepare("UPDATE upload_queue SET status='failed', updated_at=NOW() WHERE id=:id")
           ->execute([':id' => $job['queue_id']]);
        echo "⚠️ Failed: {$job['file_path']} (" . $e->getMessage() . ")\n";
    }
}

echo "Scheduler run complete.\n";
