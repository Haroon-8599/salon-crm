<?php
declare(strict_types=1);

namespace App\Controllers\Receptionist;

use App\Core\Controller;
use App\Core\Request;
use App\Helpers\Branding;
use App\Services\BillingService;
use App\Services\MembershipService;
use App\Services\NotificationService;

class PosController extends Controller
{
    public function index(Request $request): void
    {
        $salonId = $this->salonId();
        $appointmentId = (int) $request->query('appointment_id', 0);
        $customerId = (int) $request->query('customer_id', 0);
        $queueId = (int) $request->query('queue_id', 0);

        $preloadedAppointment = null;
        $preloadedItems = [];
        if ($appointmentId > 0) {
            $preloadedAppointment = $this->db()->fetch(
                "SELECT a.*, c.full_name AS customer_name, c.phone AS customer_phone, c.loyalty_points
                 FROM appointments a
                 INNER JOIN customers c ON c.id = a.customer_id
                 WHERE a.id = ? AND a.salon_id = ?",
                [$appointmentId, $salonId]
            );
            if ($preloadedAppointment) {
                $customerId = (int) $preloadedAppointment['customer_id'];
                $preloadedItems = $this->db()->fetchAll(
                    "SELECT aps.*, s.tax_rate FROM appointment_services aps
                     INNER JOIN services s ON s.id = aps.service_id
                     WHERE aps.appointment_id = ? AND aps.status != 'cancelled'",
                    [$appointmentId]
                );
            }
        }

        $selectedCustomer = null;
        $activeMembership = null;
        if ($customerId > 0) {
            $selectedCustomer = $this->db()->fetch("SELECT * FROM customers WHERE id = ? AND salon_id = ?", [$customerId, $salonId]);
            if ($selectedCustomer) {
                $activeMembership = (new MembershipService())->getActiveCustomerMembership($salonId, $customerId);
            }
        }

        // Completed appointments waiting to be billed
        $unbilledCompleted = $this->db()->fetchAll(
            "SELECT a.id, a.booking_ref, a.appointment_date, a.estimated_total, c.full_name AS customer_name, st.full_name AS staff_name
             FROM appointments a
             INNER JOIN customers c ON c.id = a.customer_id
             LEFT JOIN staff st ON st.id = a.primary_staff_id
             WHERE a.salon_id = ? AND a.status IN ('completed','in_service','checked_in')
               AND NOT EXISTS (SELECT 1 FROM invoices i WHERE i.appointment_id = a.id AND i.status = 'finalized')
             ORDER BY a.appointment_date DESC, a.start_time DESC LIMIT 12",
            [$salonId]
        );

        $services = $this->db()->fetchAll(
            "SELECT id, name, base_price, discounted_price, tax_rate FROM services WHERE salon_id = ? AND is_active = 1 ORDER BY name ASC",
            [$salonId]
        );
        $products = $this->db()->fetchAll(
            "SELECT id, name, sku, selling_price, tax_rate, available_quantity FROM products
             WHERE salon_id = ? AND is_active = 1 AND product_type IN ('retail','both') AND available_quantity > 0 ORDER BY name ASC",
            [$salonId]
        );
        $staff = $this->db()->fetchAll(
            "SELECT id, full_name FROM staff WHERE salon_id = ? AND employment_status = 'active' ORDER BY full_name ASC",
            [$salonId]
        );
        $customers = $this->db()->fetchAll(
            "SELECT id, full_name, phone, loyalty_points FROM customers WHERE salon_id = ? AND status = 'active' ORDER BY full_name ASC LIMIT 200",
            [$salonId]
        );

        $this->view('receptionist/pos', [
            'title'                => 'POS Billing & Checkout',
            'breadcrumbs'          => [['label' => 'Reception', 'url' => '/receptionist/calendar'], ['label' => 'POS Billing']],
            'services'             => $services,
            'products'             => $products,
            'staff'                => $staff,
            'customers'            => $customers,
            'selectedCustomer'     => $selectedCustomer,
            'activeMembership'     => $activeMembership,
            'preloadedAppointment' => $preloadedAppointment,
            'preloadedItems'       => $preloadedItems,
            'unbilledCompleted'    => $unbilledCompleted,
            'queueId'              => $queueId,
            'idempotencyKey'       => bin2hex(random_bytes(16)),
        ]);
    }

