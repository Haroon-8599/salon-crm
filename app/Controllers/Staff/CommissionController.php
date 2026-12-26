<?php
declare(strict_types=1);

namespace App\Controllers\Staff;

use App\Core\Controller;
use App\Core\Request;

class CommissionController extends Controller
{
    public function index(Request $request): void
    {
        $salonId = $this->salonId();
        $staffId = (int) ($this->authUser()['staff_id'] ?? 0);

        $stats = $this->db()->fetch(
            "SELECT
                COUNT(DISTINCT CASE WHEN DATE(ct.earned_at) = CURDATE() THEN ct.invoice_id END) AS today_services,
                COUNT(DISTINCT CASE WHEN YEARWEEK(ct.earned_at, 1) = YEARWEEK(CURDATE(), 1) THEN ct.invoice_id END) AS week_services,
                COUNT(DISTINCT CASE WHEN DATE_FORMAT(ct.earned_at, '%Y-%m') = DATE_FORMAT(CURDATE(), '%Y-%m') THEN ct.invoice_id END) AS month_services,
                COALESCE(SUM(ct.base_amount), 0) AS revenue_generated,
                COALESCE(SUM(ct.commission_amount), 0) AS total_commission,
                COALESCE(SUM(ct.incentive_amount), 0) AS total_incentives,
                COALESCE(SUM(CASE WHEN ct.status IN ('pending','approved') THEN ct.commission_amount + ct.incentive_amount ELSE 0 END), 0) AS pending_commission,
                COALESCE(SUM(CASE WHEN ct.status = 'paid' THEN ct.commission_amount + ct.incentive_amount ELSE 0 END), 0) AS paid_commission
             FROM commission_transactions ct
             WHERE ct.salon_id = ? AND ct.staff_id = ? AND ct.status != 'reversed'",
            [$salonId, $staffId]
        ) ?: [];

        $history = $this->db()->fetchAll(
            "SELECT ct.*, i.invoice_number, ii.item_name
             FROM commission_transactions ct
             INNER JOIN invoices i ON i.id = ct.invoice_id
             INNER JOIN invoice_items ii ON ii.id = ct.invoice_item_id
             WHERE ct.salon_id = ? AND ct.staff_id = ?
             ORDER BY ct.earned_at DESC LIMIT 60",
            [$salonId, $staffId]
        );

        $settlements = $this->db()->fetchAll(
            "SELECT * FROM commission_settlements WHERE salon_id = ? AND staff_id = ? ORDER BY created_at DESC LIMIT 20",
            [$salonId, $staffId]
        );

        $this->view('staff/commissions', [
            'title'       => 'My Commission Dashboard',
            'breadcrumbs' => [['label' => 'Staff', 'url' => '/staff/dashboard'], ['label' => 'Commissions']],
            'stats'       => $stats,
            'history'     => $history,
            'settlements' => $settlements,
        ]);
    }
}
