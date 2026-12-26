<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

class AvailabilityService
{
    private Database $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    public function getEligibleStaffForServices(int $salonId, array $serviceIds): array
    {
        if (empty($serviceIds)) {
            return $this->db->fetchAll(
                "SELECT id, full_name, designation, experience_tier, specializations, photo_path, public_rating
                 FROM staff WHERE salon_id = ? AND employment_status = 'active' AND show_on_booking = 1
                 ORDER BY full_name ASC",
                [$salonId]
            );
        }

        $serviceIds = array_values(array_unique(array_map('intval', $serviceIds)));
        $placeholders = implode(',', array_fill(0, count($serviceIds), '?'));

        return $this->db->fetchAll(
            "SELECT st.id, st.full_name, st.designation, st.experience_tier, st.specializations, st.photo_path, st.public_rating
             FROM staff st
             INNER JOIN staff_services ss ON ss.staff_id = st.id
             WHERE st.salon_id = ? AND st.employment_status = 'active' AND st.show_on_booking = 1
               AND ss.service_id IN ({$placeholders})
             GROUP BY st.id
             HAVING COUNT(DISTINCT ss.service_id) = ?
             ORDER BY st.full_name ASC",
            array_merge([$salonId], $serviceIds, [count($serviceIds)])
        );
    }

    /**
     * Returns dynamic time slots with available staff IDs for each slot.
     */
    public function getAvailableSlots(int $salonId, string $date, int $durationMinutes, ?int $staffId = null, array $serviceIds = []): array
    {
        $settings = $this->db->fetch("SELECT * FROM salon_settings WHERE salon_id = ? LIMIT 1", [$salonId]);
        $openTime = $settings['opening_time'] ?? '09:30:00';
        $closeTime = $settings['closing_time'] ?? '21:00:00';
        $interval = max(10, (int) ($settings['slot_interval_minutes'] ?? 15));
        $buffer = max(0, (int) ($settings['booking_buffer_minutes'] ?? 10));
        $workingDays = explode(',', (string) ($settings['working_days'] ?? '1,2,3,4,5,6,0'));

        $dow = (string) date('w', strtotime($date));
        if (!in_array($dow, $workingDays, true)) {
            return [];
        }

        if ($staffId !== null && $staffId > 0) {
            $candidates = $this->db->fetchAll(
                "SELECT id, full_name FROM staff WHERE id = ? AND salon_id = ? AND employment_status = 'active'",
                [$staffId, $salonId]
            );
        } else {
            $candidates = $this->getEligibleStaffForServices($salonId, $serviceIds);
        }

        if (empty($candidates)) {
            return [];
        }

        $openMin = $this->timeToMinutes($openTime);
        $closeMin = $this->timeToMinutes($closeTime);
        $nowMin = ($date === date('Y-m-d')) ? ((int) date('H') * 60 + (int) date('i') + 15) : -1;

        // Preload shifts, leaves and existing appointments for candidate staff on $date
        $staffSchedules = [];
        foreach ($candidates as $st) {
            $sid = (int) $st['id'];
            $shift = $this->db->fetch(
                "SELECT * FROM staff_shifts WHERE staff_id = ? AND day_of_week = ? LIMIT 1",
                [$sid, (int) $dow]
            );
            if ($shift && (int) $shift['is_working'] === 0) {
                continue;
            }
            $onLeave = (int) $this->db->fetchColumn(
                "SELECT COUNT(*) FROM staff_leaves
                 WHERE staff_id = ? AND salon_id = ? AND status = 'approved' AND ? BETWEEN start_date AND end_date",
                [$sid, $salonId, $date]
            );
            if ($onLeave > 0) {
                continue;
            }

            $busyAppts = $this->db->fetchAll(
                "SELECT start_time, end_time FROM appointments
                 WHERE salon_id = ? AND primary_staff_id = ? AND appointment_date = ?
                   AND status NOT IN ('cancelled', 'no_show')",
                [$salonId, $sid, $date]
            );

            $staffSchedules[$sid] = [
                'name'        => $st['full_name'],
                'shift_start' => $shift ? $this->timeToMinutes($shift['start_time']) : $openMin,
                'shift_end'   => $shift ? $this->timeToMinutes($shift['end_time']) : $closeMin,
                'break_start' => ($shift && $shift['break_start']) ? $this->timeToMinutes($shift['break_start']) : null,
                'break_end'   => ($shift && $shift['break_end']) ? $this->timeToMinutes($shift['break_end']) : null,
                'busy'        => array_map(fn($a) => [
                    'start' => $this->timeToMinutes($a['start_time']),
                    'end'   => $this->timeToMinutes($a['end_time']) + $buffer,
                ], $busyAppts),
            ];
        }

        if (empty($staffSchedules)) {
            return [];
        }

        $slots = [];
        for ($m = $openMin; $m + $durationMinutes <= $closeMin; $m += $interval) {
            if ($nowMin > 0 && $m < $nowMin) {
                continue;
            }

            $slotStart = $m;
            $slotEnd = $m + $durationMinutes;
            $availableStaff = [];

            foreach ($staffSchedules as $sid => $sch) {
                if ($slotStart < $sch['shift_start'] || $slotEnd > $sch['shift_end']) {
                    continue;
                }
                if ($sch['break_start'] !== null && $sch['break_end'] !== null) {
                    if ($this->overlaps($slotStart, $slotEnd, $sch['break_start'], $sch['break_end'])) {
                        continue;
                    }
                }
                $conflict = false;
                foreach ($sch['busy'] as $b) {
                    if ($this->overlaps($slotStart, $slotEnd + $buffer, $b['start'], $b['end'])) {
                        $conflict = true;
                        break;
                    }
                }
                if (!$conflict) {
                    $availableStaff[] = ['id' => $sid, 'name' => $sch['name']];
                }
            }

            $slots[] = [
                'time'            => $this->minutesToTime($slotStart),
                'label'           => date('h:i A', strtotime($this->minutesToTime($slotStart))),
                'end_time'        => $this->minutesToTime($slotEnd),
                'available'       => !empty($availableStaff),
                'available_staff' => $availableStaff,
            ];
        }

        return $slots;
    }

