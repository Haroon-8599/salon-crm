<?php
declare(strict_types=1);

namespace App\Controllers\Receptionist;

use App\Core\Controller;
use App\Core\Request;
use App\Services\BookingService;

class CalendarController extends Controller
{
    public function index(Request $request): void
    {
        $salonId = $this->salonId();
        $staffList = $this->db()->fetchAll(
            "SELECT id, full_name, designation, availability_status FROM staff WHERE salon_id = ? AND employment_status = 'active' ORDER BY full_name ASC",
            [$salonId]
        );
        $services = $this->db()->fetchAll(
            "SELECT id, name, base_price, discounted_price, duration_minutes FROM services WHERE salon_id = ? AND is_active = 1 ORDER BY name ASC",
            [$salonId]
        );
        $customers = $this->db()->fetchAll(
            "SELECT id, full_name, phone FROM customers WHERE salon_id = ? AND status = 'active' ORDER BY full_name ASC LIMIT 200",
            [$salonId]
        );

        $this->view('receptionist/calendar', [
            'title'       => 'Appointment Calendar',
            'breadcrumbs' => [['label' => 'Reception', 'url' => '/receptionist/calendar'], ['label' => 'Calendar']],
            'staffList'   => $staffList,
            'services'    => $services,
            'customers'   => $customers,
            'initialDate' => (string) $request->query('date', date('Y-m-d')),
        ]);
    }

    public function events(Request $request): void
    {
        $salonId = $this->salonId();
        $start = substr((string) $request->query('start', date('Y-m-01')), 0, 10);
        $end = substr((string) $request->query('end', date('Y-m-t')), 0, 10);
        $staffFilter = (int) $request->query('staff_id', 0);
        $serviceFilter = (int) $request->query('service_id', 0);

        $where = ["a.salon_id = ?", "a.appointment_date BETWEEN ? AND ?"];
        $params = [$salonId, $start, $end];

        if ($staffFilter > 0) {
            $where[] = "a.primary_staff_id = ?";
            $params[] = $staffFilter;
        }
        if ($serviceFilter > 0) {
            $where[] = "EXISTS (SELECT 1 FROM appointment_services aps2 WHERE aps2.appointment_id = a.id AND aps2.service_id = ?)";
            $params[] = $serviceFilter;
        }

        $rows = $this->db()->fetchAll(
            "SELECT a.*, c.full_name AS customer_name, c.phone AS customer_phone, st.full_name AS staff_name,
                    GROUP_CONCAT(aps.service_name SEPARATOR ', ') AS services_list
             FROM appointments a
             INNER JOIN customers c ON c.id = a.customer_id
             LEFT JOIN staff st ON st.id = a.primary_staff_id
             LEFT JOIN appointment_services aps ON aps.appointment_id = a.id
             WHERE " . implode(' AND ', $where) . "
             GROUP BY a.id
             ORDER BY a.appointment_date ASC, a.start_time ASC",
            $params
        );

        $colors = [
            'booked'     => '#F59E0B',
            'confirmed'  => '#6D28D9',
            'checked_in' => '#0EA5E9',
            'waiting'    => '#FB923C',
            'in_service' => '#EC4899',
            'completed'  => '#16A34A',
            'cancelled'  => '#94A3B8',
            'no_show'    => '#DC2626',
        ];

        $events = [];
        foreach ($rows as $r) {
            $events[] = [
                'id'              => (int) $r['id'],
                'title'           => $r['customer_name'] . ' (' . ($r['staff_name'] ?: 'Unassigned') . ')',
                'start'           => $r['appointment_date'] . 'T' . $r['start_time'],
                'end'             => $r['appointment_date'] . 'T' . $r['end_time'],
                'backgroundColor' => $colors[$r['status']] ?? '#6D28D9',
                'borderColor'     => $colors[$r['status']] ?? '#6D28D9',
                'extendedProps'   => [
                    'booking_ref'    => $r['booking_ref'],
                    'customer_id'    => (int) $r['customer_id'],
                    'customer_name'  => $r['customer_name'],
                    'customer_phone' => $r['customer_phone'],
                    'staff_id'       => (int) ($r['primary_staff_id'] ?? 0),
                    'staff_name'     => $r['staff_name'] ?: 'Any Available',
                    'services'       => $r['services_list'] ?: 'Service',
                    'status'         => $r['status'],
                    'booking_source' => $r['booking_source'],
                    'estimated_total'=> (float) $r['estimated_total'],
                    'notes'          => $r['notes'] ?? '',
                ],
            ];
        }

        $this->json(['success' => true, 'events' => $events]);
    }

    public function store(Request $request): void
    {
        $salonId = $this->salonId();
        $booking = new BookingService();
        $res = $booking->createAppointment($salonId, [
            'customer_id'      => (int) $request->input('customer_id'),
            'service_ids'      => (array) $request->input('service_ids', []),
            'staff_id'         => $request->input('staff_id') ? (int) $request->input('staff_id') : null,
            'appointment_date' => (string) $request->input('appointment_date'),
            'start_time'       => (string) $request->input('start_time'),
            'booking_source'   => (string) $request->input('booking_source', 'reception'),
            'notes'            => $request->input('notes') ?: null,
            'idempotency_key'  => $request->input('idempotency_key') ?: null,
        ], (int) $this->authUser()['id']);

        if ($request->wantsJson()) {
            $this->json(['success' => $res['ok'], 'data' => $res, 'message' => $res['message'] ?? 'Appointment booked.'], $res['ok'] ? 200 : 422);
            return;
        }

        $this->flash($res['ok'] ? 'success' : 'error', $res['ok'] ? "Appointment {$res['booking_ref']} created." : $res['message']);
        $this->redirect('/receptionist/calendar?date=' . urlencode((string) $request->input('appointment_date', date('Y-m-d'))));
    }

    public function updateStatus(Request $request, array $params): void
    {
        $salonId = $this->salonId();
        $apptId = (int) ($params['id'] ?? 0);
        $status = (string) $request->input('status', '');
        $remarks = $request->input('remarks') ?: null;

        $res = (new BookingService())->updateStatus($salonId, $apptId, $status, (int) $this->authUser()['id'], $remarks);
        if ($request->wantsJson()) {
            $this->json(['success' => $res['ok'], 'message' => $res['message'] ?? 'Status updated.'], $res['ok'] ? 200 : 422);
            return;
        }

        $this->flash($res['ok'] ? 'success' : 'error', $res['ok'] ? 'Appointment status updated.' : $res['message']);
        $this->back('/receptionist/calendar');
    }

    public function reschedule(Request $request, array $params): void
    {
        $salonId = $this->salonId();
        $apptId = (int) ($params['id'] ?? 0);
        $newDate = (string) $request->input('appointment_date');
        $newTime = (string) $request->input('start_time');
        $newStaffId = $request->input('staff_id') ? (int) $request->input('staff_id') : null;

        $res = (new BookingService())->reschedule($salonId, $apptId, $newDate, $newTime, $newStaffId, (int) $this->authUser()['id']);
        $this->json(['success' => $res['ok'], 'message' => $res['message'] ?? 'Appointment rescheduled.'], $res['ok'] ? 200 : 422);
    }
}