    public function checkout(Request $request): void
    {
        $salonId = $this->salonId();
        $payload = $request->wantsJson() ? $request->json() : $request->all();

        $billing = new BillingService();
        try {
            $res = $billing->createInvoice($salonId, $payload, (int) $this->authUser()['id']);
            if ($request->wantsJson()) {
                $this->json([
                    'success'  => $res['ok'],
                    'data'     => $res,
                    'message'  => $res['ok'] ? "Invoice {$res['invoice_number']} created." : ($res['message'] ?? 'Billing failed.'),
                    'redirect' => $res['ok'] ? base_url('/receptionist/invoices/' . $res['invoice_id']) : null,
                ], $res['ok'] ? 200 : 422);
                return;
            }
            $this->flash($res['ok'] ? 'success' : 'error', $res['ok'] ? "Invoice {$res['invoice_number']} created." : $res['message']);
            $this->redirect($res['ok'] ? '/receptionist/invoices/' . $res['invoice_id'] : '/receptionist/pos');
        } catch (\Throwable $e) {
            if ($request->wantsJson()) {
                $this->json(['success' => false, 'message' => $e->getMessage()], 422);
                return;
            }
            $this->flash('error', $e->getMessage());
            $this->redirect('/receptionist/pos');
        }
    }

    public function invoices(Request $request): void
    {
        $salonId = $this->salonId();
        $status = (string) $request->query('status', '');
        $q = trim((string) $request->query('q', ''));
        $where = ["i.salon_id = ?"];
        $params = [$salonId];

        if ($status === 'unpaid') {
            $where[] = "i.payment_status IN ('unpaid','partial')";
        } elseif ($status !== '') {
            $where[] = "i.payment_status = ?";
            $params[] = $status;
        }
        if ($q !== '') {
            $where[] = "(i.invoice_number LIKE ? OR c.full_name LIKE ? OR c.phone LIKE ?)";
            array_push($params, '%' . $q . '%', '%' . $q . '%', '%' . $q . '%');
        }

        $invoices = $this->db()->fetchAll(
            "SELECT i.*, c.full_name AS customer_name, c.phone AS customer_phone
             FROM invoices i
             INNER JOIN customers c ON c.id = i.customer_id
             WHERE " . implode(' AND ', $where) . "
             ORDER BY i.invoice_date DESC LIMIT 100",
            $params
        );

        // Today's Cash Reconciliation Summary
        $today = date('Y-m-d');
        $cashSales = (float) $this->db()->fetchColumn(
            "SELECT COALESCE(SUM(amount), 0) FROM payments WHERE salon_id = ? AND DATE(paid_at) = ? AND payment_method = 'cash' AND payment_status = 'verified'",
            [$salonId, $today]
        );
        $cashRefunds = (float) $this->db()->fetchColumn(
            "SELECT COALESCE(SUM(amount), 0) FROM refunds WHERE salon_id = ? AND DATE(refunded_at) = ? AND refund_method = 'cash'",
            [$salonId, $today]
        );
        $cashExpenses = (float) $this->db()->fetchColumn(
            "SELECT COALESCE(SUM(amount), 0) FROM expenses WHERE salon_id = ? AND expense_date = ? AND payment_method = 'cash'",
            [$salonId, $today]
        );
        $reconciliation = $this->db()->fetch(
            "SELECT * FROM cash_reconciliations WHERE salon_id = ? AND reconciliation_date = ?",
            [$salonId, $today]
        );

        $this->view('receptionist/invoices', [
            'title'          => 'Invoices & Daily Cash Reconciliation',
            'breadcrumbs'    => [['label' => 'Reception', 'url' => '/receptionist/calendar'], ['label' => 'Invoices']],
            'invoices'       => $invoices,
            'status'         => $status,
            'q'              => $q,
            'cashSales'      => $cashSales,
            'cashRefunds'    => $cashRefunds,
            'cashExpenses'   => $cashExpenses,
            'reconciliation' => $reconciliation,
        ]);
    }

