<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Request;
use App\Helpers\AuditLogger;
use App\Services\MembershipService;

class MembershipController extends Controller
{
    public function index(Request $request): void
    {
        $salonId = $this->salonId();

        // Auto-expire past memberships
        $this->db()->execute(
            "UPDATE customer_memberships SET status = 'expired' WHERE salon_id = ? AND status = 'active' AND end_date < CURDATE()",
            [$salonId]
        );

        $plans = $this->db()->fetchAll(
            "SELECT mp.*,
                    (SELECT COUNT(*) FROM customer_memberships cm WHERE cm.plan_id = mp.id AND cm.status = 'active') AS active_subscribers
             FROM membership_plans mp WHERE mp.salon_id = ? ORDER BY mp.price ASC",
            [$salonId]
        );

        $subscriptions = $this->db()->fetchAll(
            "SELECT cm.*, c.full_name AS customer_name, c.phone AS customer_phone, mp.name AS plan_name, mp.tier_badge
             FROM customer_memberships cm
             INNER JOIN customers c ON c.id = cm.customer_id
             INNER JOIN membership_plans mp ON mp.id = cm.plan_id
             WHERE cm.salon_id = ?
             ORDER BY FIELD(cm.status, 'active', 'expired', 'exhausted', 'cancelled'), cm.end_date ASC LIMIT 60",
            [$salonId]
        );

        $loyaltyLogs = $this->db()->fetchAll(
            "SELECT lt.*, c.full_name AS customer_name
             FROM loyalty_transactions lt
             INNER JOIN customers c ON c.id = lt.customer_id
             WHERE lt.salon_id = ? ORDER BY lt.created_at DESC LIMIT 30",
            [$salonId]
        );

        $customers = $this->db()->fetchAll(
            "SELECT id, full_name, phone, loyalty_points FROM customers WHERE salon_id = ? AND status = 'active' ORDER BY full_name ASC LIMIT 200",
            [$salonId]
        );

        $this->view('admin/memberships/index', [
            'title'         => 'Memberships & Loyalty Management',
            'breadcrumbs'   => [['label' => 'Admin', 'url' => '/admin/dashboard'], ['label' => 'Memberships']],
            'plans'         => $plans,
            'subscriptions' => $subscriptions,
            'loyaltyLogs'   => $loyaltyLogs,
            'customers'     => $customers,
        ]);
    }

    public function storePlan(Request $request): void
    {
        $salonId = $this->salonId();
        $name = trim((string) $request->input('name', ''));
        $price = (float) $request->input('price', 0);
        if ($name === '' || $price <= 0) {
            $this->flash('error', 'Plan name and valid price are required.');
            $this->redirect('/admin/memberships');
        }

        $this->db()->execute(
            "INSERT INTO membership_plans (salon_id, name, tier_badge, description, price, validity_days, service_discount_percent, product_discount_percent, complimentary_sessions, max_usage_limit, terms_conditions, accent_color, is_active)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)",
            [
                $salonId,
                $name,
                $request->input('tier_badge', 'Custom'),
                $request->input('description') ?: null,
                $price,
                max(15, (int) $request->input('validity_days', 180)),
                (float) $request->input('service_discount_percent', 10),
                (float) $request->input('product_discount_percent', 5),
                max(0, (int) $request->input('complimentary_sessions', 0)),
                $request->input('max_usage_limit') !== '' ? (int) $request->input('max_usage_limit') : null,
                $request->input('terms_conditions') ?: null,
                $request->input('accent_color', '#6D28D9'),
            ]
        );

        $this->flash('success', 'Membership plan created.');
        $this->redirect('/admin/memberships');
    }

    public function assignMembership(Request $request): void
    {
        $salonId = $this->salonId();
        $customerId = (int) $request->input('customer_id');
        $planId = (int) $request->input('plan_id');

        $plan = $this->db()->fetch("SELECT * FROM membership_plans WHERE id = ? AND salon_id = ? AND is_active = 1", [$planId, $salonId]);
        $cust = $this->db()->fetch("SELECT id, full_name FROM customers WHERE id = ? AND salon_id = ?", [$customerId, $salonId]);
        if (!$plan || !$cust) {
            $this->flash('error', 'Invalid customer or membership plan.');
            $this->redirect('/admin/memberships');
        }

        $start = date('Y-m-d');
        $end = date('Y-m-d', strtotime('+' . (int) $plan['validity_days'] . ' days'));
        $code = 'MEM-' . date('ym') . '-' . strtoupper(bin2hex(random_bytes(2)));

        $this->db()->transaction(function ($db) use ($salonId, $customerId, $planId, $code, $plan, $start, $end, $cust) {
            $db->execute(
                "INSERT INTO customer_memberships (salon_id, customer_id, plan_id, membership_code, amount_paid, start_date, end_date, remaining_sessions, status)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'active')",
                [$salonId, $customerId, $planId, $code, (float) $plan['price'], $start, $end, (int) $plan['complimentary_sessions']]
            );
            $memId = $db->lastInsertId();

            // Record invoice for membership purchase so revenue is accurately tracked
            $invNum = 'MEMINV-' . date('Ymd') . '-' . random_int(100, 999);
            $db->execute(
                "INSERT INTO invoices (salon_id, invoice_number, customer_id, customer_membership_id, invoice_date, subtotal, total_amount, paid_amount, balance_due, payment_status, status, created_by)
                 VALUES (?, ?, ?, ?, NOW(), ?, ?, ?, 0, 'paid', 'finalized', ?)",
                [$salonId, $invNum, $customerId, $memId, (float) $plan['price'], (float) $plan['price'], (float) $plan['price'], (int) $this->authUser()['id']]
            );
            $invId = $db->lastInsertId();
            $db->execute(
                "INSERT INTO invoice_items (salon_id, invoice_id, item_type, item_name, quantity, unit_price, line_total)
                 VALUES (?, ?, 'membership', ?, 1, ?, ?)",
                [$salonId, $invId, $plan['name'] . ' Membership', (float) $plan['price'], (float) $plan['price']]
            );
            $db->execute(
                "INSERT INTO payments (salon_id, invoice_id, customer_id, payment_method, amount, payment_status, received_by)
                 VALUES (?, ?, ?, 'upi', ?, 'verified', ?)",
                [$salonId, $invId, $customerId, (float) $plan['price'], (int) $this->authUser()['id']]
            );

            AuditLogger::log($salonId, 'assign_membership', 'customer_membership', $memId, null, ['customer' => $cust['full_name'], 'plan' => $plan['name']]);
        });

        $this->flash('success', "Membership {$code} activated for {$cust['full_name']}.");
        $this->redirect('/admin/memberships');
    }

    public function adjustLoyalty(Request $request): void
    {
        $salonId = $this->salonId();
        $custId = (int) $request->input('customer_id');
        $points = (int) $request->input('points', 0);
        $type = (string) $request->input('transaction_type', 'referral_bonus');
        $desc = trim((string) $request->input('description', 'Loyalty bonus'));

        if ($custId <= 0 || $points === 0) {
            $this->flash('error', 'Select customer and non-zero points.');
            $this->redirect('/admin/memberships');
        }

        try {
            $this->db()->transaction(function () use ($salonId, $custId, $type, $points, $desc) {
                (new MembershipService())->recordLoyalty($salonId, $custId, $type, $points, 'manual_bonus', time(), $desc);
            });
            $this->flash('success', 'Loyalty points updated in ledger.');
        } catch (\Throwable $e) {
            $this->flash('error', $e->getMessage());
        }
        $this->redirect('/admin/memberships');
    }
}
