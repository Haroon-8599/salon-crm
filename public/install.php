<?php
declare(strict_types=1);

/**
 * Secure Initial Salon & Owner Account Installer
 * Automatically locks once an owner account exists or storage/installed.lock is created.
 */
define('BASE_PATH', dirname(__DIR__));

spl_autoload_register(static function (string $class): void {
    $prefix = 'App\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }
    $file = BASE_PATH . '/app/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
    if (is_file($file)) {
        require_once $file;
    }
});

require_once BASE_PATH . '/app/Helpers/functions.php';

use App\Core\Database;
use App\Core\Env;
use App\Core\Session;

Env::load(BASE_PATH . '/.env');
Session::start();

$lockFile = BASE_PATH . '/storage/installed.lock';
if (is_file($lockFile)) {
    http_response_code(403);
    exit('Installer is locked. Remove storage/installed.lock only if re-initializing an empty database.');
}

$error = null;
$success = null;
$hasOwner = false;

try {
    $db = Database::getInstance();
    $adminCount = (int) $db->fetchColumn(
        "SELECT COUNT(*) FROM users u INNER JOIN roles r ON r.id = u.role_id WHERE r.slug = 'admin'"
    );
    $hasOwner = $adminCount > 0;
} catch (\Throwable $e) {
    $error = 'Database connection or schema not ready. Please import database/schema.sql first and verify .env settings.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$error && !$hasOwner) {
    if (!Session::verifyCsrf($_POST['_csrf'] ?? null)) {
        $error = 'Invalid security token. Please refresh and try again.';
    } else {
        $salonName = trim((string) ($_POST['salon_name'] ?? ''));
        $ownerName = trim((string) ($_POST['owner_name'] ?? ''));
        $email = strtolower(trim((string) ($_POST['email'] ?? '')));
        $phone = trim((string) ($_POST['phone'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');

        if ($salonName === '' || $ownerName === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 8) {
            $error = 'Please provide salon name, owner name, valid email, and a password of at least 8 characters.';
        } else {
            try {
                $db->transaction(function (Database $db) use ($salonName, $ownerName, $email, $phone, $password) {
                    $slug = str_slug($salonName);
                    $existingSalon = $db->fetch("SELECT id FROM salons WHERE slug = ? LIMIT 1", [$slug]);
                    if ($existingSalon) {
                        $salonId = (int) $existingSalon['id'];
                    } else {
                        $db->execute(
                            "INSERT INTO salons (name, slug, email, phone, is_active, is_demo) VALUES (?, ?, ?, ?, 1, 0)",
                            [$salonName, $slug, $email, $phone]
                        );
                        $salonId = $db->lastInsertId();
                        $db->execute(
                            "INSERT INTO salon_settings (salon_id, brand_name) VALUES (?, ?)",
                            [$salonId, $salonName]
                        );
                    }

                    // Ensure base roles exist
                    $roles = [
                        ['admin', 'Salon Owner / Admin'],
                        ['receptionist', 'Receptionist'],
                        ['staff', 'Staff / Stylist'],
                        ['customer', 'Customer'],
                    ];
                    foreach ($roles as [$rSlug, $rName]) {
                        $db->execute(
                            "INSERT IGNORE INTO roles (slug, name) VALUES (?, ?)",
                            [$rSlug, $rName]
                        );
                    }

                    $adminRoleId = (int) $db->fetchColumn("SELECT id FROM roles WHERE slug = 'admin'");
                    $db->execute(
                        "INSERT INTO users (salon_id, role_id, full_name, email, phone, password_hash, status)
                         VALUES (?, ?, ?, ?, ?, ?, 'active')",
                        [$salonId, $adminRoleId, $ownerName, $email, $phone, password_hash($password, PASSWORD_BCRYPT)]
                    );
                });

                @file_put_contents($lockFile, 'Installed on ' . date('c'));
                $success = 'Initial salon workspace and owner account created! You can now sign in.';
                $hasOwner = true;
            } catch (\Throwable $e) {
                $error = 'Setup failed: ' . $e->getMessage();
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Initial Setup — Salon CRM</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light py-5">
<div class="container" style="max-width:520px;">
    <div class="card shadow-sm border-0 rounded-4">
        <div class="card-body p-4 p-md-5">
            <h1 class="h4 fw-bold mb-1">Salon CRM Initial Setup</h1>
            <p class="text-muted small mb-4">Create your salon workspace and initial owner credentials.</p>

            <?php if ($error): ?>
                <div class="alert alert-danger small"><?= e($error) ?></div>
            <?php endif; ?>
            <?php if ($success): ?>
                <div class="alert alert-success small"><?= e($success) ?></div>
                <a href="<?= e(base_url('/login')) ?>" class="btn btn-primary w-100">Go to Sign In</a>
            <?php elseif ($hasOwner): ?>
                <div class="alert alert-info small">An owner account already exists in this database. Please sign in or lock this installer.</div>
                <a href="<?= e(base_url('/login')) ?>" class="btn btn-primary w-100">Go to Sign In</a>
            <?php elseif (!$error): ?>
                <form method="post">
                    <?= csrf_field() ?>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Salon Business Name</label>
                        <input type="text" name="salon_name" class="form-control" placeholder="e.g. Radiance Hair & Spa" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Owner Full Name</label>
                        <input type="text" name="owner_name" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Owner Email</label>
                        <input type="email" name="email" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Phone Number</label>
                        <input type="tel" name="phone" class="form-control" required>
                    </div>
                    <div class="mb-4">
                        <label class="form-label small fw-semibold">Password (min 8 chars)</label>
                        <input type="password" name="password" class="form-control" minlength="8" required>
                    </div>
                    <button type="submit" class="btn btn-primary w-100 py-2">Create Salon &amp; Owner Account</button>
                </form>
            <?php endif; ?>
        </div>
    </div>
</div>
</body>
</html>
