<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

class QueueService
{
    private Database $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    public function addToQueue(int $salonId, int $customerId, array $serviceIds, ?int $staffId = null, string $priority = 'normal', ?string $notes = null): array
    {
        $today = date('Y-m-d');
        return $this->db->transaction(function (Database $db) use ($salonId, $today, $customerId, $serviceIds, $staffId, $priority, $notes) {
            $nextToken = (int) $db->fetchColumn(
                "SELECT COALESCE(MAX(token_number), 0) + 1 FROM walkin_queue WHERE salon_id = ? AND queue_date = ? FOR UPDATE",
                [$salonId, $today]
            );
            $tokenDisplay = 'W-' . str_pad((string) $nextToken, 3, '0', STR_PAD_LEFT);

            $waitingCount = (int) $db->fetchColumn(
                "SELECT COUNT(*) FROM walkin_queue WHERE salon_id = ? AND queue_date = ? AND status IN ('waiting','checked_in')",
                [$salonId, $today]
            );
            $position = $waitingCount + 1;
            $estWait = $this->estimateWaitMinutes($salonId, $today, $position);

            $db->execute(
                "INSERT INTO walkin_queue (salon_id, queue_date, token_number, token_display, customer_id, requested_service_ids, assigned_staff_id, priority, estimated_wait_minutes, queue_position, status, notes)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'waiting', ?)",
                [
                    $salonId,
                    $today,
                    $nextToken,
                    $tokenDisplay,
                    $customerId,
                    json_encode(array_values(array_map('intval', $serviceIds))),
                    $staffId ?: null,
                    in_array($priority, ['normal', 'high', 'vip'], true) ? $priority : 'normal',
                    $estWait,
                    $position,
                    $notes,
                ]
            );

            return [
                'ok'            => true,
                'queue_id'      => $db->lastInsertId(),
                'token_display' => $tokenDisplay,
                'est_wait'      => $estWait,
            ];
        });
    }

    public function estimateWaitMinutes(int $salonId, string $date, int $aheadPosition = 1): int
    {
        $availableStaff = (int) $this->db->fetchColumn(
            "SELECT COUNT(*) FROM staff WHERE salon_id = ? AND employment_status = 'active' AND availability_status = 'available'",
            [$salonId]
        );
        $inServiceCount = (int) $this->db->fetchColumn(
            "SELECT COUNT(*) FROM walkin_queue WHERE salon_id = ? AND queue_date = ? AND status = 'in_service'",
            [$salonId, $date]
        );

        if ($availableStaff > 0 && $aheadPosition <= $availableStaff) {
            return 5; // Immediate or 5 min prep estimate
        }

        $activeStaff = max(1, (int) $this->db->fetchColumn(
            "SELECT COUNT(*) FROM staff WHERE salon_id = ? AND employment_status = 'active' AND availability_status IN ('available','busy')",
            [$salonId]
        ));

        $avgServiceMinutes = 30;
        $effectiveLoad = max(1, $aheadPosition + $inServiceCount - $availableStaff);
        return (int) min(180, max(10, ceil(($effectiveLoad * $avgServiceMinutes) / $activeStaff)));
    }

    public function getQueueBoard(int $salonId, ?string $date = null): array
    {
        $today = $date ?: date('Y-m-d');
        $entries = $this->db->fetchAll(
            "SELECT wq.*, c.full_name AS customer_name, c.phone AS customer_phone, c.segment,
                    st.full_name AS staff_name
             FROM walkin_queue wq
             INNER JOIN customers c ON c.id = wq.customer_id
             LEFT JOIN staff st ON st.id = wq.assigned_staff_id
             WHERE wq.salon_id = ? AND wq.queue_date = ? AND wq.status != 'cancelled'
             ORDER BY FIELD(wq.status, 'in_service', 'checked_in', 'waiting', 'completed'),
                      FIELD(wq.priority, 'vip', 'high', 'normal'), wq.token_number ASC",
            [$salonId, $today]
        );

        $availableStaff = $this->db->fetchAll(
            "SELECT id, full_name, designation FROM staff
             WHERE salon_id = ? AND employment_status = 'active' AND availability_status = 'available'
             ORDER BY full_name ASC",
            [$salonId]
        );

        $waiting = 0;
        $inService = 0;
        $waitSum = 0;
        $currentToken = null;

        foreach ($entries as $e) {
            if (in_array($e['status'], ['waiting', 'checked_in'], true)) {
                $waiting++;
                $waitSum += (int) $e['estimated_wait_minutes'];
            } elseif ($e['status'] === 'in_service') {
                $inService++;
                $currentToken = $e['token_display'];
            }
        }

        return [
            'entries'         => $entries,
            'available_staff' => $availableStaff,
            'stats'           => [
                'waiting_count'    => $waiting,
                'in_service_count' => $inService,
                'available_count'  => count($availableStaff),
                'avg_wait_minutes' => $waiting > 0 ? (int) round($waitSum / $waiting) : 0,
                'current_token'    => $currentToken ?: '—',
            ],
        ];
    }

    public function updateQueueStatus(int $salonId, int $queueId, string $status, ?int $staffId = null): array
    {
        $allowed = ['waiting', 'checked_in', 'in_service', 'completed', 'cancelled'];
        if (!in_array($status, $allowed, true)) {
            return ['ok' => false, 'message' => 'Invalid queue status.'];
        }

        return $this->db->transaction(function (Database $db) use ($salonId, $queueId, $status, $staffId) {
            $entry = $db->fetch("SELECT * FROM walkin_queue WHERE id = ? AND salon_id = ? FOR UPDATE", [$queueId, $salonId]);
            if (!$entry) {
                return ['ok' => false, 'message' => 'Queue entry not found.'];
            }

            $assignedStaff = $staffId ?: ($entry['assigned_staff_id'] ? (int) $entry['assigned_staff_id'] : null);
            $startedAt = $status === 'in_service' ? ($entry['started_at'] ?: date('Y-m-d H:i:s')) : $entry['started_at'];
            $completedAt = $status === 'completed' ? date('Y-m-d H:i:s') : $entry['completed_at'];

            $db->execute(
                "UPDATE walkin_queue SET status = ?, assigned_staff_id = ?, started_at = ?, completed_at = ?
                 WHERE id = ? AND salon_id = ?",
                [$status, $assignedStaff, $startedAt, $completedAt, $queueId, $salonId]
            );

            if ($assignedStaff) {
                if ($status === 'in_service') {
                    $db->execute("UPDATE staff SET availability_status = 'busy' WHERE id = ?", [$assignedStaff]);
                } elseif (in_array($status, ['completed', 'cancelled'], true)) {
                    $db->execute("UPDATE staff SET availability_status = 'available' WHERE id = ?", [$assignedStaff]);
                }
            }

            return ['ok' => true];
        });
    }
}
