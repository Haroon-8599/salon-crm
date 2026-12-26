<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Core\Request;
use App\Core\Response;
use App\Core\Session;

class AuthMiddleware
{
    public function handle(Request $request, string $arg = ''): void
    {
        $user = Session::get('auth_user');
        if (!is_array($user) || empty($user['id']) || empty($user['salon_id'])) {
            if ($request->wantsJson()) {
                Response::json(['success' => false, 'message' => 'Authentication required.'], 401);
                exit;
            }
            Session::flash('warning', 'Please sign in to continue.');
            Response::redirect(base_url('login'));
        }
    }
}
