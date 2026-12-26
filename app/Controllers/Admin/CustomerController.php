<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Helpers\AuditLogger;
use App\Helpers\Uploader;
use App\Helpers\Validator;
use App\Services\SegmentationService;

class CustomerController extends Controller
{
    public function index(Request $request): void
    {
        $salonId = $this->salonId();
        $q = trim((string) $request->query('q', ''));
        $segment = (string) $request->query('segment', '');
        $status = (string) $request->query('status', 'active');
        $sort = (string) $request->query('sort', 'recent');
        $page = max(1, (int) $request->query('page', 1));
        $perPage = 15;
        $offset = ($page - 1) * $perPage;

        $where = ["c.salon_id = ?"];
        $params = [$salonId];

        if ($status !== 'all') {
            $where[] = "c.status = ?";
            $params[] = $status;
        }
        if ($segment !== '' && in_array($segment, ['new', 'regular', 'vip', 'inactive'], true)) {
            $where[] = "c.segment = ?";
            $params[] = $segment;
        }
        if ($q !== '') {
            $like = '%' . $q . '%';
            $where[] = "(c.full_name LIKE ? OR c.phone LIKE ? OR c.email LIKE ? OR c.customer_code LIKE ?)";
            array_push($params, $like, $like, $like, $like);
        }

        $whereSql = implode(' AND ', $where);
        $orderSql = match ($sort) {
            'spend_desc'  => 'c.lifetime_spend DESC',
            'visits_desc' => 'c.total_visits DESC',
            'name_asc'    => 'c.full_name ASC',
            default       => 'COALESCE(c.last_visit_at, c.created_at) DESC',
        };

        $total = (int) $this->db()->fetchColumn("SELECT COUNT(*) FROM customers c WHERE {$whereSql}", $params);
        $totalPages = max(1, (int) ceil($total / $perPage));

        $customers = $this->db()->fetchAll(
            "SELECT c.*,
                    (SELECT mp.name FROM customer_memberships cm
                     INNER JOIN membership_plans mp ON mp.id = cm.plan_id
                     WHERE cm.customer_id = c.id AND cm.status = 'active' AND cm.end_date >= CURDATE()
                     ORDER BY cm.end_date DESC LIMIT 1) AS active_membership
             FROM customers c
             WHERE {$whereSql}
             ORDER BY {$orderSql}
             LIMIT {$perPage} OFFSET {$offset}",
            $params
        );

        $staffList = $this->db()->fetchAll(
            "SELECT id, full_name FROM staff WHERE salon_id = ? AND employment_status = 'active' ORDER BY full_name ASC",
            [$salonId]
        );

        $this->view('admin/customers/index', [
            'title'       => 'Customer CRM',
            'breadcrumbs' => [['label' => 'Admin', 'url' => '/admin/dashboard'], ['label' => 'Customer CRM']],
            'customers'   => $customers,
            'staffList'   => $staffList,
            'q'           => $q,
            'segment'     => $segment,
            'status'      => $status,
            'sort'        => $sort,
            'page'        => $page,
            'totalPages'  => $totalPages,
            'total'       => $total,
        ]);
    }

    public function exportCsv(Request $request): void
    {
        $salonId = $this->salonId();
        $rows = $this->db()->fetchAll(
            "SELECT customer_code, full_name, phone, email, segment, total_visits, lifetime_spend, loyalty_points, last_visit_at, status
             FROM customers WHERE salon_id = ? ORDER BY full_name ASC",
            [$salonId]
        );

        $data = [];
        foreach ($rows as $r) {
            $data[] = [
                $r['customer_code'],
                $r['full_name'],
                $r['phone'],
                $r['email'] ?? '',
                strtoupper($r['segment']),
                $r['total_visits'],
                $r['lifetime_spend'],
                $r['loyalty_points'],
                $r['last_visit_at'] ?? '',
                $r['status'],
            ];
        }

        Response::csv(
            'customers-' . date('Y-m-d') . '.csv',
            ['Customer ID', 'Full Name', 'Mobile', 'Email', 'Segment', 'Total Visits', 'Lifetime Spend', 'Loyalty Points', 'Last Visit', 'Status'],
            $data
        );
    }

