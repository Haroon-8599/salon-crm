<?php
declare(strict_types=1);

namespace App\Helpers;

class Uploader
{
    private const ALLOWED_FOLDERS = [
        'branding',
        'services',
        'products',
        'staff',
        'customers',
        'memberships',
    ];

    public static function uploadImage(?array $file, string $folder, int $salonId): array
    {
        if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return ['uploaded' => false, 'path' => null, 'error' => null];
        }

        if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
            return ['uploaded' => false, 'path' => null, 'error' => 'File upload failed with error code ' . $file['error']];
        }

        if (!in_array($folder, self::ALLOWED_FOLDERS, true)) {
            return ['uploaded' => false, 'path' => null, 'error' => 'Invalid upload folder.'];
        }

        $config = require BASE_PATH . '/config/app.php';
        $maxBytes = (int) ($config['uploads']['max_size_bytes'] ?? 5242880);
        if (($file['size'] ?? 0) > $maxBytes || ($file['size'] ?? 0) <= 0) {
            return ['uploaded' => false, 'path' => null, 'error' => 'File must be between 1 byte and 5 MB.'];
        }

        $tmpPath = $file['tmp_name'] ?? '';
        if (!is_uploaded_file($tmpPath) && !is_file($tmpPath)) {
            return ['uploaded' => false, 'path' => null, 'error' => 'Invalid uploaded file reference.'];
        }

        // Strict MIME check using finfo (never trust browser-supplied MIME or extension)
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($tmpPath);
        $allowedMimes = $config['uploads']['allowed_mimes'] ?? [];

        if (!isset($allowedMimes[$mime])) {
            return ['uploaded' => false, 'path' => null, 'error' => 'Unsupported image type. Allowed: JPG, PNG, WebP, ICO.'];
        }

        $ext = $allowedMimes[$mime];
        if ($ext !== 'ico') {
            $imgInfo = @getimagesize($tmpPath);
            if ($imgInfo === false) {
                return ['uploaded' => false, 'path' => null, 'error' => 'File does not appear to be a valid image.'];
            }
        }

        $subDir = $folder . '/salon_' . $salonId;
        $targetDir = BASE_PATH . '/storage/uploads/' . $subDir;
        if (!is_dir($targetDir) && !@mkdir($targetDir, 0755, true)) {
            return ['uploaded' => false, 'path' => null, 'error' => 'Unable to create storage directory.'];
        }

        $filename = bin2hex(random_bytes(16)) . '.' . $ext;
        $destPath = $targetDir . '/' . $filename;

        $moved = is_uploaded_file($tmpPath)
            ? @move_uploaded_file($tmpPath, $destPath)
            : @copy($tmpPath, $destPath);

        if (!$moved) {
            return ['uploaded' => false, 'path' => null, 'error' => 'Failed to save uploaded image.'];
        }

        @chmod($destPath, 0644);
        return [
            'uploaded' => true,
            'path'     => 'uploads/' . $subDir . '/' . $filename,
            'error'    => null,
        ];
    }
}
