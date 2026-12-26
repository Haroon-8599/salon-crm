<?php
declare(strict_types=1);

namespace App\Controllers\Receptionist;

use App\Core\Controller;
use App\Core\Request;
use App\Services\QueueService;

class QueueController extends Controller
{
    public function index(Request $request): void
    {
        $salonId = $this->salonId();
        $qs = new QueueService();
        $board = $qs->getQueueBoard($salonId);

        $customers = $this->db()->fetchAll(
            "SELECT id, full_name, phone FROM customers WHERE salon_id = ? AND status = 'active' ORDER BY full_name ASC LIMIT 200",
            [$salonId]
        );
        $services = $this->db()->fetchAll(
            "SELECT id, name, duration_minutes, base_price FROM services WHERE salon_id = ? AND is_active = 1 ORDER BY name ASC",
            [$salonId]
        );
        $staff = $this->db()->fetchAll(
            "SELECT id, full_name, availability_status FROM staff WHERE salon_id = ? AND employment_status = 'active' ORDER BY full_name ASC",
            [$salonId]
        );
        $upcomingAppts = $this->db()->fetchAll(
            "SELECT a.booking_ref, a.start_time, c.full_name AS customer_name, st.full_name AS staff_name
             FROM appointments a
             INNER JOIN customers c ON c.id = a.customer_id
             LEFT JOIN staff st ON st.id = a.primary_staff_id
             WHERE a.salon_id = ? AND a.appointment_date = CURDATE() AND a.status IN ('booked','confirmed')
             ORDER BY a.start_time ASC LIMIT 8",
            [$salonId]
        );

        $this->view('receptionist/queue', [
            'title'         => 'Walk-In Queue Management',
            'breadcrumbs'   => [['label' => 'Reception', 'url' => '/receptionist/calendar'], ['label' => 'Walk-in Queue']],
            'board'         => $board,
            'customers'     => $customers,
            'services'      => $services,
            'staff'         => $staff,
            'upcomingAppts' => $upcomingAppts,
        ]);
    }

    public function poll(Request $request): void
    {
        $board = (new QueueService())->getQueueBoard($this->salonId());
        $this->json(['success' => true, 'board' => $board]);
    }

    public function store(Request $request): void
    {
        $salonId = $this->salonId();
        $customerId = (int) $request->input('customer_id');

        // Allow inline quick customer creation from walk-in desk
        if ($customerId <= 0 && !empty($request->input('new_customer_name')) && !empty($request->input('new_customer_phone'))) {
            $phone = trim((string) $request->input('new_customer_phone'));
            $phoneNorm = normalize_phone($phone);
            $existing = $this->db()->fetch("SELECT id FROM customers WHERE salon_id = ? AND phone_normalized = ?", [$salonId, $phoneNorm]);
            if ($existing) {
                $customerId = (int) $existing['id'];
            } else {
                $code = 'CUST-' . random_int(10000, 99999);
                $this->db()->execute(
                    "INSERT INTO customers (salon_id, customer_code, full_name, phone, phone_normalized, segment, status) VALUES (?, ?, ?, ?, ?, 'new', 'active')",
                    [$salonId, $code, trim((string) $request->input('new_customer_name')), $phone, $phoneNorm]
                );
                $customerId = $this->db()->lastInsertId();
            }
        }

        if ($customerId <= 0) {
            $this->flash('error', 'Please select or register a walk-in customer.');
            $this->redirect('/receptionist/queue');
        }

        $res = (new QueueService())->addToQueue(
            $salonId,
            $customerId,
            (array) $request->input('service_ids', []),
            $request->input('staff_id') ? (int) $request->input('staff_id') : null,
            (string) $request->input('priority', 'normal'),
            $request->input('notes') ?: null
        );

        $this->flash('success', "Walk-in token {$res['token_display']} issued (Est. wait: ~{$res['est_wait']} mins).");
        $this->redirect('/receptionist/queue');
    }

    public function updateStatus(Request $request, array $params): void
    {
        $queueId = (int) ($params['id'] ?? 0);
        $status = (string) $request->input('status', '');
        $staffId = $request->input('staff_id') ? (int) $request->input('staff_id') : null;

        $res = (new QueueService())->updateQueueStatus($this->salonId(), $queueId, $status, $staffId);
        if ($request->wantsJson()) {
            $this->json(['success' => $res['ok'], 'message' => $res['message'] ?? 'Updated']);
            return;
        }
        $this->flash($res['ok'] ? 'success' : 'error', $res['ok'] ? 'Queue entry updated.' : $res['message']);
        $this->redirect('/receptionist/queue');
    }

    /**
     * Public TV / Lobby display showing ONLY token numbers & wait estimates without customer PII.
     */
    public function publicDisplay(Request $request): void
    {
        $salonId = $this->salonId();
        $board = (new QueueService())->getQueueBoard($salonId);

        $anonymized = [];
        foreach ($board['entries'] as $e) {
            $anonymized[] = [
                'token_display'          => $e['token_display'],
                'status'                 => $e['status'],
                'estimated_wait_minutes' => (int) $e['estimated_wait_minutes'],
                'staff_first_name'       => $e['staff_name'] ? explode(' ', $e['staff_name'])[0] : 'Next Stylist',
            ];
        }

        $this->view('receptionist/queue-display', [
            'title'   => 'Live Salon Queue Display',
            'entries' => $anonymized,
            'stats'   => $board['stats'],
        ], 'layouts/public');
    }
}
