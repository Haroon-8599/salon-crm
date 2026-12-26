<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

class ReportService
{
    private Database $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    public function resolveDateRange(string $preset, ?string $customStart = null, ?string $customEnd = null): array
    {
        $today = date('Y-m-d');
        return match ($preset) {
            'today'          => [$today, $today],
            'yesterday'      => [date('Y-m-d', strtotime('-1 day')), date('Y-m-d', strtotime('-1 day'))],
            'last_7_days'    => [date('Y-m-d', strtotime('-6 days')), $today],
            'previous_month' => [date('Y-m-01', strtotime('first day of last month')), date('Y-m-t', strtotime('last day of last month'))],
            'custom'         => [
                ($customStart && preg_match('/^\d{4}-\d{2}-\d{2}$/', $customStart)) ? $customStart : date('Y-m-01'),
                ($customEnd && preg_match('/^\d{4}-\d{2}-\d{2}$/', $customEnd)) ? $customEnd : $today,
            ],
            default          => [date('Y-m-01'), $today], // current_month
        };
    }

    public function dashboardSummary(int $salonId, string $startDate, string $endDate): array
    {
        $today = date('Y-m-d');
        $monthStart = date('Y-m-01');

        $todayRev = (float) $this->db->fetchColumn(
            "SELECT COALESCE(SUM(paid_amount - refunded_amount), 0) FROM invoices
             WHERE salon_id = ? AND DATE(invoice_date) = ? AND status = 'finalized'",
            [$salonId, $today]
        );

        $monthlyRev = (float) $this->db->fetchColumn(
            "SELECT COALESCE(SUM(paid_amount - refunded_amount), 0) FROM invoices
             WHERE salon_id = ? AND DATE(invoice_date) BETWEEN ? AND ? AND status = 'finalized'",
            [$salonId, $monthStart, $today]
        );

        $rangeAppts = $this->db->fetch(
            "SELECT
                COUNT(*) AS total,
                SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) AS completed,
                SUM(CASE WHEN status IN ('booked','confirmed','checked_in','waiting','in_service') THEN 1 ELSE 0 END) AS pending,
                SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END) AS cancelled,
                SUM(CASE WHEN booking_source = 'walk_in' THEN 1 ELSE 0 END) AS walk_ins
             FROM appointments
             WHERE salon_id = ? AND appointment_date BETWEEN ? AND ?",
            [$salonId, $startDate, $endDate]
        ) ?: [];

        $custStats = $this->db->fetch(
            "SELECT
                COUNT(*) AS total_customers,
                SUM(CASE WHEN DATE(created_at) BETWEEN ? AND ? THEN 1 ELSE 0 END) AS new_customers,
                SUM(CASE WHEN total_visits > 1 THEN 1 ELSE 0 END) AS repeat_customers
             FROM customers WHERE salon_id = ? AND status = 'active'",
            [$startDate, $endDate, $salonId]
        ) ?: [];

        $staffStats = $this->db->fetch(
            "SELECT
                COUNT(*) AS active_staff,
                SUM(CASE WHEN availability_status = 'available' THEN 1 ELSE 0 END) AS available_staff
             FROM staff WHERE salon_id = ? AND employment_status = 'active'",
            [$salonId]
        ) ?: [];

        $lowStockCount = (int) $this->db->fetchColumn(
            "SELECT COUNT(*) FROM products
             WHERE salon_id = ? AND is_active = 1 AND available_quantity <= min_stock_threshold",
            [$salonId]
        );

        $activeMemberships = (int) $this->db->fetchColumn(
            "SELECT COUNT(*) FROM customer_memberships
             WHERE salon_id = ? AND status = 'active' AND end_date >= CURDATE()",
            [$salonId]
        );

        $pendingPayments = (float) $this->db->fetchColumn(
            "SELECT COALESCE(SUM(balance_due), 0) FROM invoices
             WHERE salon_id = ? AND status = 'finalized' AND payment_status IN ('unpaid','partial')",
            [$salonId]
        );

        $expensesTotal = (float) $this->db->fetchColumn(
            "SELECT COALESCE(SUM(amount), 0) FROM expenses
             WHERE salon_id = ? AND expense_date BETWEEN ? AND ?",
            [$salonId, $startDate, $endDate]
        );

        return [
            'today_revenue'       => $todayRev,
            'monthly_revenue'     => $monthlyRev,
            'total_appointments'  => (int) ($rangeAppts['total'] ?? 0),
            'completed_appts'     => (int) ($rangeAppts['completed'] ?? 0),
            'pending_appts'       => (int) ($rangeAppts['pending'] ?? 0),
            'cancelled_appts'     => (int) ($rangeAppts['cancelled'] ?? 0),
            'walk_in_customers'   => (int) ($rangeAppts['walk_ins'] ?? 0),
            'total_customers'     => (int) ($custStats['total_customers'] ?? 0),
            'new_customers'       => (int) ($custStats['new_customers'] ?? 0),
            'repeat_customers'    => (int) ($custStats['repeat_customers'] ?? 0),
            'active_staff'        => (int) ($staffStats['active_staff'] ?? 0),
            'available_staff'     => (int) ($staffStats['available_staff'] ?? 0),
            'low_stock_products'  => $lowStockCount,
            'active_memberships'  => $activeMemberships,
            'pending_payments'    => $pendingPayments,
            'recorded_expenses'   => $expensesTotal,
        ];
    }

    public function dashboardCharts(int $salonId, string $startDate, string $endDate): array
    {
        // Daily revenue in range
        $dailyRev = $this->db->fetchAll(
            "SELECT DATE(invoice_date) AS dt, COALESCE(SUM(paid_amount - refunded_amount), 0) AS revenue
             FROM invoices
             WHERE salon_id = ? AND DATE(invoice_date) BETWEEN ? AND ? AND status = 'finalized'
             GROUP BY DATE(invoice_date) ORDER BY dt ASC",
            [$salonId, $startDate, $endDate]
        );

        // Weekly revenue (last 8 weeks)
        $weeklyRev = $this->db->fetchAll(
            "SELECT YEARWEEK(invoice_date, 1) AS yw,
                    DATE_FORMAT(MIN(invoice_date), '%d %b') AS label,
                    COALESCE(SUM(paid_amount - refunded_amount), 0) AS revenue
             FROM invoices
             WHERE salon_id = ? AND invoice_date >= DATE_SUB(CURDATE(), INTERVAL 56 DAY) AND status = 'finalized'
             GROUP BY YEARWEEK(invoice_date, 1) ORDER BY yw ASC",
            [$salonId]
        );

        // Monthly revenue & expense trend (last 6 months)
        $monthlyRev = $this->db->fetchAll(
            "SELECT DATE_FORMAT(invoice_date, '%Y-%m') AS ym,
                    DATE_FORMAT(invoice_date, '%b %Y') AS label,
                    COALESCE(SUM(paid_amount - refunded_amount), 0) AS revenue
             FROM invoices
             WHERE salon_id = ? AND invoice_date >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH) AND status = 'finalized'
             GROUP BY ym, label ORDER BY ym ASC",
            [$salonId]
        );

        $monthlyExp = $this->db->fetchAll(
            "SELECT DATE_FORMAT(expense_date, '%Y-%m') AS ym,
                    DATE_FORMAT(expense_date, '%b %Y') AS label,
                    COALESCE(SUM(amount), 0) AS expense
             FROM expenses
             WHERE salon_id = ? AND expense_date >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
             GROUP BY ym, label ORDER BY ym ASC",
            [$salonId]
        );

        // Revenue by service category
        $byCategory = $this->db->fetchAll(
            "SELECT sc.name AS category, COALESCE(SUM(ii.line_total), 0) AS revenue
             FROM invoice_items ii
             INNER JOIN invoices i ON i.id = ii.invoice_id
             INNER JOIN services s ON s.id = ii.service_id
             INNER JOIN service_categories sc ON sc.id = s.category_id
             WHERE ii.salon_id = ? AND ii.item_type = 'service'
               AND DATE(i.invoice_date) BETWEEN ? AND ? AND i.status = 'finalized'
             GROUP BY sc.id, sc.name ORDER BY revenue DESC LIMIT 8",
            [$salonId, $startDate, $endDate]
        );

        // Revenue by employee
        $byEmployee = $this->db->fetchAll(
            "SELECT st.full_name AS staff_name, COALESCE(SUM(ii.line_total), 0) AS revenue
             FROM invoice_items ii
             INNER JOIN invoices i ON i.id = ii.invoice_id
             INNER JOIN staff st ON st.id = ii.staff_id
             WHERE ii.salon_id = ? AND DATE(i.invoice_date) BETWEEN ? AND ? AND i.status = 'finalized'
             GROUP BY st.id, st.full_name ORDER BY revenue DESC LIMIT 8",
            [$salonId, $startDate, $endDate]
        );

        // New vs Returning customers on invoices in range
        $newVsReturning = $this->db->fetch(
            "SELECT
                SUM(CASE WHEN c.total_visits <= 1 THEN 1 ELSE 0 END) AS new_cnt,
                SUM(CASE WHEN c.total_visits > 1 THEN 1 ELSE 0 END) AS returning_cnt
             FROM invoices i
             INNER JOIN customers c ON c.id = i.customer_id
             WHERE i.salon_id = ? AND DATE(i.invoice_date) BETWEEN ? AND ? AND i.status = 'finalized'",
            [$salonId, $startDate, $endDate]
        ) ?: ['new_cnt' => 0, 'returning_cnt' => 0];

        // Appointment completion status breakdown
        $apptBreakdown = $this->db->fetchAll(
            "SELECT status, COUNT(*) AS cnt FROM appointments
             WHERE salon_id = ? AND appointment_date BETWEEN ? AND ?
             GROUP BY status",
            [$salonId, $startDate, $endDate]
        );

        // Peak business hours
        $peakHours = $this->db->fetchAll(
            "SELECT HOUR(start_time) AS hr, COUNT(*) AS cnt FROM appointments
             WHERE salon_id = ? AND appointment_date BETWEEN ? AND ? AND status != 'cancelled'
             GROUP BY HOUR(start_time) ORDER BY hr ASC",
            [$salonId, $startDate, $endDate]
        );

        // Payment method distribution
        $paymentMethods = $this->db->fetchAll(
            "SELECT payment_method, COALESCE(SUM(amount), 0) AS total
             FROM payments
             WHERE salon_id = ? AND DATE(paid_at) BETWEEN ? AND ? AND payment_status = 'verified'
             GROUP BY payment_method ORDER BY total DESC",
            [$salonId, $startDate, $endDate]
        );

        return [
            'daily_revenue'       => $dailyRev,
            'weekly_revenue'      => $weeklyRev,
            'monthly_revenue'     => $monthlyRev,
            'monthly_expenses'    => $monthlyExp,
            'by_category'         => $byCategory,
            'by_employee'         => $byEmployee,
            'new_vs_returning'    => $newVsReturning,
            'appt_breakdown'      => $apptBreakdown,
            'peak_hours'          => $peakHours,
            'payment_methods'     => $paymentMethods,
        ];
    }

    public function financialReport(int $salonId, string $startDate, string $endDate): array
    {
        $totals = $this->db->fetch(
            "SELECT
                COUNT(*) AS invoice_count,
                COALESCE(SUM(subtotal), 0) AS gross_sales,
                COALESCE(SUM(discount_amount + membership_discount + loyalty_discount), 0) AS total_discounts,
                COALESCE(SUM(tax_amount), 0) AS total_taxes,
                COALESCE(SUM(tip_amount), 0) AS total_tips,
                COALESCE(SUM(refunded_amount), 0) AS total_refunds,
                COALESCE(SUM(total_amount - refunded_amount), 0) AS net_billed,
                COALESCE(SUM(paid_amount - refunded_amount), 0) AS net_collected,
                COALESCE(SUM(balance_due), 0) AS outstanding_balance
             FROM invoices
             WHERE salon_id = ? AND DATE(invoice_date) BETWEEN ? AND ? AND status = 'finalized'",
            [$salonId, $startDate, $endDate]
        ) ?: [];

        $recordedExpenses = (float) $this->db->fetchColumn(
            "SELECT COALESCE(SUM(amount), 0) FROM expenses WHERE salon_id = ? AND expense_date BETWEEN ? AND ?",
            [$salonId, $startDate, $endDate]
        );

        $inventoryCogs = (float) $this->db->fetchColumn(
            "SELECT COALESCE(SUM(ABS(quantity_change) * unit_cost), 0)
             FROM inventory_movements
             WHERE salon_id = ? AND DATE(created_at) BETWEEN ? AND ?
               AND movement_type IN ('retail_sale','service_consumption')",
            [$salonId, $startDate, $endDate]
        );

        $commissionsEarned = (float) $this->db->fetchColumn(
            "SELECT COALESCE(SUM(commission_amount + incentive_amount), 0)
             FROM commission_transactions
             WHERE salon_id = ? AND DATE(earned_at) BETWEEN ? AND ? AND status != 'reversed'",
            [$salonId, $startDate, $endDate]
        );

        // Net revenue excludes taxes and refunds per standard accounting distinction
        $grossSales = (float) ($totals['gross_sales'] ?? 0);
        $discounts = (float) ($totals['total_discounts'] ?? 0);
        $refunds = (float) ($totals['total_refunds'] ?? 0);
        $netRevenueExTax = max(0, $grossSales - $discounts - $refunds);
        $totalCosts = $recordedExpenses + $inventoryCogs + $commissionsEarned;
        $estimatedProfit = $netRevenueExTax - $totalCosts;

        return array_merge($totals, [
            'net_revenue_ex_tax' => $netRevenueExTax,
            'recorded_expenses'  => $recordedExpenses,
            'inventory_cogs'     => $inventoryCogs,
            'commissions_cost'   => $commissionsEarned,
            'total_recorded_costs' => $totalCosts,
            'estimated_profit'   => $estimatedProfit,
        ]);
    }
}
