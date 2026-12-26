<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\Session;
use App\Helpers\AuditLogger;
use App\Helpers\Branding;

class AuthService
{
    private Database $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    public function isRateLimited(string $ip, string $identifier): bool
    {
        $config = require BASE_PATH . '/config/app.php';
        $maxAttempts = (int) ($config['security']['login_max_attempts'] ?? 5);
        $lockMinutes = (int) ($config['security']['login_lockout_minutes'] ?? 15);

        $count = (int) $this->db->fetchColumn(
            "SELECT COUNT(*) FROM login_attempts
             WHERE ip_address = ? AND identifier = ? AND was_successful = 0
               AND attempted_at >= DATE_SUB(NOW(), INTERVAL ? MINUTE)",
            [$ip, strtolower($identifier), $lockMinutes]
        );

        return $count >= $maxAttempts;
    }

    public function attemptLogin(string $email, string $password, string $ip, ?int $salonId = null): array
    {
        $identifier = strtolower(trim($email));
        if ($this->isRateLimited($ip, $identifier)) {
            return [
                'ok'      => false,
                'message' => 'Too many failed login attempts. Please wait 15 minutes before trying again.',
            ];
        }

        $sql = "SELECT u.*, r.slug AS role_slug, r.name AS role_name, s.is_active AS salon_active
                FROM users u
                INNER JOIN roles r ON r.id = u.role_id
                INNER JOIN salons s ON s.id = u.salon_id
                WHERE LOWER(u.email) = ?";
        $params = [$identifier];

        if ($salonId !== null) {
            $sql .= " AND u.salon_id = ?";
            $params[] = $salonId;
        }
        $sql .= " LIMIT 1";

        $user = $this->db->fetch($sql, $params);
        $valid = $user && password_verify($password, $user['password_hash']);

        $this->db->execute(
            "INSERT INTO login_attempts (ip_address, identifier, was_successful) VALUES (?, ?, ?)",
            [$ip, $identifier, $valid ? 1 : 0]
        );

        if (!$valid) {
            return ['ok' => false, 'message' => 'Invalid email address or password.'];
        }

        if ($user['status'] !== 'active' || (int) $user['salon_active'] !== 1) {
            return ['ok' => false, 'message' => 'This account or salon workspace is currently inactive.'];
        }

        // Load linked staff_id or customer_id
        $staffId = null;
        $customerId = null;
        if ($user['role_slug'] === 'staff') {
            $staffId = $this->db->fetchColumn(
                "SELECT id FROM staff WHERE salon_id = ? AND user_id = ? LIMIT 1",
                [(int) $user['salon_id'], (int) $user['id']]
            );
        } elseif ($user['role_slug'] === 'customer') {
            $customerId = $this->db->fetchColumn(
                "SELECT id FROM customers WHERE salon_id = ? AND user_id = ? LIMIT 1",
                [(int) $user['salon_id'], (int) $user['id']]
            );
        }

        // Regenerate session ID to prevent session fixation
        Session::regenerate();

        $sessionUser = [
            'id'          => (int) $user['id'],
            'salon_id'    => (int) $user['salon_id'],
            'role_id'     => (int) $user['role_id'],
            'role_slug'   => $user['role_slug'],
            'role_name'   => $user['role_name'],
            'full_name'   => $user['full_name'],
            'email'       => $user['email'],
            'avatar_path' => $user['avatar_path'],
            'staff_id'    => $staffId ? (int) $staffId : null,
            'customer_id' => $customerId ? (int) $customerId : null,
        ];

        Session::set('auth_user', $sessionUser);
        Session::set('public_salon_id', (int) $user['salon_id']);
        Branding::clearCache();

        $this->db->execute(
            "UPDATE users SET last_login_at = NOW(), last_login_ip = ? WHERE id = ?",
            [$ip, (int) $user['id']]
        );

        AuditLogger::log((int) $user['salon_id'], 'login', 'user', (int) $user['id'], null, ['role' => $user['role_slug']], (int) $user['id']);

        return ['ok' => true, 'user' => $sessionUser];
    }

