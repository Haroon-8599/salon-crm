<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Request;
use App\Helpers\AuditLogger;
use App\Helpers\Uploader;
use App\Helpers\Validator;

class StaffController extends Controller
{
    public function index(Request $request): void
    {
        $salonId = $this->salonId();
        $today = date('Y-m-d');

        $staff = $this->db()->fetchAll(
            "SELECT s.*,
                    (SELECT status FROM staff_attendance sa WHERE sa.staff_id = s.id AND sa.attendance_date = ? LIMIT 1) AS today_attendance,
                    (SELECT check_in_at FROM staff_attendance sa WHERE sa.staff_id = s.id AND sa.attendance_date = ? LIMIT 1) AS today_check_in,
                    (SELECT COUNT(*) FROM appointments a WHERE a.primary_staff_id = s.id AND a.status = 'completed') AS completed_appts,
                    (SELECT COALESCE(SUM(ct.commission_amount), 0) FROM commission_transactions ct WHERE ct.staff_id = s.id AND ct.status != 'reversed') AS total_commission
             FROM staff s
             WHERE s.salon_id = ?
             ORDER BY FIELD(s.employment_status, 'active', 'on_leave', 'resigned', 'archived'), s.full_name ASC",
            [$today, $today, $salonId]
        );

        $leaves = $this->db()->fetchAll(
            "SELECT sl.*, s.full_name AS staff_name
             FROM staff_leaves sl
             INNER JOIN staff s ON s.id = sl.staff_id
             WHERE sl.salon_id = ?
             ORDER BY FIELD(sl.status, 'pending', 'approved', 'rejected'), sl.start_date DESC LIMIT 20",
            [$salonId]
        );

        $services = $this->db()->fetchAll(
            "SELECT id, name FROM services WHERE salon_id = ? AND is_active = 1 ORDER BY name ASC",
            [$salonId]
        );

        $this->view('admin/staff/index', [
            'title'       => 'Staff & Attendance',
            'breadcrumbs' => [['label' => 'Admin', 'url' => '/admin/dashboard'], ['label' => 'Staff Management']],
            'staff'       => $staff,
            'leaves'      => $leaves,
            'services'    => $services,
        ]);
    }