    public function showInvoice(Request $request, array $params): void
    {
        $salonId = $this->salonId();
        $invId = (int) ($params['id'] ?? 0);
        $invoice = $this->db()->fetch(
            "SELECT i.*, c.full_name AS customer_name, c.phone AS customer_phone, c.email AS customer_email
             FROM invoices i
             INNER JOIN customers c ON c.id = i.customer_id
             WHERE i.id = ? AND i.salon_id = ?",
            [$invId, $salonId]
        );

        if (!$invoice) {
            $this->flash('error', 'Invoice not found.');
            $this->redirect('/receptionist/invoices');
        }

        $items = $this->db()->fetchAll(
            "SELECT ii.*, st.full_name AS staff_name FROM invoice_items ii
             LEFT JOIN staff st ON st.id = ii.staff_id
             WHERE ii.invoice_id = ? AND ii.salon_id = ?",
            [$invId, $salonId]
        );
        $payments = $this->db()->fetchAll("SELECT * FROM payments WHERE invoice_id = ? AND salon_id = ? ORDER BY paid_at ASC", [$invId, $salonId]);
        $refunds = $this->db()->fetchAll("SELECT * FROM refunds WHERE invoice_id = ? AND salon_id = ? ORDER BY refunded_at ASC", [$invId, $salonId]);

        $brand = Branding::current();
        $waText = sprintf(
            "Hello %s, thank you for visiting %s! Your invoice %s total is %s (Paid: %s). View again anytime.",
            $invoice['customer_name'],
            $brand['brand_name'] ?? 'Salon CRM',
            $invoice['invoice_number'],
            format_money($invoice['total_amount'], $brand['currency_symbol'] ?? '₹'),
            format_money($invoice['paid_amount'], $brand['currency_symbol'] ?? '₹')
        );
        $whatsappShareUrl = NotificationService::whatsappClickToChatUrl($invoice['customer_phone'], $waText);

        if ($request->query('print') === '1') {
            $format = $request->query('format') === 'thermal' ? 'thermal' : 'a4';
            $this->view('receptionist/invoice-print', [
                'title'    => 'Invoice ' . $invoice['invoice_number'],
                'invoice'  => $invoice,
                'items'    => $items,
                'payments' => $payments,
                'format'   => $format,
            ], 'layouts/print');
            return;
        }

        $this->view('receptionist/invoice-show', [
            'title'            => 'Invoice ' . $invoice['invoice_number'],
            'breadcrumbs'      => [
                ['label' => 'Invoices', 'url' => '/receptionist/invoices'],
                ['label' => $invoice['invoice_number']],
            ],
            'invoice'          => $invoice,
            'items'            => $items,
            'payments'         => $payments,
            'refunds'          => $refunds,
            'whatsappShareUrl' => $whatsappShareUrl,
        ]);
    }