    public function store(Request $request): void
    {
        $salonId = $this->salonId();
        $validator = new Validator();
        $clean = $validator->validate($request->all(), [
            'full_name' => 'required|min:2|max:140',
            'phone'     => 'required|phone',
            'email'     => 'email',
            'gender'    => 'in:female,male,other,prefer_not_to_say',
        ]);

        if ($validator->fails()) {
            $this->flash('error', $validator->firstError());
            $this->back('/admin/customers');
        }

        $phoneNorm = normalize_phone((string) $clean['phone']);
        $dup = $this->db()->fetch(
            "SELECT id, full_name, status FROM customers WHERE salon_id = ? AND phone_normalized = ? LIMIT 1",
            [$salonId, $phoneNorm]
        );

        if ($dup) {
            $this->flash('warning', "Duplicate detected: Customer {$dup['full_name']} already exists with this mobile number.");
            $this->redirect('/admin/customers/' . $dup['id']);
        }

        $code = 'CUST-' . str_pad((string) ($this->db()->fetchColumn("SELECT COUNT(*)+1 FROM customers WHERE salon_id = ?", [$salonId])), 4, '0', STR_PAD_LEFT);
        // Ensure uniqueness if archived/deleted rows exist
        while ($this->db()->fetchColumn("SELECT id FROM customers WHERE salon_id = ? AND customer_code = ?", [$salonId, $code])) {
            $code = 'CUST-' . random_int(10000, 99999);
        }

        $this->db()->execute(
            "INSERT INTO customers (salon_id, customer_code, full_name, phone, phone_normalized, email, gender, date_of_birth, anniversary_date, preferred_staff_id, service_preferences, segment, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'new', 'active')",
            [
                $salonId,
                $code,
                $clean['full_name'],
                $clean['phone'],
                $phoneNorm,
                $clean['email'],
                $clean['gender'],
                $request->input('date_of_birth') ?: null,
                $request->input('anniversary_date') ?: null,
                $request->input('preferred_staff_id') ? (int) $request->input('preferred_staff_id') : null,
                $request->input('service_preferences') ?: null,
            ]
        );

        $custId = $this->db()->lastInsertId();
        AuditLogger::log($salonId, 'create_customer', 'customer', $custId, null, ['name' => $clean['full_name'], 'phone' => $phoneNorm]);

        $this->flash('success', 'Customer registered successfully.');
        $this->redirect('/admin/customers/' . $custId);
    }

    public function show(Request $request, array $params): void
    {
        $salonId = $this->salonId();
        $custId = (int) ($params['id'] ?? 0);

        $customer = $this->db()->fetch(
            "SELECT c.*, st.full_name AS preferred_staff_name
             FROM customers c
             LEFT JOIN staff st ON st.id = c.preferred_staff_id
             WHERE c.id = ? AND c.salon_id = ?",
            [$custId, $salonId]
        );

        if (!$customer) {
            $this->flash('error', 'Customer record not found.');
            $this->redirect('/admin/customers');
        }

        $appointments = $this->db()->fetchAll(
            "SELECT a.*, st.full_name AS staff_name,
                    GROUP_CONCAT(aps.service_name SEPARATOR ', ') AS services_list
             FROM appointments a
             LEFT JOIN staff st ON st.id = a.primary_staff_id
             LEFT JOIN appointment_services aps ON aps.appointment_id = a.id
             WHERE a.customer_id = ? AND a.salon_id = ?
             GROUP BY a.id
             ORDER BY a.appointment_date DESC, a.start_time DESC LIMIT 30",
            [$custId, $salonId]
        );

        $invoices = $this->db()->fetchAll(
            "SELECT * FROM invoices WHERE customer_id = ? AND salon_id = ? ORDER BY invoice_date DESC LIMIT 30",
            [$custId, $salonId]
        );

        $payments = $this->db()->fetchAll(
            "SELECT p.*, i.invoice_number FROM payments p
             INNER JOIN invoices i ON i.id = p.invoice_id
             WHERE p.customer_id = ? AND p.salon_id = ? ORDER BY p.paid_at DESC LIMIT 30",
            [$custId, $salonId]
        );

        $memberships = $this->db()->fetchAll(
            "SELECT cm.*, mp.name AS plan_name, mp.service_discount_percent
             FROM customer_memberships cm
             INNER JOIN membership_plans mp ON mp.id = cm.plan_id
             WHERE cm.customer_id = ? AND cm.salon_id = ? ORDER BY cm.created_at DESC",
            [$custId, $salonId]
        );

        $loyaltyLedger = $this->db()->fetchAll(
            "SELECT * FROM loyalty_transactions WHERE customer_id = ? AND salon_id = ? ORDER BY created_at DESC LIMIT 30",
            [$custId, $salonId]
        );

        $feedback = $this->db()->fetchAll(
            "SELECT cf.*, st.full_name AS staff_name FROM customer_feedback cf
             LEFT JOIN staff st ON st.id = cf.staff_id
             WHERE cf.customer_id = ? AND cf.salon_id = ? ORDER BY cf.created_at DESC",
            [$custId, $salonId]
        );

        $consentsRows = $this->db()->fetchAll(
            "SELECT * FROM customer_consents WHERE customer_id = ? AND salon_id = ?",
            [$custId, $salonId]
        );
        $consents = [];
        foreach ($consentsRows as $cr) {
            $consents[$cr['consent_type']] = (int) $cr['is_granted'] === 1;
        }

        $notes = $this->db()->fetchAll(
            "SELECT cn.*, u.full_name AS author_name FROM customer_notes cn
             LEFT JOIN users u ON u.id = cn.created_by
             WHERE cn.customer_id = ? AND cn.salon_id = ? ORDER BY cn.created_at DESC",
            [$custId, $salonId]
        );

        $photos = $this->db()->fetchAll(
            "SELECT * FROM customer_photos WHERE customer_id = ? AND salon_id = ? ORDER BY created_at DESC",
            [$custId, $salonId]
        );

        $staffList = $this->db()->fetchAll(
            "SELECT id, full_name FROM staff WHERE salon_id = ? AND employment_status = 'active' ORDER BY full_name ASC",
            [$salonId]
        );

        $this->view('admin/customers/show', [
            'title'         => $customer['full_name'],
            'breadcrumbs'   => [
                ['label' => 'Admin', 'url' => '/admin/dashboard'],
                ['label' => 'Customers', 'url' => '/admin/customers'],
                ['label' => $customer['full_name']],
            ],
            'customer'      => $customer,
            'appointments'  => $appointments,
            'invoices'      => $invoices,
            'payments'      => $payments,
            'memberships'   => $memberships,
            'loyaltyLedger' => $loyaltyLedger,
            'feedback'      => $feedback,
            'consents'      => $consents,
            'notes'         => $notes,
            'photos'        => $photos,
            'staffList'     => $staffList,
        ]);
    }