    public function store(Request $request): void
    {
        $salonId = $this->salonId();
        $validator = new Validator();
        $clean = $validator->validate($request->all(), [
            'full_name'   => 'required|min:2|max:140',
            'phone'       => 'required|phone',
            'email'       => 'email',
            'designation' => 'required|max:100',
            'base_salary' => 'numeric|min:0',
        ]);

        if ($validator->fails()) {
            $this->flash('error', $validator->firstError());
            $this->redirect('/admin/staff');
        }

        $photoPath = null;
        $up = Uploader::uploadImage($request->file('photo'), 'staff', $salonId);
        if ($up['uploaded']) {
            $photoPath = $up['path'];
        }

        $empCode = 'EMP-' . str_pad((string) ($this->db()->fetchColumn("SELECT COUNT(*)+1 FROM staff WHERE salon_id = ?", [$salonId])), 3, '0', STR_PAD_LEFT);
        while ($this->db()->fetchColumn("SELECT id FROM staff WHERE salon_id = ? AND employee_code = ?", [$salonId, $empCode])) {
            $empCode = 'EMP-' . random_int(100, 999);
        }

        $this->db()->transaction(function ($db) use ($salonId, $clean, $empCode, $photoPath, $request) {
            $userId = null;
            $loginPass = (string) $request->input('login_password', '');
            if (!empty($clean['email']) && strlen($loginPass) >= 8) {
                $staffRoleId = (int) $db->fetchColumn("SELECT id FROM roles WHERE slug = 'staff'");
                $exists = $db->fetchColumn("SELECT id FROM users WHERE salon_id = ? AND LOWER(email) = ?", [$salonId, strtolower($clean['email'])]);
                if (!$exists && $staffRoleId) {
                    $db->execute(
                        "INSERT INTO users (salon_id, role_id, full_name, email, phone, password_hash, status) VALUES (?, ?, ?, ?, ?, ?, 'active')",
                        [$salonId, $staffRoleId, $clean['full_name'], strtolower($clean['email']), $clean['phone'], password_hash($loginPass, PASSWORD_BCRYPT)]
                    );
                    $userId = $db->lastInsertId();
                }
            }

            $db->execute(
                "INSERT INTO staff (salon_id, user_id, employee_code, full_name, email, phone, photo_path, designation, experience_tier, specializations, joining_date, weekly_holiday_day, base_salary, default_commission_type, default_commission_rate, availability_status, employment_status)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'available', 'active')",
                [
                    $salonId,
                    $userId,
                    $empCode,
                    $clean['full_name'],
                    $clean['email'],
                    $clean['phone'],
                    $photoPath,
                    $clean['designation'],
                    in_array($request->input('experience_tier'), ['junior', 'senior', 'master', 'director'], true) ? $request->input('experience_tier') : 'senior',
                    $request->input('specializations') ?: null,
                    $request->input('joining_date') ?: date('Y-m-d'),
                    $request->input('weekly_holiday_day') !== '' ? (int) $request->input('weekly_holiday_day') : 2,
                    (float) ($clean['base_salary'] ?? 0),
                    $request->input('default_commission_type', 'percentage'),
                    (float) $request->input('default_commission_rate', 15),
                ]
            );
            $staffId = $db->lastInsertId();

            // Seed default 7-day shift schedule
            $holiday = $request->input('weekly_holiday_day') !== '' ? (int) $request->input('weekly_holiday_day') : 2;
            for ($d = 0; $d <= 6; $d++) {
                $db->execute(
                    "INSERT INTO staff_shifts (salon_id, staff_id, day_of_week, start_time, end_time, break_start, break_end, is_working)
                     VALUES (?, ?, ?, '10:00:00', '20:00:00', '14:00:00', '14:45:00', ?)",
                    [$salonId, $staffId, $d, $d === $holiday ? 0 : 1]
                );
            }

            foreach ((array) $request->input('service_ids', []) as $srvId) {
                $db->execute("INSERT IGNORE INTO staff_services (staff_id, service_id) VALUES (?, ?)", [$staffId, (int) $srvId]);
            }
        });

        AuditLogger::log($salonId, 'create_staff', 'staff', null, null, ['name' => $clean['full_name']]);
        $this->flash('success', 'Staff member added with default shifts.');
        $this->redirect('/admin/staff');
    }

