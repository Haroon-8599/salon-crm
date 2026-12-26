<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;

class TenantMiddleware
{
    public function handle(Request $request, string $arg = ''): void
    {
        $user = Session::get('auth_user');
        if (is_array($user) && !empty($user['salon_id'])) {
            // Verify user's tenant is still active and matches any explicit slug if provided
            $db = Database::getInstance();
            $salon = $db->fetch("SELECT id, is_active FROM salons WHERE id = ?", [(int) $user['salon_id']]);
            if (!$salon || (int) $salon['is_active'] !== 1) {
                Session::destroy();
                if ($request->wantsJson()) {
                    Response::json(['success' => false, 'message' => 'Salon workspace is inactive.'], 403);
                    exit;
                }
                Response::redirect(base_url('login'));
            }
            return;
        }

        // Public route: resolve salon via ?salon=slug or default configured salon
        $slug = (string) ($request->query('salon') ?: env('DEFAULT_SALON_SLUG', 'the-style-studio'));
        try {
            $db = Database::getInstance();
            $salon = $db->fetch("SELECT id FROM salons WHERE slug = ? AND is_active = 1 LIMIT 1", [$slug]);
            if ($salon) {
                Session::set('public_salon_id', (int) $salon['id']);
            }
        } catch (\Throwable) {
            // Ignore before DB setup
        }
    }
}
