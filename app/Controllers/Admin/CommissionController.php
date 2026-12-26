<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Request;
use App\Helpers\AuditLogger;

class CommissionController extends Controller
{
    public function index(Request $request): void
    {
        $salonId = $this->salonId();

        $rules = $this->db()->fetchAll(
            "SELECT cr.*, st.full_name AS staff_name, s.name AS service_name, p.name AS product_name
             FROM commission_rules cr
             LEFT JOIN staff st ON st.id = cr.staff_id
             LEFT JOIN services s ON s.id = cr.service_id
             LEFT JOIN products p ON p.id = cr.product_id
             WHERE cr.salon_id = ? ORDER BY cr.id DESC",
            [$salonId]
        );

        $staffBalances = $this->db()->fetchAll(
            "SELECT st.id, st.full_name, st.designation,
                    COALESCE(SUM(CASE WHEN ct.status IN ('pending','approved') THEN ct.commission_amount + ct.incentive_amount ELSE 0 END), 0) AS unpaid_commission,
                    COALESCE(SUM(CASE WHEN ct.status = 'paid' THEN ct.commission_amount + ct.incentive_amount ELSE 0 END), 0) AS paid_commission
             FROM staff st
             LEFT JOIN commission_transactions ct ON ct.staff_id = st.id
             WHERE st.salon_id = ? AND st.employment_status = 'active'
             GROUP BY st.id, st.full_name, st.designation
             ORDER BY unpaid_commission DESC",
            [$salonId]
        );

        $settlements = $this->db()->fetchAll(
            "SELECT cs.*, st.full_name AS staff_name
             FROM commission_settlements cs
             INNER JOIN staff st ON st.id = cs.staff_id
             WHERE cs.salon_id = ? ORDER BY cs.created_at DESC LIMIT 30",
            [$salonId]
        );

        $staff = $this->db()->fetchAll("SELECT id, full_name FROM staff WHERE salon_id = ? AND employment_status = 'active' ORDER BY full_name ASC", [$salonId]);
        $services = $this->db()->fetchAll("SELECT id, name FROM services WHERE salon_id = ? AND is_active = 1 ORDER BY name ASC", [$salonId]);
        $products = $this->db()->fetchAll("SELECT id, name FROM products WHERE salon_id = ? AND is_active = 1 ORDER BY name ASC", [$salonId]);

        $this->view('admin/commissions/index', [
            'title'         => 'Commission Rules & Settlements',
            'breadcrumbs'   => [['label' => 'Admin', 'url' => '/admin/dashboard'], ['label' => 'Commissions']],
            'rules'         => $rules,
            'staffBalances' => $staffBalances,
            'settlements'   => $settlements,
            'staff'         => $staff,
            'services'      => $services,
            'products'      => $products,
        ]);
    }

    public function storeRule(Request $request): void
    {
        $salonId = $this->salonId();
        $itemType = $request->input('item_type') === 'product' ? 'product' : 'service';
        $ruleType = $request->input('rule_type') === 'fixed' ? 'fixed' : 'percentage';
        $rate = (float) $request->input('rule_value', 0);

        if ($rate <= 0) {
            $this->flash('error', 'Commission value must be greater than zero.');
            $this->redirect('/admin/commissions');
        }

        $this->db()->execute(
            "INSERT INTO commission_rules (salon_id, staff_id, item_type, service_id, product_id, rule_type, rule_value, apply_after_discount, is_active)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1)",
            [
                $salonId,
                $request->input('staff_id') ? (int) $request->input('staff_id') : null,
                $itemType,
                $itemType === 'service' && $request->input('service_id') ? (int) $request->input('service_id') : null,
                $itemType === 'product' && $request->input('product_id') ? (int) $request->input('product_id') : null,
                $ruleType,
                $rate,
                $request->input('apply_after_discount') ? 1 : 0,
            ]
        );

        $this->flash('success', 'Commission rule created.');
        $this->redirect('/admin/commissions');
    }

    public function settleStaff(Request $request): void
    {
        $salonId = $this->salonId();
        $staffId = (int) $request->input('staff_id');
        $incentive = max(0.0, (float) $request->input('incentive_bonus', 0));
        $deduction = max(0.0, (float) $request->input('deductions', 0));
        $method = (string) $request->input('payment_method', 'bank_transfer');

        $pending = $this->db()->fetchAll(
            "SELECT id, commission_amount, DATE(earned_at) AS dt FROM commission_transactions
             WHERE salon_id = ? AND staff_id = ? AND status IN ('pending','approved')",
            [$salonId, $staffId]
        );

        if (empty($pending) && $incentive <= 0) {
            $this->flash('warning', 'No pending commission transactions found for this staff member.');
            $this->redirect('/admin/commissions');
        }

        $totalComm = array_sum(array_map(static fn($r) => (float) $r['commission_amount'], $pending));
        $net = max(0.0, round($totalComm + $incentive - $deduction, 2));
        $dates = array_column($pending, 'dt');
        $pStart = !empty($dates) ? min($dates) : date('Y-m-d');
        $pEnd = !empty($dates) ? max($dates) : date('Y-m-d');
        $settleNum = 'STL-' . date('Ymd') . '-' . random_int(100, 999);

        $this->db()->transaction(function ($db) use ($salonId, $staffId, $settleNum, $pStart, $pEnd, $totalComm, $incentive, $deduction, $net, $method, $pending, $request) {
            $db->execute(
                "INSERT INTO commission_settlements (salon_id, staff_id, settlement_number, period_start, period_end, total_commission, incentive_bonus, deductions, net_payable, status, payment_method, paid_at, approved_by, notes)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'paid', ?, NOW(), ?, ?)",
                [$salonId, $staffId, $settleNum, $pStart, $pEnd, $totalComm, $incentive, $deduction, $net, $method, (int) $this->authUser()['id'], $request->input('notes') ?: null]
            );
            $settleId = $db->lastInsertId();

            if (!empty($pending)) {
                $ids = array_column($pending, 'id');
                $ph = implode(',', array_fill(0, count($ids), '?'));
                $db->execute(
                    "UPDATE commission_transactions SET status = 'paid', settlement_id = ? WHERE id IN ({$ph})",
                    array_merge([$settleId], $ids)
                );
            }

            AuditLogger::log($salonId, 'settle_commission', 'commission_settlement', $settleId, null, ['staff_id' => $staffId, 'net' => $net]);
        });

        $this->flash('success', "Settlement {$settleNum} marked paid.");
        $this->redirect('/admin/commissions');
    }
}