    public function show(Request $request, array $params): void
    {
        $salonId = $this->salonId();
        $staffId = (int) ($params['id'] ?? 0);

        $member = $this->db()->fetch("SELECT * FROM staff WHERE id = ? AND salon_id = ?", [$staffId, $salonId]);
        if (!$member) {
            $this->flash('error', 'Staff member not found.');
            $this->redirect('/admin/staff');
        }

        $stats = $this->db()->fetch(
            "SELECT
                COUNT(DISTINCT a.customer_id) AS customers_served,
                COUNT(DISTINCT CASE WHEN a.status = 'completed' THEN a.id END) AS completed_appointments,
                COALESCE((SELECT SUM(ii.line_total) FROM invoice_items ii INNER JOIN invoices i ON i.id = ii.invoice_id WHERE ii.staff_id = ? AND i.status = 'finalized'), 0) AS revenue_generated,
                COALESCE((SELECT SUM(ct.commission_amount + ct.incentive_amount) FROM commission_transactions ct WHERE ct.staff_id = ? AND ct.status != 'reversed'), 0) AS commission_earned
             FROM appointments a
             WHERE a.salon_id = ? AND a.primary_staff_id = ?",
            [$staffId, $staffId, $salonId, $staffId]
        ) ?: [];

        $monthlyPerf = $this->db()->fetchAll(
            "SELECT DATE_FORMAT(i.invoice_date, '%b %Y') AS label,
                    DATE_FORMAT(i.invoice_date, '%Y-%m') AS ym,
                    COALESCE(SUM(ii.line_total), 0) AS revenue
             FROM invoice_items ii
             INNER JOIN invoices i ON i.id = ii.invoice_id
             WHERE ii.salon_id = ? AND ii.staff_id = ? AND i.status = 'finalized'
               AND i.invoice_date >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
             GROUP BY ym, label ORDER BY ym ASC",
            [$salonId, $staffId]
        );

        $shifts = $this->db()->fetchAll(
            "SELECT * FROM staff_shifts WHERE staff_id = ? ORDER BY day_of_week ASC",
            [$staffId]
        );

        $feedback = $this->db()->fetchAll(
            "SELECT cf.*, c.full_name AS customer_name FROM customer_feedback cf
             INNER JOIN customers c ON c.id = cf.customer_id
             WHERE cf.staff_id = ? AND cf.salon_id = ? ORDER BY cf.created_at DESC LIMIT 10",
            [$staffId, $salonId]
        );

        $assignedServices = $this->db()->fetchAll(
            "SELECT service_id FROM staff_services WHERE staff_id = ?",
            [$staffId]
        );
        $assignedIds = array_map(static fn($r) => (int) $r['service_id'], $assignedServices);

        $allServices = $this->db()->fetchAll(
            "SELECT id, name FROM services WHERE salon_id = ? AND is_active = 1 ORDER BY name ASC",
            [$salonId]
        );

        $this->view('admin/staff/show', [
            'title'            => $member['full_name'],
            'breadcrumbs'      => [
                ['label' => 'Admin', 'url' => '/admin/dashboard'],
                ['label' => 'Staff', 'url' => '/admin/staff'],
                ['label' => $member['full_name']],
            ],
            'member'           => $member,
            'stats'            => $stats,
            'monthlyPerf'      => $monthlyPerf,
            'shifts'           => $shifts,
            'feedback'         => $feedback,
            'assignedIds'      => $assignedIds,
            'allServices'      => $allServices,
        ]);
    }

    public function update(Request $request, array $params): void
    {
        $salonId = $this->salonId();
        $staffId = (int) ($params['id'] ?? 0);
        $member = $this->db()->fetch("SELECT * FROM staff WHERE id = ? AND salon_id = ?", [$staffId, $salonId]);
        if (!$member) {
            $this->redirect('/admin/staff');
        }

        $photoPath = $member['photo_path'];
        $up = Uploader::uploadImage($request->file('photo'), 'staff', $salonId);
        if ($up['uploaded']) {
            $photoPath = $up['path'];
        }

        $this->db()->transaction(function ($db) use ($salonId, $staffId, $request, $member, $photoPath) {
            $db->execute(
                "UPDATE staff SET full_name = ?, phone = ?, email = ?, photo_path = ?, designation = ?,
                 experience_tier = ?, specializations = ?, base_salary = ?, default_commission_type = ?,
                 default_commission_rate = ?, employment_status = ?, availability_status = ?
                 WHERE id = ? AND salon_id = ?",
                [
                    trim((string) $request->input('full_name', $member['full_name'])),
                    trim((string) $request->input('phone', $member['phone'])),
                    $request->input('email') ?: null,
                    $photoPath,
                    trim((string) $request->input('designation', $member['designation'])),
                    $request->input('experience_tier', $member['experience_tier']),
                    $request->input('specializations') ?: null,
                    (float) $request->input('base_salary', $member['base_salary']),
                    $request->input('default_commission_type', $member['default_commission_type']),
                    (float) $request->input('default_commission_rate', $member['default_commission_rate']),
                    $request->input('employment_status', $member['employment_status']),
                    $request->input('availability_status', $member['availability_status']),
                    $staffId,
                    $salonId,
                ]
            );

            $db->execute("DELETE FROM staff_services WHERE staff_id = ?", [$staffId]);
            foreach ((array) $request->input('service_ids', []) as $sid) {
                $db->execute("INSERT IGNORE INTO staff_services (staff_id, service_id) VALUES (?, ?)", [$staffId, (int) $sid]);
            }
        });

        AuditLogger::log($salonId, 'update_staff', 'staff', $staffId);
        $this->flash('success', 'Staff profile updated.');
        $this->redirect('/admin/staff/' . $staffId);
    }

