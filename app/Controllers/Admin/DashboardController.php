<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Request;
use App\Services\ReportService;

class DashboardController extends Controller
{
    public function index(Request $request): void
    {
        $salonId = $this->salonId();
        $preset = (string) $request->query('range', 'current_month');
        $customStart = $request->query('start_date');
        $customEnd = $request->query('end_date');

        $reportService = new ReportService();
        [$startDate, $endDate] = $reportService->resolveDateRange($preset, $customStart, $customEnd);

        $summary = $reportService->dashboardSummary($salonId, $startDate, $endDate);
        $charts = $reportService->dashboardCharts($salonId, $startDate, $endDate);

        $upcomingAppointments = $this->db()->fetchAll(
            "SELECT a.id, a.booking_ref, a.appointment_date, a.start_time, a.status, a.estimated_total,
                    c.full_name AS customer_name, c.phone AS customer_phone,
                    st.full_name AS staff_name
             FROM appointments a
             INNER JOIN customers c ON c.id = a.customer_id
             LEFT JOIN staff st ON st.id = a.primary_staff_id
             WHERE a.salon_id = ? AND a.appointment_date >= CURDATE()
               AND a.status IN ('booked','confirmed','checked_in','waiting','in_service')
             ORDER BY a.appointment_date ASC, a.start_time ASC LIMIT 8",
            [$salonId]
        );

        $recentTransactions = $this->db()->fetchAll(
            "SELECT i.id, i.invoice_number, i.invoice_date, i.total_amount, i.paid_amount, i.payment_status,
                    c.full_name AS customer_name
             FROM invoices i
             INNER JOIN customers c ON c.id = i.customer_id
             WHERE i.salon_id = ? AND i.status = 'finalized'
             ORDER BY i.invoice_date DESC LIMIT 8",
            [$salonId]
        );

        $staffAvailability = $this->db()->fetchAll(
            "SELECT id, full_name, designation, availability_status, photo_path
             FROM staff
             WHERE salon_id = ? AND employment_status = 'active'
             ORDER BY FIELD(availability_status, 'available', 'busy', 'on_break', 'off_duty'), full_name ASC",
            [$salonId]
        );

        $lowStockAlerts = $this->db()->fetchAll(
            "SELECT id, name, sku, available_quantity, min_stock_threshold, measurement_unit
             FROM products
             WHERE salon_id = ? AND is_active = 1 AND available_quantity <= min_stock_threshold
             ORDER BY available_quantity ASC LIMIT 6",
            [$salonId]
        );

        $expiringMemberships = $this->db()->fetchAll(
            "SELECT cm.id, cm.membership_code, cm.end_date, c.full_name AS customer_name, c.phone, mp.name AS plan_name
             FROM customer_memberships cm
             INNER JOIN customers c ON c.id = cm.customer_id
             INNER JOIN membership_plans mp ON mp.id = cm.plan_id
             WHERE cm.salon_id = ? AND cm.status = 'active'
               AND cm.end_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 15 DAY)
             ORDER BY cm.end_date ASC LIMIT 6",
            [$salonId]
        );

        $recentActivity = $this->db()->fetchAll(
            "SELECT al.action, al.entity_type, al.created_at, u.full_name AS actor_name
             FROM audit_logs al
             LEFT JOIN users u ON u.id = al.user_id
             WHERE al.salon_id = ?
             ORDER BY al.created_at DESC LIMIT 8",
            [$salonId]
        );

        $this->view('admin/dashboard', [
            'title'                => 'Business Dashboard',
            'breadcrumbs'          => [['label' => 'Admin'], ['label' => 'Dashboard']],
            'preset'               => $preset,
            'startDate'            => $startDate,
            'endDate'              => $endDate,
            'summary'              => $summary,
            'charts'               => $charts,
            'upcomingAppointments' => $upcomingAppointments,
            'recentTransactions'   => $recentTransactions,
            'staffAvailability'    => $staffAvailability,
            'lowStockAlerts'       => $lowStockAlerts,
            'expiringMemberships'  => $expiringMemberships,
            'recentActivity'       => $recentActivity,
        ]);
    }
}
