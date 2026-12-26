<?php
declare(strict_types=1);

namespace App\Helpers;

use App\Core\Database;
use App\Core\Request;
use App\Core\Session;

class AuditLogger
{
    public static function log(
        int $salonId,
        string $action,
        string $entityType,
        ?int $entityId = null,
        ?array $oldValues = null,
        ?array $newValues = null,
        ?int $userId = null
    ): void {
        try {
            $db = Database::getInstance();
            $authUser = Session::get('auth_user');
            $uid = $userId ?? ($authUser['id'] ?? null);
            $req = new Request();

            $db->execute(
                "INSERT INTO audit_logs (salon_id, user_id, action, entity_type, entity_id, old_values, new_values, ip_address, user_agent)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)",
                [
                    $salonId,
                    $uid,
                    $action,
                    $entityType,
                    $entityId,
                    $oldValues ? json_encode($oldValues, JSON_UNESCAPED_UNICODE) : null,
                    $newValues ? json_encode($newValues, JSON_UNESCAPED_UNICODE) : null,
                    $req->ip(),
                    $req->userAgent(),
                ]
            );
        } catch (\Throwable) {
            // Do not crash primary flow if audit insert fails
        }
    }
}
