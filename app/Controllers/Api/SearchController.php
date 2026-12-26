<?php
declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Controller;
use App\Core\Request;

class SearchController extends Controller
{
    public function globalSearch(Request $request): void
    {
        $q = trim((string) $request->query('q', ''));
        if (mb_strlen($q) < 2) {
            $this->json(['success' => true, 'items' => []]);
            return;
        }

        $salonId = $this->salonId();
        $like = '%' . $q . '%';
        $items = [];

        $customers = $this->db()->fetchAll(
            "SELECT id, full_name, phone, customer_code FROM customers
             WHERE salon_id = ? AND (full_name LIKE ? OR phone LIKE ? OR customer_code LIKE ?)
             ORDER BY last_visit_at DESC LIMIT 5",
            [$salonId, $like, $like, $like]
        );
        foreach ($customers as $c) {
            $items[] = [
                'type'     => 'Customer',
                'title'    => $c['full_name'],
                'subtitle' => $c['phone'] . ' • ' . $c['customer_code'],
                'url'      => base_url('/admin/customers/' . $c['id']),
            ];
        }

        $appointments = $this->db()->fetchAll(
            "SELECT a.id, a.booking_ref, a.appointment_date, a.start_time, c.full_name
             FROM appointments a
             INNER JOIN customers c ON c.id = a.customer_id
             WHERE a.salon_id = ? AND (a.booking_ref LIKE ? OR c.full_name LIKE ?)
             ORDER BY a.appointment_date DESC LIMIT 4",
            [$salonId, $like, $like]
        );
        foreach ($appointments as $a) {
            $items[] = [
                'type'     => 'Appointment',
                'title'    => $a['booking_ref'] . ' — ' . $a['full_name'],
                'subtitle' => format_date($a['appointment_date']) . ' at ' . format_time($a['start_time']),
                'url'      => base_url('/receptionist/calendar?date=' . $a['appointment_date']),
            ];
        }

        $invoices = $this->db()->fetchAll(
            "SELECT i.id, i.invoice_number, i.total_amount, c.full_name
             FROM invoices i
             INNER JOIN customers c ON c.id = i.customer_id
             WHERE i.salon_id = ? AND (i.invoice_number LIKE ? OR c.full_name LIKE ?)
             ORDER BY i.invoice_date DESC LIMIT 4",
            [$salonId, $like, $like]
        );
        foreach ($invoices as $inv) {
            $items[] = [
                'type'     => 'Invoice',
                'title'    => $inv['invoice_number'] . ' — ' . $inv['full_name'],
                'subtitle' => format_money($inv['total_amount']),
                'url'      => base_url('/receptionist/invoices/' . $inv['id']),
            ];
        }

        $services = $this->db()->fetchAll(
            "SELECT id, name, base_price FROM services
             WHERE salon_id = ? AND name LIKE ? AND is_active = 1 LIMIT 4",
            [$salonId, $like]
        );
        foreach ($services as $s) {
            $items[] = [
                'type'     => 'Service',
                'title'    => $s['name'],
                'subtitle' => format_money($s['base_price']),
                'url'      => base_url('/admin/services?q=' . urlencode($s['name'])),
            ];
        }

        $this->json(['success' => true, 'items' => $items]);
    }
}
