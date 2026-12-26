<?php
declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;

class FileController extends Controller
{
    private const PUBLIC_FOLDERS = ['branding', 'services', 'products', 'staff', 'memberships'];

    /**
     * Serve non-sensitive uploaded assets safely (preventing PHP execution).
     */
    public function serveMedia(Request $request, array $params): void
    {
        $subPath = $params['path'] ?? '';
        $parts = explode('/', str_replace('\\', '/', ltrim($subPath, '/')));
        if (count($parts) < 3) {
            http_response_code(404);
            exit;
        }

        $folder = $parts[0];
        if (!in_array($folder, self::PUBLIC_FOLDERS, true)) {
            http_response_code(403);
            exit;
        }

        $safeRelative = implode('/', array_map(static fn($p) => basename($p), $parts));
        $fullPath = BASE_PATH . '/storage/uploads/' . $safeRelative;
        $realBase = realpath(BASE_PATH . '/storage/uploads');
        $realFile = realpath($fullPath);

        if (!$realBase || !$realFile || !str_starts_with($realFile, $realBase) || !is_file($realFile)) {
            http_response_code(404);
            exit;
        }

        $this->streamImage($realFile);
    }

    /**
     * Serve sensitive customer photographs only to authorized staff/admin/receptionist
     * or the owning customer within the same salon.
     */
    public function serveCustomerPhoto(Request $request, array $params): void
    {
        $user = Session::get('auth_user');
        if (!$user) {
            http_response_code(401);
            exit;
        }

        $photoId = (int) ($params['id'] ?? 0);
        $photo = $this->db()->fetch(
            "SELECT cp.*, c.user_id AS customer_user_id
             FROM customer_photos cp
             INNER JOIN customers c ON c.id = cp.customer_id
             WHERE cp.id = ? AND cp.salon_id = ?",
            [$photoId, (int) $user['salon_id']]
        );

        if (!$photo) {
            http_response_code(404);
            exit;
        }

        $role = $user['role_slug'] ?? '';
        if ($role === 'customer' && (int) $photo['customer_user_id'] !== (int) $user['id']) {
            http_response_code(403);
            exit;
        }
        if (!in_array($role, ['admin', 'receptionist', 'staff', 'customer'], true)) {
            http_response_code(403);
            exit;
        }

        $rel = ltrim(str_replace('uploads/', '', $photo['file_path']), '/');
        $fullPath = BASE_PATH . '/storage/uploads/' . $rel;
        $realBase = realpath(BASE_PATH . '/storage/uploads');
        $realFile = realpath($fullPath);

        if (!$realBase || !$realFile || !str_starts_with($realFile, $realBase) || !is_file($realFile)) {
            http_response_code(404);
            exit;
        }

        $this->streamImage($realFile);
    }

    private function streamImage(string $realFile): void
    {
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($realFile) ?: 'application/octet-stream';
        if (!str_starts_with($mime, 'image/')) {
            http_response_code(403);
            exit;
        }
        Response::securityHeaders();
        header('Content-Type: ' . $mime);
        header('Content-Length: ' . (string) filesize($realFile));
        header('Cache-Control: private, max-age=86400');
        readfile($realFile);
        exit;
    }
}