    public function saveShifts(Request $request, array $params): void
    {
        $salonId = $this->salonId();
        $staffId = (int) ($params['id'] ?? 0);
        $member = $this->db()->fetch("SELECT id FROM staff WHERE id = ? AND salon_id = ?", [$staffId, $salonId]);
        if (!$member) {
            $this->redirect('/admin/staff');
        }

        $days = (array) $request->input('days', []);
        for ($d = 0; $d <= 6; $d++) {
            $row = $days[$d] ?? [];
            $isWorking = !empty($row['is_working']) ? 1 : 0;
            $start = ($row['start_time'] ?? '10:00') . ':00';
            $end = ($row['end_time'] ?? '20:00') . ':00';
            $bStart = !empty($row['break_start']) ? $row['break_start'] . ':00' : null;
            $bEnd = !empty($row['break_end']) ? $row['break_end'] . ':00' : null;

            $this->db()->execute(
                "INSERT INTO staff_shifts (salon_id, staff_id, day_of_week, start_time, end_time, break_start, break_end, is_working)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE start_time=VALUES(start_time), end_time=VALUES(end_time), break_start=VALUES(break_start), break_end=VALUES(break_end), is_working=VALUES(is_working)",
                [$salonId, $staffId, $d, substr($start, 0, 8), substr($end, 0, 8), $bStart ? substr($bStart, 0, 8) : null, $bEnd ? substr($bEnd, 0, 8) : null, $isWorking]
            );
        }

        $this->flash('success', 'Weekly shift schedule saved.');
        $this->redirect('/admin/staff/' . $staffId);
    }

    public function markAttendance(Request $request): void
    {
        $salonId = $this->salonId();
        $staffId = (int) $request->input('staff_id');
        $action = (string) $request->input('action', 'check_in');
        $today = date('Y-m-d');

        $exists = $this->db()->fetch("SELECT id FROM staff WHERE id = ? AND salon_id = ?", [$staffId, $salonId]);
        if (!$exists) {
            $this->redirect('/admin/staff');
        }

        if ($action === 'check_in') {
            $this->db()->execute(
                "INSERT INTO staff_attendance (salon_id, staff_id, attendance_date, check_in_at, status)
                 VALUES (?, ?, ?, NOW(), 'present')
                 ON DUPLICATE KEY UPDATE check_in_at = COALESCE(check_in_at, NOW()), status = 'present'",
                [$salonId, $staffId, $today]
            );
            $this->db()->execute("UPDATE staff SET availability_status = 'available' WHERE id = ?", [$staffId]);
        } elseif ($action === 'check_out') {
            $this->db()->execute(
                "UPDATE staff_attendance SET check_out_at = NOW() WHERE staff_id = ? AND salon_id = ? AND attendance_date = ?",
                [$staffId, $salonId, $today]
            );
            $this->db()->execute("UPDATE staff SET availability_status = 'off_duty' WHERE id = ?", [$staffId]);
        }

        $this->flash('success', 'Attendance updated.');
        $this->redirect('/admin/staff');
    }

    public function decideLeave(Request $request, array $params): void
    {
        $salonId = $this->salonId();
        $leaveId = (int) ($params['id'] ?? 0);
        $decision = $request->input('decision') === 'approved' ? 'approved' : 'rejected';

        $this->db()->execute(
            "UPDATE staff_leaves SET status = ?, approved_by = ? WHERE id = ? AND salon_id = ?",
            [$decision, (int) $this->authUser()['id'], $leaveId, $salonId]
        );
        $this->flash('success', 'Leave request ' . $decision . '.');
        $this->redirect('/admin/staff');
    }
}
