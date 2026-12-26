<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Services\ReportService;

class ReportController extends Controller
{
    public function index(Request $request): void
    {
        $salonId = $this->salonId();
        $preset = (string) $request->query('range', 'current_month');
        $reportType = (string) $request->query('type', 'sales_summary');
        $rs = new ReportService();
        [$startDate, $endDate] = $rs->resolveDateRange($preset, $request->query('start_date'), $request->query('end_date'));

        $financial = $rs->financialReport($salonId, $startDate, $endDate);

        $serviceRevenue = $this->db()->fetchAll(
            "SELECT ii.item_name, COUNT(*) AS qty_sold, COALESCE(SUM(ii.line_total), 0) AS revenue
             FROM invoice_items ii
             INNER JOIN invoices i ON i.id = ii.invoice_id
             WHERE ii.salon_id = ? AND ii.item_type = 'service' AND DATE(i.invoice_date) BETWEEN ? AND ? AND i.status = 'finalized'
             GROUP BY ii.service_id, ii.item_name ORDER BY revenue DESC",
            [$salonId, $startDate, $endDate]
        );

        $staffRevenue = $this->db()->fetchAll(
            "SELECT st.full_name, COUNT(DISTINCT ii.invoice_id) AS bills, COALESCE(SUM(ii.line_total), 0) AS revenue,
                    COALESCE((SELECT SUM(ct.commission_amount) FROM commission_transactions ct WHERE ct.staff_id = st.id AND DATE(ct.earned_at) BETWEEN ? AND ? AND ct.status != 'reversed'), 0) AS commission
             FROM invoice_items ii
             INNER JOIN invoices i ON i.id = ii.invoice_id
             INNER JOIN staff st ON st.id = ii.staff_id
             WHERE ii.salon_id = ? AND DATE(i.invoice_date) BETWEEN ? AND ? AND i.status = 'finalized'
             GROUP BY st.id, st.full_name ORDER BY revenue DESC",
            [$startDate, $endDate, $salonId, $startDate, $endDate]
        );

        $productSales = $this->db()->fetchAll(
            "SELECT ii.item_name, SUM(ii.quantity) AS qty_sold, COALESCE(SUM(ii.line_total), 0) AS revenue
             FROM invoice_items ii
             INNER JOIN invoices i ON i.id = ii.invoice_id
             WHERE ii.salon_id = ? AND ii.item_type = 'product' AND DATE(i.invoice_date) BETWEEN ? AND ? AND i.status = 'finalized'
             GROUP BY ii.product_id, ii.item_name ORDER BY revenue DESC",
            [$salonId, $startDate, $endDate]
        );

        $customerSpending = $this->db()->fetchAll(
            "SELECT c.full_name, c.phone, c.segment, COUNT(i.id) AS invoices_cnt, COALESCE(SUM(i.paid_amount - i.refunded_amount), 0) AS total_spent
             FROM invoices i
             INNER JOIN customers c ON c.id = i.customer_id
             WHERE i.salon_id = ? AND DATE(i.invoice_date) BETWEEN ? AND ? AND i.status = 'finalized'
             GROUP BY c.id, c.full_name, c.phone, c.segment ORDER BY total_spent DESC LIMIT 25",
            [$salonId, $startDate, $endDate]
        );

        $paymentMethods = $this->db()->fetchAll(
            "SELECT payment_method, COUNT(*) AS tx_count, COALESCE(SUM(amount), 0) AS total
             FROM payments WHERE salon_id = ? AND DATE(paid_at) BETWEEN ? AND ? AND payment_status = 'verified'
             GROUP BY payment_method ORDER BY total DESC",
            [$salonId, $startDate, $endDate]
        );

        $cancellations = $this->db()->fetchAll(
            "SELECT a.booking_ref, a.appointment_date, a.status, a.cancellation_reason, c.full_name AS customer_name, st.full_name AS staff_name
             FROM appointments a
             INNER JOIN customers c ON c.id = a.customer_id
             LEFT JOIN staff st ON st.id = a.primary_staff_id
             WHERE a.salon_id = ? AND a.appointment_date BETWEEN ? AND ? AND a.status IN ('cancelled','no_show')
             ORDER BY a.appointment_date DESC",
            [$salonId, $startDate, $endDate]
        );

        $expenses = $this->db()->fetchAll(
            "SELECT category, COUNT(*) AS entries, COALESCE(SUM(amount), 0) AS total
             FROM expenses WHERE salon_id = ? AND expense_date BETWEEN ? AND ?
             GROUP BY category ORDER BY total DESC",
            [$salonId, $startDate, $endDate]
        );

        $consumption = $this->db()->fetchAll(
            "SELECT p.name, p.measurement_unit, SUM(ABS(im.quantity_change)) AS qty_consumed, SUM(ABS(im.quantity_change) * im.unit_cost) AS cost_value
             FROM inventory_movements im
             INNER JOIN products p ON p.id = im.product_id
             WHERE im.salon_id = ? AND im.movement_type = 'service_consumption' AND DATE(im.created_at) BETWEEN ? AND ?
             GROUP BY p.id, p.name, p.measurement_unit ORDER BY cost_value DESC",
            [$salonId, $startDate, $endDate]
        );

        $outstanding = $this->db()->fetchAll(
            "SELECT i.invoice_number, i.invoice_date, i.total_amount, i.paid_amount, i.balance_due, c.full_name, c.phone
             FROM invoices i INNER JOIN customers c ON c.id = i.customer_id
             WHERE i.salon_id = ? AND i.status = 'finalized' AND i.balance_due > 0
             ORDER BY i.invoice_date ASC",
            [$salonId]
        );

        if ($request->query('export') === 'csv') {
            $rows = [];
            foreach ($serviceRevenue as $sr) {
                $rows[] = ['Service', $sr['item_name'], $sr['qty_sold'], $sr['revenue']];
            }
            foreach ($productSales as $ps) {
                $rows[] = ['Product', $ps['item_name'], $ps['qty_sold'], $ps['revenue']];
            }
            Response::csv("salon-report-{$startDate}-to-{$endDate}.csv", ['Type', 'Item Name', 'Quantity', 'Revenue'], $rows);
        }

        $layout = $request->query('print') === '1' ? 'layouts/print' : 'layouts/app';

        $this->view('admin/reports/index', [
            'title'            => 'Sales Reports & Business Analytics',
            'breadcrumbs'      => [['label' => 'Admin', 'url' => '/admin/dashboard'], ['label' => 'Reports']],
            'preset'           => $preset,
            'reportType'       => $reportType,
            'startDate'        => $startDate,
            'endDate'          => $endDate,
            'financial'        => $financial,
            'serviceRevenue'   => $serviceRevenue,
            'staffRevenue'     => $staffRevenue,
            'productSales'     => $productSales,
            'customerSpending' => $customerSpending,
            'paymentMethods'   => $paymentMethods,
            'cancellations'    => $cancellations,
            'expenses'         => $expenses,
            'consumption'      => $consumption,
            'outstanding'      => $outstanding,
        ], $layout);
    }
}
