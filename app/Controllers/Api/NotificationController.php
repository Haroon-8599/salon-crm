<?php
declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Controller;
use App\Core\Request;

class NotificationController extends Controller
{
    public function markAllRead(Request $request): void
    {
        $user = $this->authUser();
        $this->db()->execute(
            "UPDATE notifications SET is_read = 1 WHERE salon_id = ? AND (user_id = ? OR user_id IS NULL)",
            [(int) $user['salon_id'], (int) $user['id']]
        );
        $this->json(['success' => true]);
    }
}