    public function update(Request $request, array $params): void
    {
        $salonId = $this->salonId();
        $custId = (int) ($params['id'] ?? 0);

        $existing = $this->db()->fetch("SELECT * FROM customers WHERE id = ? AND salon_id = ?", [$custId, $salonId]);
        if (!$existing) {
            $this->flash('error', 'Customer not found.');
            $this->redirect('/admin/customers');
        }

        $validator = new Validator();
        $clean = $validator->validate($request->all(), [
            'full_name' => 'required|min:2|max:140',
            'phone'     => 'required|phone',
            'email'     => 'email',
        ]);
        if ($validator->fails()) {
            $this->flash('error', $validator->firstError());
            $this->redirect('/admin/customers/' . $custId);
        }

        $phoneNorm = normalize_phone((string) $clean['phone']);
        $dup = $this->db()->fetchColumn(
            "SELECT id FROM customers WHERE salon_id = ? AND phone_normalized = ? AND id != ? LIMIT 1",
            [$salonId, $phoneNorm, $custId]
        );
        if ($dup) {
            $this->flash('error', 'Another customer already uses this normalized mobile number.');
            $this->redirect('/admin/customers/' . $custId);
        }

        $this->db()->execute(
            "UPDATE customers SET full_name = ?, phone = ?, phone_normalized = ?, email = ?, gender = ?,
             date_of_birth = ?, anniversary_date = ?, address = ?, preferred_staff_id = ?, preferred_services = ?, service_preferences = ?
             WHERE id = ? AND salon_id = ?",
            [
                $clean['full_name'],
                $clean['phone'],
                $phoneNorm,
                $clean['email'],
                $request->input('gender') ?: null,
                $request->input('date_of_birth') ?: null,
                $request->input('anniversary_date') ?: null,
                $request->input('address') ?: null,
                $request->input('preferred_staff_id') ? (int) $request->input('preferred_staff_id') : null,
                $request->input('preferred_services') ?: null,
                $request->input('service_preferences') ?: null,
                $custId,
                $salonId,
            ]
        );

        AuditLogger::log($salonId, 'update_customer', 'customer', $custId);
        $this->flash('success', 'Customer details updated.');
        $this->redirect('/admin/customers/' . $custId);
    }

    public function toggleArchive(Request $request, array $params): void
    {
        $salonId = $this->salonId();
        $custId = (int) ($params['id'] ?? 0);
        $cust = $this->db()->fetch("SELECT id, status FROM customers WHERE id = ? AND salon_id = ?", [$custId, $salonId]);
        if (!$cust) {
            $this->flash('error', 'Customer not found.');
            $this->redirect('/admin/customers');
        }

        $newStatus = $cust['status'] === 'active' ? 'archived' : 'active';
        $this->db()->execute(
            "UPDATE customers SET status = ?, archived_at = ? WHERE id = ? AND salon_id = ?",
            [$newStatus, $newStatus === 'archived' ? date('Y-m-d H:i:s') : null, $custId, $salonId]
        );
        AuditLogger::log($salonId, 'customer_' . $newStatus, 'customer', $custId);
        $this->flash('success', 'Customer ' . ($newStatus === 'archived' ? 'archived.' : 'reactivated.'));
        $this->redirect('/admin/customers/' . $custId);
    }

