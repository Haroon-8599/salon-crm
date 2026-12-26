<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Helpers\AuditLogger;

class BookingService
{
    private Database $db;
    private AvailabilityService $availability;

    public function __construct()
    {
        $this->db = Database::getInstance();
        $this->availability = new AvailabilityService();
    }

    public function createAppointment(int $salonId, array $payload, ?int $actorUserId = null): array
    {
        $customerId = (int) ($payload['customer_id'] ?? 0);
        $rawServiceIds = array_map('intval', $payload['service_ids'] ?? []);
        $serviceIds = array_values(array_unique(array_filter($rawServiceIds, static fn($id) => $id > 0)));
        $date = (string) ($payload['appointment_date'] ?? '');
        $startTime = substr((string) ($payload['start_time'] ?? ''), 0, 5) . ':00';
        $staffId = !empty($payload['staff_id']) ? (int) $payload['staff_id'] : null;
        $source = $payload['booking_source'] ?? 'reception';
        $idempotencyKey = $payload['idempotency_key'] ?? null;

        if ($customerId <= 0 || empty($serviceIds) || !$date || strlen($startTime) !== 8) {
            return ['ok' => false, 'message' => 'Customer, services, date and time are required.'];
        }
        if (count($rawServiceIds) !== count($serviceIds)) {
            return ['ok' => false, 'message' => 'Duplicate or invalid services detected in selection.'];
        }
        if ($date < date('Y-m-d') && $source === 'online') {
            return ['ok' => false, 'message' => 'Cannot book appointments in the past.'];
        }

        if ($idempotencyKey) {
            $dup = $this->db->fetch(
                "SELECT id, booking_ref FROM appointments WHERE salon_id = ? AND idempotency_key = ? LIMIT 1",
                [$salonId, $idempotencyKey]
            );
            if ($dup) {
                return ['ok' => true, 'appointment_id' => (int) $dup['id'], 'booking_ref' => $dup['booking_ref'], 'duplicate' => true];
            }
        }

        $placeholders = implode(',', array_fill(0, count($serviceIds), '?'));
        $services = $this->db->fetchAll(
            "SELECT * FROM services WHERE salon_id = ? AND id IN ({$placeholders}) AND is_active = 1",
            array_merge([$salonId], $serviceIds)
        );
        if (count($services) !== count($serviceIds)) {
            return ['ok' => false, 'message' => 'One or more selected services are unavailable.'];
        }

        $totalDuration = 0;
        $estimatedTotal = 0.0;
        foreach ($services as $srv) {
            $totalDuration += (int) $srv['duration_minutes'];
            $price = (!empty($srv['discounted_price']) && (float) $srv['discounted_price'] > 0)
                ? (float) $srv['discounted_price']
                : (float) $srv['base_price'];
            $estimatedTotal += $price;
        }

        $endTimestamp = strtotime($date . ' ' . $startTime) + ($totalDuration * 60);
        $endTime = date('H:i:s', $endTimestamp);

        $settings = $this->db->fetch("SELECT booking_requires_approval FROM salon_settings WHERE salon_id = ?", [$salonId]);
        $requiresApproval = ($source === 'online' && !empty($settings['booking_requires_approval']));

        return $this->db->transaction(function (Database $db) use (
            $salonId, $customerId, $services, $date, $startTime, $endTime,
            $totalDuration, $estimatedTotal, $staffId, $source, $idempotencyKey,
            $requiresApproval, $payload, $actorUserId
        ) {
            // Verify customer belongs to salon
            $cust = $db->fetch("SELECT id, full_name, phone, email FROM customers WHERE id = ? AND salon_id = ?", [$customerId, $salonId]);
            if (!$cust) {
                return ['ok' => false, 'message' => 'Invalid customer for this salon.'];
            }

            // Pick or verify staff atomically
            $chosenStaffId = $staffId;
            if ($chosenStaffId !== null) {
                if (!$this->availability->isStaffAvailableForSlot($salonId, $chosenStaffId, $date, $startTime, $endTime)) {
                    $alternatives = $this->availability->getAvailableSlots($salonId, $date, $totalDuration, null, array_column($services, 'id'));
                    $altList = [];
                    foreach ($alternatives as $slot) {
                        if ($slot['time'] === $startTime && !empty($slot['available_staff'])) {
                            $altList = $slot['available_staff'];
                            break;
                        }
                    }
                    $msg = 'Selected stylist is no longer available at ' . format_time($startTime) . '.';
                    if (!empty($altList)) {
                        $msg .= ' Available stylists for this slot: ' . implode(', ', array_column($altList, 'name')) . '.';
                    }
                    return ['ok' => false, 'message' => $msg, 'alternatives' => $altList];
                }
            } else {
                $candidates = $this->availability->getEligibleStaffForServices($salonId, array_column($services, 'id'));
                foreach ($candidates as $cand) {
                    if ($this->availability->isStaffAvailableForSlot($salonId, (int) $cand['id'], $date, $startTime, $endTime)) {
                        $chosenStaffId = (int) $cand['id'];
                        break;
                    }
                }
                if ($chosenStaffId === null) {
                    return ['ok' => false, 'message' => 'No stylist is available for that date and time slot.'];
                }
            }

            $ref = 'APT-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(2)));
            $status = $requiresApproval ? 'booked' : ($source === 'walk_in' ? 'checked_in' : 'confirmed');
            $approvalStatus = $requiresApproval ? 'pending' : 'approved';

            $db->execute(
                "INSERT INTO appointments (salon_id, booking_ref, idempotency_key, customer_id, primary_staff_id, appointment_date, start_time, end_time, total_duration_minutes, estimated_total, booking_source, status, approval_status, notes, checked_in_at, created_by)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
                [
                    $salonId,
                    $ref,
                    $idempotencyKey,
                    $customerId,
                    $chosenStaffId,
                    $date,
                    $startTime,
                    $endTime,
                    $totalDuration,
                    $estimatedTotal,
                    $source,
                    $status,
                    $approvalStatus,
                    $payload['notes'] ?? null,
                    $status === 'checked_in' ? date('Y-m-d H:i:s') : null,
                    $actorUserId,
                ]
            );
            $appointmentId = $db->lastInsertId();

            foreach ($services as $srv) {
                $unitPrice = (!empty($srv['discounted_price']) && (float) $srv['discounted_price'] > 0)
                    ? (float) $srv['discounted_price']
                    : (float) $srv['base_price'];

                $db->execute(
                    "INSERT INTO appointment_services (salon_id, appointment_id, service_id, staff_id, service_name, unit_price, tax_rate, duration_minutes, status)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending')",
                    [
                        $salonId,
                        $appointmentId,
                        (int) $srv['id'],
                        $chosenStaffId,
                        $srv['name'],
                        $unitPrice,
                        (float) $srv['tax_rate'],
                        (int) $srv['duration_minutes'],
                    ]
                );
            }

            $db->execute(
                "INSERT INTO appointment_status_history (salon_id, appointment_id, old_status, new_status, changed_by, remarks)
                 VALUES (?, ?, NULL, ?, ?, ?)",
                [$salonId, $appointmentId, $status, $actorUserId, 'Appointment created via ' . $source]
            );

            // Notify reception/assigned staff in-app
            $staffUserId = $db->fetchColumn("SELECT user_id FROM staff WHERE id = ?", [$chosenStaffId]);
            $db->execute(
                "INSERT INTO notifications (salon_id, user_id, customer_id, category, title, message, link_url)
                 VALUES (?, ?, ?, 'appointment', ?, ?, ?)",
                [
                    $salonId,
                    $staffUserId ?: null,
                    $customerId,
                    'New Appointment: ' . $ref,
                    $cust['full_name'] . ' booked for ' . format_date($date) . ' at ' . format_time($startTime),
                    '/receptionist/calendar?date=' . $date,
                ]
            );

            AuditLogger::log($salonId, 'create_appointment', 'appointment', $appointmentId, null, ['ref' => $ref, 'date' => $date, 'time' => $startTime], $actorUserId);

            return [
                'ok'             => true,
                'appointment_id' => $appointmentId,
                'booking_ref'    => $ref,
                'staff_id'       => $chosenStaffId,
                'status'         => $status,
                'estimated_total'=> $estimatedTotal,
                'duration'       => $totalDuration,
            ];
        });
    }

