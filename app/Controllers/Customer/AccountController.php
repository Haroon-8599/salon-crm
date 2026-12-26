<?php
declare(strict_types=1);

namespace App\Controllers\Customer;

use App\Core\Controller;
use App\Core\Request;
use App\Helpers\Branding;
use App\Services\BookingService;
use App\Services\MembershipService;

class AccountController extends Controller
{
    public function index(Request $request): void
    {
        $salonId = $this->salonId();
        $user = $this->authUser();
        $customerId = (int) ($user['customer_id'] ?? 0);

        if ($customerId <= 0) {
            $this->flash('error', 'No customer profile linked to this account.');
            $this->redirect('/');
        }

        $customer = $this->db()->fetch("SELECT * FROM customers WHERE id = ? AND salon_id = ?", [$customerId, $salonId]);
        $activeMembership = (new MembershipService())->getActiveCustomerMembership($salonId, $customerId);

        $appointments = $this->db()->fetchAll(
            "SELECT a.*, st.full_name AS staff_name,
                    GROUP_CONCAT(aps.service_id) AS service_ids_csv,
                    GROUP_CONCAT(aps.service_name SEPARATOR ', ') AS services_list,
                    (SELECT i.id FROM invoices i WHERE i.appointment_id = a.id AND i.status = 'finalized' LIMIT 1) AS invoice_id,
                    (SELECT i.payment_status FROM invoices i WHERE i.appointment_id = a.id AND i.status = 'finalized' LIMIT 1) AS invoice_payment_status
             FROM appointments a
             LEFT JOIN staff st ON st.id = a.primary_staff_id
             LEFT JOIN appointment_services aps ON aps.appointment_id = a.id
             WHERE a.salon_id = ? AND a.customer_id = ?
             GROUP BY a.id
             ORDER BY a.appointment_date DESC, a.start_time DESC",
            [$salonId, $customerId]
        );

        $upcoming = [];
        $completed = [];
        $cancelled = [];
        foreach ($appointments as $ap) {
            if (in_array($ap['status'], ['booked', 'confirmed', 'checked_in', 'waiting', 'in_service'], true)) {
                $upcoming[] = $ap;
            } elseif ($ap['status'] === 'completed') {
                $completed[] = $ap;
            } else {
                $cancelled[] = $ap;
            }
        }

        $invoices = $this->db()->fetchAll(
            "SELECT * FROM invoices WHERE salon_id = ? AND customer_id = ? AND status = 'finalized' ORDER BY invoice_date DESC LIMIT 25",
            [$salonId, $customerId]
        );

        $this->view('customer/account', [
            'title'            => 'My Bookings & Account',
            'breadcrumbs'      => [['label' => 'Client Portal'], ['label' => 'My Bookings']],
            'customer'         => $customer,
            'activeMembership' => $activeMembership,
            'upcoming'         => $upcoming,
            'completed'        => $completed,
            'cancelled'        => $cancelled,
            'invoices'         => $invoices,
        ]);
    }

    public function cancelAppointment(Request $request, array $params): void
    {
        $salonId = $this->salonId();
        $customerId = (int) ($this->authUser()['customer_id'] ?? 0);
        $apptId = (int) ($params['id'] ?? 0);

        $appt = $this->db()->fetch(
            "SELECT * FROM appointments WHERE id = ? AND salon_id = ? AND customer_id = ?",
            [$apptId, $salonId, $customerId]
        );
        if (!$appt || !in_array($appt['status'], ['booked', 'confirmed'], true)) {
            $this->flash('error', 'This appointment cannot be cancelled online.');
            $this->redirect('/customer/account');
        }

        $brand = Branding::current();
        $windowHrs = (int) ($brand['cancellation_window_hours'] ?? 4);
        $apptTs = strtotime($appt['appointment_date'] . ' ' . $appt['start_time']);
        if (($apptTs - time()) < ($windowHrs * 3600)) {
            $this->flash('error', "Online cancellation closes {$windowHrs} hours before the appointment. Please call the salon.");
            $this->redirect('/customer/account');
        }

        (new BookingService())->updateStatus($salonId, $apptId, 'cancelled', (int) $this->authUser()['id'], 'Cancelled by customer');
        $this->flash('success', "Appointment {$appt['booking_ref']} cancelled.");
        $this->redirect('/customer/account');
    }

