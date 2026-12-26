<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;

class RoleMiddleware
{
    public function handle(Request $request, string $arg = ''): void
    {
        $user = Session::get('auth_user');
        $role = $user['role_slug'] ?? '';
        $allowed = array_filter(array_map('trim', explode(',', $arg)));

        if (!in_array($role, $allowed, true)) {
            if ($request->wantsJson()) {
                Response::json(['success' => false, 'message' => 'Forbidden: insufficient permissions.'], 403);
                exit;
            }
            Response::html(View::renderStandalone('errors/403', ['title' => 'Access Denied']), 403);
            exit;
        }
    }
}