    public function updateStatus(int $salonId, int $appointmentId, string $newStatus, ?int $actorUserId = null, ?string $remarks = null): array
    {
        $allowed = ['booked', 'confirmed', 'checked_in', 'waiting', 'in_service', 'completed', 'cancelled', 'no_show'];
        if (!in_array($newStatus, $allowed, true)) {
            return ['ok' => false, 'message' => 'Invalid appointment status.'];
        }

        return $this->db->transaction(function (Database $db) use ($salonId, $appointmentId, $newStatus, $actorUserId, $remarks) {
            $appt = $db->fetch("SELECT * FROM appointments WHERE id = ? AND salon_id = ? FOR UPDATE", [$appointmentId, $salonId]);
            if (!$appt) {
                return ['ok' => false, 'message' => 'Appointment not found.'];
            }

            $updates = ["status = ?"];
            $params = [$newStatus];

            if ($newStatus === 'checked_in' && empty($appt['checked_in_at'])) {
                $updates[] = "checked_in_at = NOW()";
            } elseif ($newStatus === 'in_service') {
                $updates[] = "started_at = COALESCE(started_at, NOW())";
                if (!empty($appt['primary_staff_id'])) {
                    $db->execute("UPDATE staff SET availability_status = 'busy' WHERE id = ?", [(int) $appt['primary_staff_id']]);
                }
            } elseif ($newStatus === 'completed') {
                $updates[] = "completed_at = COALESCE(completed_at, NOW())";
                $db->execute("UPDATE appointment_services SET status = 'completed', completed_at = COALESCE(completed_at, NOW()) WHERE appointment_id = ? AND status != 'cancelled'", [$appointmentId]);
                if (!empty($appt['primary_staff_id'])) {
                    $db->execute("UPDATE staff SET availability_status = 'available' WHERE id = ?", [(int) $appt['primary_staff_id']]);
                }
            } elseif (in_array($newStatus, ['cancelled', 'no_show'], true)) {
                if ($remarks) {
                    $updates[] = "cancellation_reason = ?";
                    $params[] = $remarks;
                }
                if (!empty($appt['primary_staff_id'])) {
                    $db->execute("UPDATE staff SET availability_status = 'available' WHERE id = ?", [(int) $appt['primary_staff_id']]);
                }
            }

            $params[] = $appointmentId;
            $params[] = $salonId;
            $db->execute("UPDATE appointments SET " . implode(', ', $updates) . " WHERE id = ? AND salon_id = ?", $params);

            $db->execute(
                "INSERT INTO appointment_status_history (salon_id, appointment_id, old_status, new_status, changed_by, remarks)
                 VALUES (?, ?, ?, ?, ?, ?)",
                [$salonId, $appointmentId, $appt['status'], $newStatus, $actorUserId, $remarks]
            );

            AuditLogger::log($salonId, 'appointment_status_' . $newStatus, 'appointment', $appointmentId, ['status' => $appt['status']], ['status' => $newStatus], $actorUserId);
            return ['ok' => true];
        });
    }