    public function rescheduleAppointment(Request $request, array $params): void
    {
        $salonId = $this->salonId();
        $customerId = (int) ($this->authUser()['customer_id'] ?? 0);
        $apptId = (int) ($params['id'] ?? 0);

        $appt = $this->db()->fetch(
            "SELECT * FROM appointments WHERE id = ? AND salon_id = ? AND customer_id = ?",
            [$apptId, $salonId, $customerId]
        );
        if (!$appt || !in_array($appt['status'], ['booked', 'confirmed'], true)) {
            $this->flash('error', 'This appointment cannot be rescheduled online.');
            $this->redirect('/customer/account');
        }

        $brand = Branding::current();
        $windowHrs = (int) ($brand['reschedule_window_hours'] ?? 4);
        $apptTs = strtotime($appt['appointment_date'] . ' ' . $appt['start_time']);
        if (($apptTs - time()) < ($windowHrs * 3600)) {
            $this->flash('error', "Online rescheduling closes {$windowHrs} hours before your slot.");
            $this->redirect('/customer/account');
        }

        $newDate = (string) $request->input('appointment_date', '');
        $newTime = (string) $request->input('start_time', '');
        $res = (new BookingService())->reschedule($salonId, $apptId, $newDate, $newTime, null, (int) $this->authUser()['id']);

        $this->flash($res['ok'] ? 'success' : 'error', $res['ok'] ? 'Appointment rescheduled.' : $res['message']);
        $this->redirect('/customer/account');
    }

    public function viewInvoice(Request $request, array $params): void
    {
        $salonId = $this->salonId();
        $customerId = (int) ($this->authUser()['customer_id'] ?? 0);
        $invId = (int) ($params['id'] ?? 0);

        $invoice = $this->db()->fetch(
            "SELECT i.*, c.full_name AS customer_name, c.phone AS customer_phone
             FROM invoices i
             INNER JOIN customers c ON c.id = i.customer_id
             WHERE i.id = ? AND i.salon_id = ? AND i.customer_id = ?",
            [$invId, $salonId, $customerId]
        );

        if (!$invoice) {
            $this->flash('error', 'Invoice not found.');
            $this->redirect('/customer/account');
        }

        $items = $this->db()->fetchAll(
            "SELECT ii.*, st.full_name AS staff_name FROM invoice_items ii
             LEFT JOIN staff st ON st.id = ii.staff_id
             WHERE ii.invoice_id = ? AND ii.salon_id = ?",
            [$invId, $salonId]
        );
        $payments = $this->db()->fetchAll("SELECT * FROM payments WHERE invoice_id = ? AND salon_id = ?", [$invId, $salonId]);

        $this->view('receptionist/invoice-print', [
            'title'    => 'Invoice ' . $invoice['invoice_number'],
            'invoice'  => $invoice,
            'items'    => $items,
            'payments' => $payments,
            'format'   => $request->query('format') === 'thermal' ? 'thermal' : 'a4',
        ], 'layouts/print');
    }

    public function downloadInvoicePdf(Request $request, array $params): void
    {
        $salonId = $this->salonId();
        $customerId = (int) ($this->authUser()['customer_id'] ?? 0);
        $invId = (int) ($params['id'] ?? 0);

        $invoice = $this->db()->fetch(
            "SELECT i.*, c.full_name AS customer_name, c.phone AS customer_phone
             FROM invoices i
             INNER JOIN customers c ON c.id = i.customer_id
             WHERE i.id = ? AND i.salon_id = ? AND i.customer_id = ?",
            [$invId, $salonId, $customerId]
        );
        if (!$invoice) {
            $this->flash('error', 'Invoice not found.');
            $this->redirect('/customer/account');
        }

        $items = $this->db()->fetchAll(
            "SELECT ii.*, st.full_name AS staff_name FROM invoice_items ii
             LEFT JOIN staff st ON st.id = ii.staff_id
             WHERE ii.invoice_id = ? AND ii.salon_id = ?",
            [$invId, $salonId]
        );
        $payments = $this->db()->fetchAll("SELECT * FROM payments WHERE invoice_id = ? AND salon_id = ?", [$invId, $salonId]);

        $pdf = \App\Helpers\InvoicePdfGenerator::generate(Branding::current(), $invoice, $items, $payments);
        $filename = preg_replace('/[^A-Za-z0-9_-]/', '_', (string) $invoice['invoice_number']) . '.pdf';

        http_response_code(200);
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . strlen($pdf));
        \App\Core\Response::securityHeaders();
        echo $pdf;
        exit;
    }

    public function submitFeedback(Request $request, array $params): void
    {
        $salonId = $this->salonId();
        $customerId = (int) ($this->authUser()['customer_id'] ?? 0);
        $apptId = (int) ($params['id'] ?? 0);

        $appt = $this->db()->fetch(
            "SELECT id, primary_staff_id FROM appointments WHERE id = ? AND salon_id = ? AND customer_id = ? AND status = 'completed'",
            [$apptId, $salonId, $customerId]
        );
        if (!$appt) {
            $this->redirect('/customer/account');
        }

        $rating = min(5, max(1, (int) $request->input('rating', 5)));
        $review = trim((string) $request->input('review_text', ''));

        $this->db()->execute(
            "INSERT INTO customer_feedback (salon_id, customer_id, appointment_id, staff_id, rating, review_text, is_public)
             VALUES (?, ?, ?, ?, ?, ?, 1)",
            [$salonId, $customerId, $apptId, $appt['primary_staff_id'], $rating, $review ?: null]
        );

        $this->flash('success', 'Thank you for sharing your feedback!');
        $this->redirect('/customer/account');
    }
}