    /**
     * Authoritative check inside a transaction (with FOR UPDATE) before inserting/rescheduling.
     */
    public function isStaffAvailableForSlot(
        int $salonId,
        int $staffId,
        string $date,
        string $startTime,
        string $endTime,
        ?int $excludeAppointmentId = null
    ): bool {
        $settings = $this->db->fetch("SELECT opening_time, closing_time, booking_buffer_minutes FROM salon_settings WHERE salon_id = ?", [$salonId]);
        $openMin = $this->timeToMinutes($settings['opening_time'] ?? '09:30:00');
        $closeMin = $this->timeToMinutes($settings['closing_time'] ?? '21:00:00');
        $buffer = max(0, (int) ($settings['booking_buffer_minutes'] ?? 10));

        $reqStart = $this->timeToMinutes($startTime);
        $reqEnd = $this->timeToMinutes($endTime);
        if ($reqStart < $openMin || $reqEnd > $closeMin || $reqEnd <= $reqStart) {
            return false;
        }

        $dow = (int) date('w', strtotime($date));
        $shift = $this->db->fetch("SELECT * FROM staff_shifts WHERE staff_id = ? AND day_of_week = ?", [$staffId, $dow]);
        if ($shift) {
            if ((int) $shift['is_working'] === 0) {
                return false;
            }
            if ($reqStart < $this->timeToMinutes($shift['start_time']) || $reqEnd > $this->timeToMinutes($shift['end_time'])) {
                return false;
            }
            if ($shift['break_start'] && $shift['break_end']) {
                if ($this->overlaps($reqStart, $reqEnd, $this->timeToMinutes($shift['break_start']), $this->timeToMinutes($shift['break_end']))) {
                    return false;
                }
            }
        }

        $onLeave = (int) $this->db->fetchColumn(
            "SELECT COUNT(*) FROM staff_leaves WHERE staff_id = ? AND salon_id = ? AND status = 'approved' AND ? BETWEEN start_date AND end_date",
            [$staffId, $salonId, $date]
        );
        if ($onLeave > 0) {
            return false;
        }

        $sql = "SELECT id, start_time, end_time FROM appointments
                WHERE salon_id = ? AND primary_staff_id = ? AND appointment_date = ?
                  AND status NOT IN ('cancelled', 'no_show')";
        $params = [$salonId, $staffId, $date];
        if ($excludeAppointmentId !== null) {
            $sql .= " AND id != ?";
            $params[] = $excludeAppointmentId;
        }
        $sql .= " FOR UPDATE";

        $existing = $this->db->fetchAll($sql, $params);
        foreach ($existing as $ex) {
            $exStart = $this->timeToMinutes($ex['start_time']);
            $exEnd = $this->timeToMinutes($ex['end_time']) + $buffer;
            if ($this->overlaps($reqStart, $reqEnd + $buffer, $exStart, $exEnd)) {
                return false;
            }
        }

        return true;
    }

    private function timeToMinutes(string $time): int
    {
        $parts = explode(':', $time);
        return ((int) ($parts[0] ?? 0)) * 60 + ((int) ($parts[1] ?? 0));
    }

    private function minutesToTime(int $minutes): string
    {
        return sprintf('%02d:%02d:00', intdiv($minutes, 60), $minutes % 60);
    }

    private function overlaps(int $s1, int $e1, int $s2, int $e2): bool
    {
        return $s1 < $e2 && $s2 < $e1;
    }
}