    public function reschedule(int $salonId, int $appointmentId, string $newDate, string $newStartTime, ?int $newStaffId = null, ?int $actorUserId = null): array
    {
        $startTime = substr($newStartTime, 0, 5) . ':00';

        return $this->db->transaction(function (Database $db) use ($salonId, $appointmentId, $newDate, $startTime, $newStaffId, $actorUserId) {
            $appt = $db->fetch("SELECT * FROM appointments WHERE id = ? AND salon_id = ? FOR UPDATE", [$appointmentId, $salonId]);
            if (!$appt) {
                return ['ok' => false, 'message' => 'Appointment not found.'];
            }

            $staffId = $newStaffId ?: (int) $appt['primary_staff_id'];
            $duration = max(15, (int) $appt['total_duration_minutes']);
            $endTime = date('H:i:s', strtotime($newDate . ' ' . $startTime) + ($duration * 60));

            if ($staffId > 0 && !$this->availability->isStaffAvailableForSlot($salonId, $staffId, $newDate, $startTime, $endTime, $appointmentId)) {
                return ['ok' => false, 'message' => 'Target stylist is unavailable for the selected date and time.'];
            }

            $db->execute(
                "UPDATE appointments SET appointment_date = ?, start_time = ?, end_time = ?, primary_staff_id = ?, status = 'confirmed'
                 WHERE id = ? AND salon_id = ?",
                [$newDate, $startTime, $endTime, $staffId ?: null, $appointmentId, $salonId]
            );

            if ($staffId > 0) {
                $db->execute("UPDATE appointment_services SET staff_id = ? WHERE appointment_id = ?", [$staffId, $appointmentId]);
            }

            $db->execute(
                "INSERT INTO appointment_status_history (salon_id, appointment_id, old_status, new_status, changed_by, remarks)
                 VALUES (?, ?, ?, 'confirmed', ?, ?)",
                [$salonId, $appointmentId, $appt['status'], $actorUserId, "Rescheduled to {$newDate} {$startTime}"]
            );

            return ['ok' => true];
        });
    }
}
