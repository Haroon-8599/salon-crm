<?php
declare(strict_types=1);

namespace App\Core;

use App\Helpers\Branding;

abstract class Controller
{
    protected function view(string $view, array $data = [], string $layout = 'layouts/app'): void
    {
        if (!isset($data['unreadNotifications']) && $this->authUser()) {
            $data['unreadNotifications'] = $this->loadUnreadNotifications();
        }
        Response::html(View::render($view, $data, $layout));
    }

    protected function json(array $data, int $status = 200): void
    {
        Response::json($data, $status);
    }

    protected function redirect(string $path): void
    {
        $target = str_starts_with($path, 'http') ? $path : base_url($path);
        Response::redirect($target);
    }

    protected function back(string $fallback = '/'): void
    {
        $ref = $_SERVER['HTTP_REFERER'] ?? '';
        if ($ref !== '' && str_starts_with($ref, base_url())) {
            Response::redirect($ref);
        }
        $this->redirect($fallback);
    }

    protected function flash(string $type, string $message): void
    {
        Session::flash($type, $message);
    }

    protected function authUser(): ?array
    {
        $user = Session::get('auth_user');
        return is_array($user) ? $user : null;
    }

    protected function salonId(): int
    {
        $user = $this->authUser();
        if ($user && !empty($user['salon_id'])) {
            return (int) $user['salon_id'];
        }
        $brand = Branding::current();
        return (int) ($brand['salon_id'] ?? 1);
    }

    protected function db(): Database
    {
        return Database::getInstance();
    }

    private function loadUnreadNotifications(): array
    {
        $user = $this->authUser();
        if (!$user) {
            return ['count' => 0, 'items' => []];
        }
        try {
            $db = Database::getInstance();
            $items = $db->fetchAll(
                "SELECT id, category, title, message, link_url, created_at
                 FROM notifications
                 WHERE salon_id = ? AND (user_id = ? OR user_id IS NULL) AND is_read = 0
                 ORDER BY created_at DESC LIMIT 8",
                [(int) $user['salon_id'], (int) $user['id']]
            );
            $count = (int) $db->fetchColumn(
                "SELECT COUNT(*) FROM notifications
                 WHERE salon_id = ? AND (user_id = ? OR user_id IS NULL) AND is_read = 0",
                [(int) $user['salon_id'], (int) $user['id']]
            );
            return ['count' => $count, 'items' => $items];
        } catch (\Throwable) {
            return ['count' => 0, 'items' => []];
        }
    }
}