    public function downloadPdf(Request $request, array $params): void
    {
        $salonId = $this->salonId();
        $invId = (int) ($params['id'] ?? 0);
        $invoice = $this->db()->fetch(
            "SELECT i.*, c.full_name AS customer_name, c.phone AS customer_phone, c.email AS customer_email
             FROM invoices i
             INNER JOIN customers c ON c.id = i.customer_id
             WHERE i.id = ? AND i.salon_id = ?",
            [$invId, $salonId]
        );
        if (!$invoice) {
            $this->flash('error', 'Invoice not found.');
            $this->redirect('/receptionist/invoices');
        }

        $items = $this->db()->fetchAll(
            "SELECT ii.*, st.full_name AS staff_name FROM invoice_items ii
             LEFT JOIN staff st ON st.id = ii.staff_id
             WHERE ii.invoice_id = ? AND ii.salon_id = ?",
            [$invId, $salonId]
        );
        $payments = $this->db()->fetchAll("SELECT * FROM payments WHERE invoice_id = ? AND salon_id = ? ORDER BY paid_at ASC", [$invId, $salonId]);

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

    public function recordPayment(Request $request, array $params): void
    {
        $invId = (int) ($params['id'] ?? 0);
        $res = (new BillingService())->addPayment(
            $this->salonId(),
            $invId,
            (float) $request->input('amount', 0),
            (string) $request->input('payment_method', 'cash'),
            $request->input('reference_number') ?: null,
            (int) $this->authUser()['id']
        );
        $this->flash($res['ok'] ? 'success' : 'error', $res['ok'] ? 'Payment recorded.' : $res['message']);
        $this->redirect('/receptionist/invoices/' . $invId);
    }

    public function refund(Request $request, array $params): void
    {
        $invId = (int) ($params['id'] ?? 0);
        $res = (new BillingService())->processRefund(
            $this->salonId(),
            $invId,
            (float) $request->input('amount', 0),
            (string) $request->input('refund_method', 'cash'),
            (string) $request->input('reason', ''),
            (int) $this->authUser()['id']
        );
        $this->flash($res['ok'] ? 'success' : 'error', $res['ok'] ? 'Refund processed.' : $res['message']);
        $this->redirect('/receptionist/invoices/' . $invId);
    }

    public function saveCashReconciliation(Request $request): void
    {
        $salonId = $this->salonId();
        $today = date('Y-m-d');
        $opening = (float) $request->input('opening_cash', 0);
        $actual = (float) $request->input('actual_counted_cash', 0);

        $cashSales = (float) $this->db()->fetchColumn(
            "SELECT COALESCE(SUM(amount), 0) FROM payments WHERE salon_id = ? AND DATE(paid_at) = ? AND payment_method = 'cash' AND payment_status = 'verified'",
            [$salonId, $today]
        );
        $cashRefunds = (float) $this->db()->fetchColumn(
            "SELECT COALESCE(SUM(amount), 0) FROM refunds WHERE salon_id = ? AND DATE(refunded_at) = ? AND refund_method = 'cash'",
            [$salonId, $today]
        );
        $cashExpenses = (float) $this->db()->fetchColumn(
            "SELECT COALESCE(SUM(amount), 0) FROM expenses WHERE salon_id = ? AND expense_date = ? AND payment_method = 'cash'",
            [$salonId, $today]
        );

        $expected = round($opening + $cashSales - $cashRefunds - $cashExpenses, 2);
        $variance = round($actual - $expected, 2);

        $this->db()->execute(
            "INSERT INTO cash_reconciliations (salon_id, reconciliation_date, opening_cash, cash_sales, cash_refunds, cash_expenses, expected_closing_cash, actual_counted_cash, variance, notes, reconciled_by)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE opening_cash=VALUES(opening_cash), cash_sales=VALUES(cash_sales), cash_refunds=VALUES(cash_refunds),
                 cash_expenses=VALUES(cash_expenses), expected_closing_cash=VALUES(expected_closing_cash),
                 actual_counted_cash=VALUES(actual_counted_cash), variance=VALUES(variance), notes=VALUES(notes), reconciled_by=VALUES(reconciled_by)",
            [$salonId, $today, $opening, $cashSales, $cashRefunds, $cashExpenses, $expected, $actual, $variance, $request->input('notes') ?: null, (int) $this->authUser()['id']]
        );

        $this->flash('success', 'Daily cash reconciliation saved.');
        $this->redirect('/receptionist/invoices');
    }
}