    public function registerCustomer(int $salonId, array $data): array
    {
        $email = strtolower(trim($data['email']));
        $phone = trim($data['phone']);
        $phoneNorm = normalize_phone($phone);

        $existingUser = $this->db->fetch(
            "SELECT id FROM users WHERE salon_id = ? AND LOWER(email) = ?",
            [$salonId, $email]
        );
        if ($existingUser) {
            return ['ok' => false, 'message' => 'An account with this email already exists.'];
        }

        $customerRoleId = (int) $this->db->fetchColumn("SELECT id FROM roles WHERE slug = 'customer'");
        if (!$customerRoleId) {
            return ['ok' => false, 'message' => 'Customer role is not configured.'];
        }

        return $this->db->transaction(function (Database $db) use ($salonId, $customerRoleId, $data, $email, $phone, $phoneNorm) {
            $db->execute(
                "INSERT INTO users (salon_id, role_id, full_name, email, phone, password_hash, status)
                 VALUES (?, ?, ?, ?, ?, ?, 'active')",
                [
                    $salonId,
                    $customerRoleId,
                    $data['full_name'],
                    $email,
                    $phone,
                    password_hash($data['password'], PASSWORD_BCRYPT),
                ]
            );
            $userId = $db->lastInsertId();

            // Link existing customer by normalized phone if found without user_id, else create
            $existingCust = $db->fetch(
                "SELECT id FROM customers WHERE salon_id = ? AND phone_normalized = ? LIMIT 1",
                [$salonId, $phoneNorm]
            );

            if ($existingCust) {
                $db->execute(
                    "UPDATE customers SET user_id = ?, email = COALESCE(email, ?), status = 'active' WHERE id = ?",
                    [$userId, $email, (int) $existingCust['id']]
                );
                $customerId = (int) $existingCust['id'];
            } else {
                $code = 'CUST-' . str_pad((string) random_int(1000, 99999), 5, '0', STR_PAD_LEFT);
                $db->execute(
                    "INSERT INTO customers (salon_id, user_id, customer_code, full_name, phone, phone_normalized, email, segment, status)
                     VALUES (?, ?, ?, ?, ?, ?, ?, 'new', 'active')",
                    [$salonId, $userId, $code, $data['full_name'], $phone, $phoneNorm, $email]
                );
                $customerId = $db->lastInsertId();
            }

            AuditLogger::log($salonId, 'customer_register', 'customer', $customerId, null, ['email' => $email], $userId);
            return ['ok' => true, 'user_id' => $userId, 'customer_id' => $customerId];
        });
    }

    public function createPasswordResetToken(int $salonId, string $email): ?array
    {
        $user = $this->db->fetch(
            "SELECT id, full_name, email FROM users WHERE salon_id = ? AND LOWER(email) = ? AND status = 'active' LIMIT 1",
            [$salonId, strtolower(trim($email))]
        );
        if (!$user) {
            return null;
        }

        $rawToken = bin2hex(random_bytes(24));
        $tokenHash = hash('sha256', $rawToken);
        $expiresAt = date('Y-m-d H:i:s', time() + 3600);

        $this->db->execute(
            "INSERT INTO password_reset_tokens (salon_id, user_id, token_hash, expires_at) VALUES (?, ?, ?, ?)",
            [$salonId, (int) $user['id'], $tokenHash, $expiresAt]
        );

        return [
            'user'       => $user,
            'raw_token'  => $rawToken,
            'expires_at' => $expiresAt,
        ];
    }

    public function resetPasswordWithToken(string $rawToken, string $newPassword): array
    {
        $hash = hash('sha256', trim($rawToken));
        $row = $this->db->fetch(
            "SELECT * FROM password_reset_tokens WHERE token_hash = ? AND used_at IS NULL AND expires_at >= NOW() LIMIT 1",
            [$hash]
        );

        if (!$row) {
            return ['ok' => false, 'message' => 'This password reset link is invalid or has expired.'];
        }

        $this->db->transaction(function (Database $db) use ($row, $newPassword) {
            $db->execute(
                "UPDATE users SET password_hash = ? WHERE id = ?",
                [password_hash($newPassword, PASSWORD_BCRYPT), (int) $row['user_id']]
            );
            $db->execute(
                "UPDATE password_reset_tokens SET used_at = NOW() WHERE id = ?",
                [(int) $row['id']]
            );
        });

        AuditLogger::log((int) $row['salon_id'], 'password_reset', 'user', (int) $row['user_id'], null, null, (int) $row['user_id']);
        return ['ok' => true];
    }

    public static function homePathForRole(string $roleSlug): string
    {
        return match ($roleSlug) {
            'admin'        => '/admin/dashboard',
            'receptionist' => '/receptionist/calendar',
            'staff'        => '/staff/dashboard',
            'customer'     => '/customer/account',
            default        => '/',
        };
    }
}
