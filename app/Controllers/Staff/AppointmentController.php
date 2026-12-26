<?php
declare(strict_types=1);

namespace App\Controllers\Staff;

use App\Core\Controller;
use App\Core\Request;
use App\Services\BookingService;
use App\Services\InventoryService;

class AppointmentController extends Controller
{
    public function index(Request $request): void
    {
        $salonId = $this->salonId();
        $staffId = (int) ($this->authUser()['staff_id'] ?? 0);

        $appointments = $this->db()->fetchAll(
            "SELECT a.*, c.full_name AS customer_name, c.service_preferences
             FROM appointments a
             INNER JOIN customers c ON c.id = a.customer_id
             WHERE a.salon_id = ? AND a.primary_staff_id = ? AND a.appointment_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
             ORDER BY FIELD(a.status, 'in_service', 'checked_in', 'waiting', 'confirmed', 'booked', 'completed', 'cancelled', 'no_show'),
                      a.appointment_date ASC, a.start_time ASC",
            [$salonId, $staffId]
        );

        foreach ($appointments as &$ap) {
            $ap['services'] = $this->db()->fetchAll(
                "SELECT * FROM appointment_services WHERE appointment_id = ? AND salon_id = ?",
                [(int) $ap['id'], $salonId]
            );
            $ap['consumptions'] = $this->db()->fetchAll(
                "SELECT sc.*, p.name AS product_name, p.measurement_unit
                 FROM service_consumption sc
                 INNER JOIN products p ON p.id = sc.product_id
                 WHERE sc.appointment_id = ? AND sc.salon_id = ?",
                [(int) $ap['id'], $salonId]
            );
        }
        unset($ap);

        $consumables = $this->db()->fetchAll(
            "SELECT id, name, measurement_unit, available_quantity FROM products
             WHERE salon_id = ? AND is_active = 1 AND product_type IN ('consumable','both') AND available_quantity > 0
             ORDER BY name ASC",
            [$salonId]
        );

        $this->view('staff/appointments', [
            'title'        => 'Assigned Appointments & Service Execution',
            'breadcrumbs'  => [['label' => 'Staff', 'url' => '/staff/dashboard'], ['label' => 'Assigned Services']],
            'appointments' => $appointments,
            'consumables'  => $consumables,
        ]);
    }

    public function startService(Request $request, array $params): void
    {
        $salonId = $this->salonId();
        $staffId = (int) ($this->authUser()['staff_id'] ?? 0);
        $apptId = (int) ($params['id'] ?? 0);

        $appt = $this->db()->fetch(
            "SELECT id FROM appointments WHERE id = ? AND salon_id = ? AND primary_staff_id = ?",
            [$apptId, $salonId, $staffId]
        );
        if (!$appt) {
            $this->flash('error', 'Appointment not found or not assigned to you.');
            $this->redirect('/staff/appointments');
        }

        (new BookingService())->updateStatus($salonId, $apptId, 'in_service', (int) $this->authUser()['id'], 'Started by stylist');
        $this->db()->execute(
            "UPDATE appointment_services SET status = 'in_progress', started_at = COALESCE(started_at, NOW()) WHERE appointment_id = ?",
            [$apptId]
        );

        $this->flash('success', 'Service timer started.');
        $this->redirect('/staff/appointments');
    }

