<?php
declare(strict_types=1);

namespace App\Controllers\Staff;

use App\Core\Controller;
use App\Core\Request;

class DashboardController extends Controller
{
    public function index(Request $request): void
    {
        $salonId = $this->salonId();
        $staffId = (int) ($this->authUser()['staff_id'] ?? 0);

        if ($staffId <= 0) {
            $this->flash('error', 'No staff profile is linked to this login.');
            $this->redirect('/login');
        }

        $member = $this->db()->fetch("SELECT * FROM staff WHERE id = ? AND salon_id = ?", [$staffId, $salonId]);
        $todayAppts = $this->db()->fetchAll(
            "SELECT a.*, c.full_name AS customer_name, c.service_preferences,
                    GROUP_CONCAT(aps.service_name SEPARATOR ', ') AS services_list
             FROM appointments a
             INNER JOIN customers c ON c.id = a.customer_id
             LEFT JOIN appointment_services aps ON aps.appointment_id = a.id
             WHERE a.salon_id = ? AND a.primary_staff_id = ? AND a.appointment_date = CURDATE()
               AND a.status NOT IN ('cancelled','no_show')
             GROUP BY a.id
             ORDER BY a.start_time ASC",
            [$salonId, $staffId]
        );

        $upcomingAppts = $this->db()->fetchAll(
            "SELECT a.*, c.full_name AS customer_name,
                    GROUP_CONCAT(aps.service_name SEPARATOR ', ') AS services_list
             FROM appointments a
             INNER JOIN customers c ON c.id = a.customer_id
             LEFT JOIN appointment_services aps ON aps.appointment_id = a.id
             WHERE a.salon_id = ? AND a.primary_staff_id = ? AND a.appointment_date > CURDATE()
               AND a.status IN ('booked','confirmed')
             GROUP BY a.id
             ORDER BY a.appointment_date ASC, a.start_time ASC LIMIT 10",
            [$salonId, $staffId]
        );

        $commSummary = $this->db()->fetch(
            "SELECT
                COALESCE(SUM(CASE WHEN DATE(earned_at) = CURDATE() THEN commission_amount + incentive_amount ELSE 0 END), 0) AS today_comm,
                COALESCE(SUM(CASE WHEN status IN ('pending','approved') THEN commission_amount + incentive_amount ELSE 0 END), 0) AS pending_comm,
                COALESCE(SUM(CASE WHEN status = 'paid' THEN commission_amount + incentive_amount ELSE 0 END), 0) AS paid_comm
             FROM commission_transactions WHERE salon_id = ? AND staff_id = ? AND status != 'reversed'",
            [$salonId, $staffId]
        ) ?: [];

        $this->view('staff/dashboard', [
            'title'         => 'Stylist Dashboard',
            'breadcrumbs'   => [['label' => 'Staff'], ['label' => 'My Dashboard']],
            'member'        => $member,
            'todayAppts'    => $todayAppts,
            'upcomingAppts' => $upcomingAppts,
            'commSummary'   => $commSummary,
        ]);
    }

    public function updateAvailability(Request $request): void
    {
        $salonId = $this->salonId();
        $staffId = (int) ($this->authUser()['staff_id'] ?? 0);
        $status = (string) $request->input('availability_status', 'available');

        if (!in_array($status, ['available', 'on_break', 'off_duty'], true)) {
            $this->flash('error', 'Invalid availability status.');
            $this->redirect('/staff/dashboard');
        }

        $this->db()->execute(
            "UPDATE staff SET availability_status = ? WHERE id = ? AND salon_id = ?",
            [$status, $staffId, $salonId]
        );

        $this->flash('success', 'Your availability is now ' . str_replace('_', ' ', $status) . '.');
        $this->redirect('/staff/dashboard');
    }
}