    public function saveConsent(Request $request, array $params): void
    {
        $salonId = $this->salonId();
        $custId = (int) ($params['id'] ?? 0);
        $cust = $this->db()->fetch("SELECT id FROM customers WHERE id = ? AND salon_id = ?", [$custId, $salonId]);
        if (!$cust) {
            $this->redirect('/admin/customers');
        }

        $types = ['treatment_notes', 'before_after_photos', 'marketing_whatsapp', 'marketing_sms', 'marketing_email'];
        $uid = (int) $this->authUser()['id'];

        foreach ($types as $t) {
            $granted = $request->input('consent_' . $t) ? 1 : 0;
            $this->db()->execute(
                "INSERT INTO customer_consents (salon_id, customer_id, consent_type, is_granted, granted_at, revoked_at, captured_by)
                 VALUES (?, ?, ?, ?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE is_granted = VALUES(is_granted),
                     granted_at = IF(VALUES(is_granted)=1, NOW(), granted_at),
                     revoked_at = IF(VALUES(is_granted)=0, NOW(), NULL),
                     captured_by = VALUES(captured_by)",
                [$salonId, $custId, $t, $granted, $granted ? date('Y-m-d H:i:s') : null, $granted ? null : date('Y-m-d H:i:s'), $uid]
            );
        }

        AuditLogger::log($salonId, 'update_consents', 'customer', $custId);
        $this->flash('success', 'Customer consent preferences saved.');
        $this->redirect('/admin/customers/' . $custId);
    }

    public function addNote(Request $request, array $params): void
    {
        $salonId = $this->salonId();
        $custId = (int) ($params['id'] ?? 0);
        $noteType = (string) $request->input('note_type', 'general');
        $noteText = trim((string) $request->input('note', ''));
        $isSensitive = in_array($noteType, ['treatment', 'allergy'], true) || (bool) $request->input('is_sensitive');

        if ($noteText === '') {
            $this->flash('error', 'Note cannot be empty.');
            $this->redirect('/admin/customers/' . $custId);
        }

        if ($isSensitive) {
            $consent = (int) $this->db()->fetchColumn(
                "SELECT is_granted FROM customer_consents WHERE customer_id = ? AND salon_id = ? AND consent_type = 'treatment_notes'",
                [$custId, $salonId]
            );
            if ($consent !== 1) {
                $this->flash('error', 'Treatment/sensitive notes require recorded customer consent first.');
                $this->redirect('/admin/customers/' . $custId);
            }
        }

        $this->db()->execute(
            "INSERT INTO customer_notes (salon_id, customer_id, created_by, note_type, is_sensitive, note)
             VALUES (?, ?, ?, ?, ?, ?)",
            [$salonId, $custId, (int) $this->authUser()['id'], $noteType, $isSensitive ? 1 : 0, $noteText]
        );

        $this->flash('success', 'Customer note added.');
        $this->redirect('/admin/customers/' . $custId);
    }

    public function uploadPhoto(Request $request, array $params): void
    {
        $salonId = $this->salonId();
        $custId = (int) ($params['id'] ?? 0);

        $consent = (int) $this->db()->fetchColumn(
            "SELECT is_granted FROM customer_consents WHERE customer_id = ? AND salon_id = ? AND consent_type = 'before_after_photos'",
            [$custId, $salonId]
        );
        if ($consent !== 1) {
            $this->flash('error', 'Before/after photography requires explicit customer consent first.');
            $this->redirect('/admin/customers/' . $custId);
        }

        $up = Uploader::uploadImage($request->file('photo'), 'customers', $salonId);
        if (!$up['uploaded']) {
            $this->flash('error', $up['error'] ?: 'Please select an image file.');
            $this->redirect('/admin/customers/' . $custId);
        }

        $this->db()->execute(
            "INSERT INTO customer_photos (salon_id, customer_id, photo_type, file_path, caption, consent_verified, uploaded_by)
             VALUES (?, ?, ?, ?, ?, 1, ?)",
            [
                $salonId,
                $custId,
                in_array($request->input('photo_type'), ['before', 'after', 'profile'], true) ? $request->input('photo_type') : 'after',
                $up['path'],
                $request->input('caption') ?: null,
                (int) $this->authUser()['id'],
            ]
        );

        $this->flash('success', 'Customer photo uploaded securely.');
        $this->redirect('/admin/customers/' . $custId);
    }

    public function recalculateSegments(Request $request): void
    {
        $seg = new SegmentationService();
        $count = $seg->recalculateAll($this->salonId());
        $this->flash('success', "Customer segments recalculated for {$count} active customers.");
        $this->redirect('/admin/customers');
    }
}