    public function recordConsumption(Request $request, array $params): void
    {
        $salonId = $this->salonId();
        $staffId = (int) ($this->authUser()['staff_id'] ?? 0);
        $apptId = (int) ($params['id'] ?? 0);
        $productId = (int) $request->input('product_id');
        $qty = (float) $request->input('quantity', 0);
        $apptServiceId = $request->input('appointment_service_id') ? (int) $request->input('appointment_service_id') : null;

        $appt = $this->db()->fetch(
            "SELECT id, booking_ref FROM appointments WHERE id = ? AND salon_id = ? AND primary_staff_id = ?",
            [$apptId, $salonId, $staffId]
        );
        if (!$appt || $productId <= 0 || $qty <= 0) {
            $this->flash('error', 'Invalid product or quantity.');
            $this->redirect('/staff/appointments');
        }

        try {
            $this->db()->transaction(function ($db) use ($salonId, $staffId, $apptId, $apptServiceId, $productId, $qty, $appt) {
                $invSvc = new InventoryService();
                $movId = $invSvc->adjustStock(
                    $salonId,
                    $productId,
                    -1 * $qty,
                    'service_consumption',
                    'appointment',
                    $apptId,
                    "Used during {$appt['booking_ref']} by stylist",
                    (int) $this->authUser()['id']
                );
                $db->execute(
                    "INSERT INTO service_consumption (salon_id, appointment_id, appointment_service_id, product_id, staff_id, quantity, inventory_movement_id)
                     VALUES (?, ?, ?, ?, ?, ?, ?)",
                    [$salonId, $apptId, $apptServiceId, $productId, $staffId, $qty, $movId]
                );
            });
            $this->flash('success', 'Product consumption recorded & deducted from inventory.');
        } catch (\Throwable $e) {
            $this->flash('error', $e->getMessage());
        }

        $this->redirect('/staff/appointments');
    }

    public function completeService(Request $request, array $params): void
    {
        $salonId = $this->salonId();
        $staffId = (int) ($this->authUser()['staff_id'] ?? 0);
        $apptId = (int) ($params['id'] ?? 0);
        $notes = trim((string) $request->input('notes', ''));

        $appt = $this->db()->fetch(
            "SELECT id, booking_ref FROM appointments WHERE id = ? AND salon_id = ? AND primary_staff_id = ?",
            [$apptId, $salonId, $staffId]
        );
        if (!$appt) {
            $this->flash('error', 'Appointment not found or unauthorized.');
            $this->redirect('/staff/appointments');
        }

        $this->db()->transaction(function ($db) use ($salonId, $apptId, $notes, $appt) {
            if ($notes !== '') {
                $db->execute("UPDATE appointment_services SET notes = ? WHERE appointment_id = ?", [$notes, $apptId]);
            }
            (new BookingService())->updateStatus($salonId, $apptId, 'completed', (int) $this->authUser()['id'], 'Completed by stylist');

            // Notify reception that appointment is ready for billing
            $db->execute(
                "INSERT INTO notifications (salon_id, category, title, message, link_url)
                 VALUES (?, 'billing', ?, ?, ?)",
                [
                    $salonId,
                    'Ready for POS Billing: ' . $appt['booking_ref'],
                    'Stylist completed service for ' . $appt['booking_ref'] . '. Ready for checkout.',
                    '/receptionist/pos?appointment_id=' . $apptId,
                ]
            );
        });

        $this->flash('success', 'Service marked completed and sent to Reception POS billing queue.');
        $this->redirect('/staff/appointments');
    }

    public function reportIssue(Request $request, array $params): void
    {
        $salonId = $this->salonId();
        $staffId = (int) ($this->authUser()['staff_id'] ?? 0);
        $apptId = (int) ($params['id'] ?? 0);
        $type = (string) $request->input('issue_type', 'delay');
        $reason = trim((string) $request->input('reason', ''));

        $appt = $this->db()->fetch(
            "SELECT id, booking_ref FROM appointments WHERE id = ? AND salon_id = ? AND primary_staff_id = ?",
            [$apptId, $salonId, $staffId]
        );
        if (!$appt || $reason === '') {
            $this->flash('error', 'Reason is required.');
            $this->redirect('/staff/appointments');
        }

        if ($type === 'reassignment') {
            $this->db()->execute(
                "UPDATE appointment_services SET reassignment_requested = 1, reassignment_reason = ? WHERE appointment_id = ?",
                [$reason, $apptId]
            );
        } else {
            $this->db()->execute(
                "UPDATE appointment_services SET delay_reported = 1, delay_reason = ? WHERE appointment_id = ?",
                [$reason, $apptId]
            );
        }

        $this->db()->execute(
            "INSERT INTO notifications (salon_id, category, title, message, link_url) VALUES (?, 'staff_alert', ?, ?, ?)",
            [
                $salonId,
                ($type === 'reassignment' ? 'Reassignment Requested: ' : 'Service Delay Reported: ') . $appt['booking_ref'],
                $reason,
                '/receptionist/calendar',
            ]
        );

        $this->flash('success', 'Receptionist has been notified.');
        $this->redirect('/staff/appointments');
    }
}
