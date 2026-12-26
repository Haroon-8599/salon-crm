<?php
declare(strict_types=1);

namespace App\Controllers\Customer;

use App\Core\Controller;
use App\Core\Request;
use App\Helpers\Branding;
use App\Helpers\Validator;
use App\Services\BookingService;
use App\Services\NotificationService;

class BookingController extends Controller
{
    public function show(Request $request): void
    {
        $salonId = $this->salonId();
        $brand = Branding::current();
        if (empty($brand['online_booking_enabled'])) {
            $this->flash('warning', 'Online booking is currently paused. Please call the salon reception.');
            $this->redirect('/');
        }

        $preselected = array_values(array_filter(array_map('intval', explode(',', (string) $request->query('services', '')))));

        $services = $this->db()->fetchAll(
            "SELECT s.*, sc.name AS category_name, sc.slug AS category_slug
             FROM services s
             INNER JOIN service_categories sc ON sc.id = s.category_id
             WHERE s.salon_id = ? AND s.is_active = 1
             ORDER BY sc.sort_order ASC, s.name ASC",
            [$salonId]
        );

        $categories = $this->db()->fetchAll(
            "SELECT id, name, slug FROM service_categories WHERE salon_id = ? AND is_active = 1 ORDER BY sort_order ASC, name ASC",
            [$salonId]
        );

        $stylists = $this->db()->fetchAll(
            "SELECT id, full_name, designation, experience_tier, specializations, photo_path, public_rating
             FROM staff WHERE salon_id = ? AND employment_status = 'active' AND show_on_booking = 1
             ORDER BY public_rating DESC, full_name ASC",
            [$salonId]
        );

        $authUser = $this->authUser();
        $customer = null;
        if ($authUser && !empty($authUser['customer_id'])) {
            $customer = $this->db()->fetch("SELECT * FROM customers WHERE id = ? AND salon_id = ?", [(int) $authUser['customer_id'], $salonId]);
        }

        $this->view('customer/book', [
            'title'          => 'Book Appointment',
            'services'       => $services,
            'categories'     => $categories,
            'stylists'       => $stylists,
            'preselected'    => $preselected,
            'customer'       => $customer,
            'idempotencyKey' => bin2hex(random_bytes(16)),
        ], 'layouts/public');
    }

    public function confirm(Request $request): void
    {
        $salonId = $this->salonId();
        $payload = $request->wantsJson() ? $request->json() : $request->all();

        $serviceIds = array_values(array_filter(array_map('intval', (array) ($payload['service_ids'] ?? []))));
        $date = (string) ($payload['appointment_date'] ?? '');
        $startTime = (string) ($payload['start_time'] ?? '');
        $staffId = !empty($payload['staff_id']) ? (int) $payload['staff_id'] : null;

        if (empty($serviceIds) || !$date || !$startTime) {
            $this->json(['success' => false, 'message' => 'Please select services, date and time slot.'], 422);
            return;
        }

        $authUser = $this->authUser();
        $customerId = ($authUser && !empty($authUser['customer_id'])) ? (int) $authUser['customer_id'] : 0;

        if ($customerId <= 0) {
            $val = new Validator();
            $clean = $val->validate($payload, [
                'full_name' => 'required|min:2|max:140',
                'phone'     => 'required|phone',
                'email'     => 'email',
            ]);
            if ($val->fails()) {
                $this->json(['success' => false, 'message' => $val->firstError()], 422);
                return;
            }

            $phoneNorm = normalize_phone((string) $clean['phone']);
            $existing = $this->db()->fetch("SELECT id FROM customers WHERE salon_id = ? AND phone_normalized = ? LIMIT 1", [$salonId, $phoneNorm]);
            if ($existing) {
                $customerId = (int) $existing['id'];
            } else {
                $code = 'CUST-' . random_int(10000, 99999);
                $this->db()->execute(
                    "INSERT INTO customers (salon_id, customer_code, full_name, phone, phone_normalized, email, segment, status)
                     VALUES (?, ?, ?, ?, ?, ?, 'new', 'active')",
                    [$salonId, $code, $clean['full_name'], $clean['phone'], $phoneNorm, $clean['email']]
                );
                $customerId = $this->db()->lastInsertId();
            }
        }

        $booking = new BookingService();
        $res = $booking->createAppointment($salonId, [
            'customer_id'      => $customerId,
            'service_ids'      => $serviceIds,
            'staff_id'         => $staffId,
            'appointment_date' => $date,
            'start_time'       => $startTime,
            'booking_source'   => 'online',
            'notes'            => $payload['notes'] ?? null,
            'idempotency_key'  => $payload['idempotency_key'] ?? null,
        ], $authUser ? (int) $authUser['id'] : null);

        if (!$res['ok']) {
            $this->json([
                'success'      => false,
                'message'      => $res['message'],
                'alternatives' => $res['alternatives'] ?? [],
            ], 409);
            return;
        }

        // Send confirmation notification log
        $custRow = $this->db()->fetch("SELECT full_name, phone FROM customers WHERE id = ?", [$customerId]);
        if ($custRow) {
            (new NotificationService())->dispatch(
                $salonId,
                $customerId,
                'booking_confirmation',
                'whatsapp',
                $custRow['phone'],
                "Booking confirmed! Ref: {$res['booking_ref']} on " . format_date($date) . " at " . format_time($startTime) . ".",
                "appt-conf-{$res['appointment_id']}",
                false
            );
        }

        $this->json([
            'success'     => true,
            'booking_ref' => $res['booking_ref'],
            'status'      => $res['status'],
            'date_label'  => format_date($date),
            'time_label'  => format_time($startTime),
        ]);
    }
}
