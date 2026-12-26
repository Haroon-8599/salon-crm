<?php
declare(strict_types=1);

namespace App\Core;

use App\Helpers\Branding;

class View
{
    public static function render(string $view, array $data = [], string $layout = 'layouts/app'): string
    {
        $brand = $data['brand'] ?? Branding::current();
        $authUser = $data['authUser'] ?? Session::get('auth_user');
        $csrfToken = Session::csrfToken();
        $flashes = Session::pullFlashes();

        $shared = array_merge([
            'brand'     => $brand,
            'authUser'  => $authUser,
            'csrfToken' => $csrfToken,
            'flashes'   => $flashes,
        ], $data);

        $content = self::renderFile($view, $shared);
        $shared['content'] = $content;
        $output = self::renderFile($layout, $shared);
        Session::clearOldInput();
        return $output;
    }

    public static function renderStandalone(string $view, array $data = []): string
    {
        $brand = $data['brand'] ?? Branding::current();
        $csrfToken = Session::csrfToken();
        $flashes = Session::pullFlashes();

        $shared = array_merge([
            'brand'     => $brand,
            'authUser'  => Session::get('auth_user'),
            'csrfToken' => $csrfToken,
            'flashes'   => $flashes,
        ], $data);

        $output = self::renderFile($view, $shared);
        Session::clearOldInput();
        return $output;
    }

    public static function partial(string $view, array $data = []): string
    {
        return self::renderFile($view, $data);
    }

    private static function renderFile(string $view, array &$data): string
    {
        $file = BASE_PATH . '/app/Views/' . str_replace('.', '/', $view) . '.php';
        if (!is_file($file)) {
            throw new \RuntimeException("View not found: {$view}");
        }

        extract($data, EXTR_SKIP);
        ob_start();
        require $file;
        if (isset($headExtra)) {
            $data['headExtra'] = $headExtra;
        }
        if (isset($scriptsExtra)) {
            $data['scriptsExtra'] = $scriptsExtra;
        }
        return (string) ob_get_clean();
    }
}
