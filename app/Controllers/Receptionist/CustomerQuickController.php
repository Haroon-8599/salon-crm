<?php
declare(strict_types=1);

namespace App\Controllers\Receptionist;

use App\Core\Controller;
use App\Core\Request;
use App\Helpers\AuditLogger;
use App\Helpers\Validator;
use App\Services\MembershipService;

class CustomerQuickController extends Controller
{
    public function index(Request $request): void
    {
        $salonId = $this->salonId();
        $q = trim((string) $request->query('q', ''));
        $params = [$salonId];
        $where = "c.salon_id = ? AND c.status = 'active'";
        if ($q !== '') {
            $like = '%' . $q . '%';
            $where .= " AND (c.full_name LIKE ? OR c.phone LIKE ? OR c.customer_code LIKE ?)";
            array_push($params, $like, $like, $like);
        }

        $customers = $this->db()->fetchAll(
            "SELECT c.*,
                    (SELECT mp.name FROM customer_memberships cm INNER JOIN membership_plans mp ON mp.id = cm.plan_id
                     WHERE cm.customer_id = c.id AND cm.status = 'active' AND cm.end_date >= CURDATE() LIMIT 1) AS active_membership
             FROM customers c WHERE {$where} ORDER BY COALESCE(c.last_visit_at, c.created_at) DESC LIMIT 40",
            $params
        );

        $this->view('receptionist/customers', [
            'title'       => 'Quick Customer Registration & Desk',
            'breadcrumbs' => [['label' => 'Reception', 'url' => '/receptionist/calendar'], ['label' => 'Customer Desk']],
            'customers'   => $customers,
            'q'           => $q,
        ]);
    }

    public function quickStore(Request $request): void
    {
        $salonId = $this->salonId();
        $validator = new Validator();
        $clean = $validator->validate($request->all(), [
            'full_name' => 'required|min:2|max:140',
            'phone'     => 'required|phone',
            'email'     => 'email',
        ]);

        if ($validator->fails()) {
            $this->flash('error', $validator->firstError());
            $this->redirect('/receptionist/customers');
        }

        $phoneNorm = normalize_phone((string) $clean['phone']);
        $dup = $this->db()->fetch("SELECT id, full_name FROM customers WHERE salon_id = ? AND phone_normalized = ?", [$salonId, $phoneNorm]);
        if ($dup) {
            $this->flash('warning', "Customer {$dup['full_name']} already exists with this mobile number.");
            $this->redirect('/receptionist/customers?q=' . urlencode($phoneNorm));
        }

        $code = 'CUST-' . random_int(10000, 99999);
        $this->db()->execute(
            "INSERT INTO customers (salon_id, customer_code, full_name, phone, phone_normalized, email, gender, service_preferences, segment, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'new', 'active')",
            [
                $salonId,
                $code,
                $clean['full_name'],
                $clean['phone'],
                $phoneNorm,
                $clean['email'],
                $request->input('gender') ?: null,
                $request->input('service_preferences') ?: null,
            ]
        );
        $custId = $this->db()->lastInsertId();
        AuditLogger::log($salonId, 'quick_register_customer', 'customer', $custId);

        $actionAfter = $request->input('after_action', 'stay');
        if ($actionAfter === 'pos') {
            $this->redirect('/receptionist/pos?customer_id=' . $custId);
        } elseif ($actionAfter === 'queue') {
            $this->redirect('/receptionist/queue');
        }
        $this->flash('success', 'Customer registered and synced with CRM.');
        $this->redirect('/receptionist/customers?q=' . urlencode($clean['full_name']));
    }

    public function lookup(Request $request): void
    {
        $salonId = $this->salonId();
        $id = (int) $request->query('id', 0);
        $q = trim((string) $request->query('q', ''));

        if ($id > 0) {
            $rows = $this->db()->fetchAll(
                "SELECT id, customer_code, full_name, phone, email, loyalty_points, segment, service_preferences
                 FROM customers WHERE salon_id = ? AND id = ? AND status = 'active' LIMIT 1",
                [$salonId, $id]
            );
        } else {
            $phoneNorm = normalize_phone($q);
            $like = '%' . $q . '%';
            $rows = $this->db()->fetchAll(
                "SELECT id, customer_code, full_name, phone, email, loyalty_points, segment, service_preferences
                 FROM customers
                 WHERE salon_id = ? AND status = 'active' AND (full_name LIKE ? OR phone LIKE ? OR phone_normalized = ? OR customer_code LIKE ?)
                 ORDER BY full_name ASC LIMIT 20",
                [$salonId, $like, $like, $phoneNorm, $like]
            );
        }

        $memSvc = new MembershipService();
        foreach ($rows as &$r) {
            $r['membership'] = $memSvc->getActiveCustomerMembership($salonId, (int) $r['id']);
        }

        $this->json(['success' => true, 'customers' => $rows]);
    }
}
