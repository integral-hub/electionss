<?php
require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../config.php';

use Cloudinary\Cloudinary;

function uploadToCloudinary($fileTmpPath, $folder = null)
{
    try {
        $cloudinary = new Cloudinary($_ENV['CLOUDINARY_URL']);

        $upload = $cloudinary->uploadApi()->upload($fileTmpPath, [
            'folder' => $folder ?? 'election/candidates'
        ]);

        return $upload['secure_url'] ?? null;
    } catch (Exception $e) {
        error_log("upload error: " . $e->getMessage());
        return null;
    }
}
