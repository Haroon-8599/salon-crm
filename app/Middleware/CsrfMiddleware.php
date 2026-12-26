<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Core\Request;
use App\Core\Response;
use App\Core\Session;

class CsrfMiddleware
{
    public function handle(Request $request, string $arg = ''): void
    {
        if (in_array($request->method(), ['GET', 'HEAD', 'OPTIONS'], true)) {
            return;
        }

        $token = $request->header('X-CSRF-Token') ?? $request->input('_csrf');
        if (!Session::verifyCsrf(is_string($token) ? $token : null)) {
            if ($request->wantsJson()) {
                Response::json(['success' => false, 'message' => 'Security token expired or invalid. Please refresh the page.'], 419);
                exit;
            }
            Session::flash('error', 'Your security token expired. Please try again.');
            $ref = $_SERVER['HTTP_REFERER'] ?? base_url('login');
            Response::redirect($ref);
        }
    }
}
