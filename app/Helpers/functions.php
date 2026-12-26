<?php
declare(strict_types=1);

use App\Core\Env;
use App\Core\Request;
use App\Core\Session;

function env(string $key, mixed $default = null): mixed
{
    return Env::get($key, $default);
}

function e(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function base_url(string $path = ''): string
{
    $configured = rtrim((string) env('APP_URL', ''), '/');
    if ($configured !== '' && PHP_SAPI !== 'cli') {
        // Use request scheme/host if APP_URL isn't matching host, otherwise prefer configured path
        $basePath = Request::detectBasePath();
        $scheme = ((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['SERVER_PORT'] ?? null) == 443))
            ? 'https'
            : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? '';
        $root = $host !== '' ? ($scheme . '://' . $host . $basePath) : $configured;
    } elseif ($configured !== '') {
        $root = $configured;
    } else {
        $basePath = Request::detectBasePath();
        $scheme = ((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['SERVER_PORT'] ?? null) == 443))
            ? 'https'
            : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        $root = $scheme . '://' . $host . $basePath;
    }

    $path = ltrim($path, '/');
    return $path === '' ? rtrim($root, '/') : rtrim($root, '/') . '/' . $path;
}

function asset_url(string $path): string
{
    $path = ltrim($path, '/');
    if (str_starts_with($path, 'uploads/')) {
        return base_url('media/' . substr($path, 8));
    }
    if (str_starts_with($path, 'assets/')) {
        return base_url($path);
    }
    return base_url('assets/' . $path);
}

function media_url(?string $path, string $fallbackAsset = 'images/services/default-service.webp'): string
{
    if (empty($path)) {
        return asset_url($fallbackAsset);
    }
    if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
        return $path;
    }
    if (str_starts_with($path, 'assets/')) {
        return base_url($path);
    }
    if (str_starts_with($path, 'uploads/')) {
        return base_url('media/' . substr($path, 8));
    }
    return base_url('media/' . ltrim($path, '/'));
}

function service_image_url(?string $imagePath, string $categorySlug = '', string $genderTarget = 'unisex'): string
{
    if (!empty($imagePath)) {
        return media_url($imagePath);
    }
    if ($genderTarget === 'kids') {
        return asset_url('images/services/kids-haircut.webp');
    }
    $fallback = match ($categorySlug) {
        'mens-haircut' => 'images/services/mens-haircut.webp',
        'beard-grooming' => 'images/services/mens-beard.webp',
        'womens-haircut', 'hair-styling', 'hair-colouring' => 'images/services/womens-haircut.webp',
        'hair-spa' => 'images/services/hair-spa.webp',
        'facial-skincare', 'beauty-treatments' => 'images/services/facial-skin.webp',
        'manicure' => 'images/services/manicure.webp',
        'pedicure' => 'images/services/pedicure.webp',
        'waxing', 'massage-spa' => 'images/services/waxing-spa.webp',
        'bridal-makeup' => 'images/services/bridal-makeup.webp',
        default => $genderTarget === 'men' ? 'images/services/mens-haircut.webp' : 'images/services/womens-haircut.webp',
    };
    return asset_url($fallback);
}

function format_money(float|int|string|null $amount, string $symbol = '₹'): string
{
    $val = (float) ($amount ?? 0);
    return $symbol . number_format($val, 2, '.', ',');
}

function format_date(?string $date, string $format = 'd M Y'): string
{
    if (empty($date)) {
        return '—';
    }
    $ts = strtotime($date);
    return $ts === false ? $date : date($format, $ts);
}

function format_time(?string $time): string
{
    if (empty($time)) {
        return '—';
    }
    $ts = strtotime($time);
    return $ts === false ? $time : date('h:i A', $ts);
}

function normalize_phone(string $phone): string
{
    $digits = preg_replace('/\D+/', '', $phone) ?? '';
    if (strlen($digits) > 10 && str_starts_with($digits, '91')) {
        $digits = substr($digits, 2);
    } elseif (strlen($digits) > 10 && str_starts_with($digits, '0')) {
        $digits = ltrim($digits, '0');
    }
    return $digits;
}

function str_slug(string $text): string
{
    $text = strtolower(trim($text));
    $text = preg_replace('/[^a-z0-9]+/', '-', $text) ?? '';
    return trim($text, '-') ?: 'item-' . bin2hex(random_bytes(3));
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(Session::csrfToken()) . '">';
}

function old(string $key, mixed $default = ''): mixed
{
    return Session::old($key, $default);
}

function is_demo_mode(): bool
{
    return env('APP_ENV', 'production') === 'demo';
}

function current_path(): string
{
    $uri = $_SERVER['REQUEST_URI'] ?? '/';
    $q = strpos($uri, '?');
    $p = $q !== false ? substr($uri, 0, $q) : $uri;
    $bp = Request::detectBasePath();
    if ($bp !== '' && str_starts_with($p, $bp)) {
        $p = substr($p, strlen($bp));
    }
    return '/' . trim($p, '/');
}

function is_active_nav(string $prefix): string
{
    $cur = current_path();
    if ($prefix === $cur) {
        return 'active';
    }
    return str_starts_with($cur, rtrim($prefix, '/') . '/') ? 'active' : '';
}

function status_badge_class(string $status): string
{
    return match (strtolower($status)) {
        'completed', 'paid', 'active', 'approved', 'present', 'verified' => 'bg-success-subtle text-success border border-success-subtle',
        'in_service', 'in_progress', 'checked_in', 'confirmed', 'partial', 'regular' => 'bg-primary-subtle text-primary border border-primary-subtle',
        'booked', 'waiting', 'pending', 'scheduled', 'new', 'on_break' => 'bg-warning-subtle text-warning-emphasis border border-warning-subtle',
        'vip', 'platinum', 'gold' => 'bg-pink-subtle text-pink border border-pink-subtle',
        'cancelled', 'no_show', 'rejected', 'unpaid', 'expired', 'absent', 'failed' => 'bg-danger-subtle text-danger border border-danger-subtle',
        default => 'bg-secondary-subtle text-secondary border border-secondary-subtle',
    };
}
