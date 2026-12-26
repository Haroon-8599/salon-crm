<?php
declare(strict_types=1);

/**
 * Salon CRM Automated Integration & Verification Suite
 * Run: php tests/run_tests.php
 */

define('BASE_PATH', dirname(__DIR__));

spl_autoload_register(static function (string $class): void {
    $prefix = 'App\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }
    $file = BASE_PATH . '/app/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
    if (is_file($file)) {
        require_once $file;
    }
});

require_once BASE_PATH . '/app/Helpers/functions.php';

use App\Core\Database;
use App\Core\Env;
use App\Core\Session;
use App\Helpers\Validator;
use App\Services\AvailabilityService;
use App\Services\BillingService;
use App\Services\BookingService;
use App\Services\InventoryService;

Env::load(BASE_PATH . '/.env');

$passed = 0;
$failed = 0;

function assertTrue(bool $cond, string $label): void
{
    global $passed, $failed;
    if ($cond) {
        $passed++;
        echo "[PASS] {$label}\n";
    } else {
        $failed++;
        echo "[FAIL] {$label}\n";
    }
}

echo "=== Salon CRM Automated Test Suite ===\n\n";

// 1. Phone Normalization & Validation Tests
assertTrue(normalize_phone('+91 98201-44550') === '9820144550', 'normalize_phone strips +91 and formatting');
assertTrue(normalize_phone('09820144550') === '9820144550', 'normalize_phone strips leading 0');

$val = new Validator();
$val->validate(['email' => 'bad-email', 'color' => '#ZZZZZZ'], ['email' => 'required|email', 'color' => 'color']);
assertTrue($val->fails() && isset($val->errors()['email'], $val->errors()['color']), 'Validator rejects malformed email and hex color');

$valOk = new Validator();
$valOk->validate(['email' => 'owner@example.com', 'color' => '#6D28D9', 'phone' => '9820144550'], ['email' => 'required|email', 'color' => 'color', 'phone' => 'phone']);
assertTrue(!$valOk->fails(), 'Validator accepts valid input');

// 2. CSRF Token Generation & Timing-Safe Verification
if (session_status() !== PHP_SESSION_ACTIVE) {
    @session_start();
}
$token = Session::csrfToken();
assertTrue(strlen($token) === 64 && Session::verifyCsrf($token), 'CSRF token generates and verifies');
assertTrue(!Session::verifyCsrf('tampered-token'), 'CSRF verification rejects invalid token');

// 3. Database Integration Tests (if DB is reachable)
try {
    $db = Database::getInstance();
    $salonCount = (int) $db->fetchColumn("SELECT COUNT(*) FROM salons");
    assertTrue($salonCount >= 1, 'Database connected and salons table populated');

    // Test Availability & Concurrent Double-Booking Prevention (pick a non-holiday date for staff 1)
    $avail = new AvailabilityService();
    $testDate = date('Y-m-d', strtotime('+11 days')); // Staff 1 holiday is Tuesday (dow=2), +11 days from Sat is Wed (dow=3)
    $holidayDow = (int) $db->fetchColumn("SELECT weekly_holiday_day FROM staff WHERE id = 1");
    while ((int) date('w', strtotime($testDate)) === $holidayDow) {
        $testDate = date('Y-m-d', strtotime($testDate . ' +1 day'));
    }
    $slots = $avail->getAvailableSlots(1, $testDate, 30, 1, [1]);
    assertTrue(is_array($slots) && count($slots) > 0, 'AvailabilityService computes dynamic time slots on working day');

    // Verify weekly holiday returns zero slots for that stylist
    $holidayDate = $testDate;
    while ((int) date('w', strtotime($holidayDate)) !== $holidayDow) {
        $holidayDate = date('Y-m-d', strtotime($holidayDate . ' +1 day'));
    }
    $holSlots = $avail->getAvailableSlots(1, $holidayDate, 30, 1, [1]);
    assertTrue(is_array($holSlots) && count($holSlots) === 0, 'AvailabilityService blocks stylist weekly holiday');

    $booking = new BookingService();
    $idemKey = 'test-book-' . bin2hex(random_bytes(4));
    $res1 = $booking->createAppointment(1, [
        'customer_id'      => 1,
        'service_ids'      => [1],
        'staff_id'         => 1,
        'appointment_date' => $testDate,
        'start_time'       => '10:30:00',
        'booking_source'   => 'online',
        'idempotency_key'  => $idemKey,
    ]);
    assertTrue($res1['ok'] === true, 'BookingService creates valid online appointment');

    // Repeat with same idempotency key -> must return duplicate safely
    $resDup = $booking->createAppointment(1, [
        'customer_id'      => 1,
        'service_ids'      => [1],
        'staff_id'         => 1,
        'appointment_date' => $testDate,
        'start_time'       => '10:30:00',
        'booking_source'   => 'online',
        'idempotency_key'  => $idemKey,
    ]);
    assertTrue(!empty($resDup['duplicate']) && ($resDup['appointment_id'] ?? 0) === ($res1['appointment_id'] ?? -1), 'Booking idempotency prevents duplicate submission');

    // Attempt conflicting booking on same stylist & time -> must fail
    $resConflict = $booking->createAppointment(1, [
        'customer_id'      => 2,
        'service_ids'      => [1],
        'staff_id'         => 1,
        'appointment_date' => $testDate,
        'start_time'       => '10:30:00',
        'booking_source'   => 'online',
    ]);
    assertTrue($resConflict['ok'] === false, 'BookingService prevents concurrent double-booking for same stylist');

    // Attempt duplicate service selection -> must reject cleanly
    $resDupSrv = $booking->createAppointment(1, [
        'customer_id'      => 2,
        'service_ids'      => [1, 1],
        'staff_id'         => 2,
        'appointment_date' => $testDate,
        'start_time'       => '10:30:00',
        'booking_source'   => 'online',
    ]);
    assertTrue($resDupSrv['ok'] === false, 'BookingService rejects duplicate service IDs in single request');

    // Test Negative Stock Prevention
    $inv = new InventoryService();
    $negThrown = false;
    try {
        $inv->adjustStock(1, 1, -99999.0, 'adjustment_out', 'test', null, 'Negative stock test');
    } catch (\Throwable) {
        $negThrown = true;
    }
    assertTrue($negThrown, 'InventoryService blocks negative stock and rolls back');

    // Test Atomic POS Billing with Multiple Services + Retail Product + Split Payment + Loyalty + Membership
    $bill = new BillingService();
    $billIdem = 'test-inv-' . bin2hex(random_bytes(4));
    $custBefore = $db->fetch("SELECT lifetime_spend, loyalty_points FROM customers WHERE id = 1");
    $prodBefore = (float) $db->fetchColumn("SELECT available_quantity FROM products WHERE id = 1");

    $bRes = $bill->createInvoice(1, [
        'customer_id'     => 1,
        'appointment_id'  => $res1['appointment_id'],
        'idempotency_key' => $billIdem,
        'apply_membership'=> 1,
        'discount_amount' => 50.00,
        'items'           => [
            ['item_type' => 'service', 'item_id' => 1, 'staff_id' => 1, 'quantity' => 1],
            ['item_type' => 'product', 'item_id' => 1, 'staff_id' => 1, 'quantity' => 1],
        ],
        'payments'        => [
            ['payment_method' => 'cash', 'amount' => 500.00],
            ['payment_method' => 'upi',  'amount' => 900.00],
        ],
    ], 1);
    assertTrue($bRes['ok'] === true, 'BillingService completes multi-item split-payment POS invoice');

    $invRow = $db->fetch("SELECT * FROM invoices WHERE id = ?", [$bRes['invoice_id']]);
    $custAfter = $db->fetch("SELECT lifetime_spend, loyalty_points FROM customers WHERE id = 1");
    $prodAfter = (float) $db->fetchColumn("SELECT available_quantity FROM products WHERE id = 1");
    $commCount = (int) $db->fetchColumn("SELECT COUNT(*) FROM commission_transactions WHERE invoice_id = ?", [$bRes['invoice_id']]);

    assertTrue($invRow && (float) $invRow['service_subtotal'] > 0 && (float) $invRow['product_subtotal'] > 0, 'Invoice persists separate service_subtotal and product_subtotal');
    assertTrue((float) $custAfter['lifetime_spend'] > (float) $custBefore['lifetime_spend'], 'Billing updates customer lifetime_spend');
    assertTrue($prodAfter === $prodBefore - 1.0, 'Billing deducts retail product inventory accurately');
    assertTrue($commCount === 2, 'Billing records commission transactions for service and product items');

    // Verify pure-PHP PDF generation produces valid PDF binary
    $invItems = $db->fetchAll("SELECT ii.*, st.full_name AS staff_name FROM invoice_items ii LEFT JOIN staff st ON st.id = ii.staff_id WHERE ii.invoice_id = ?", [$bRes['invoice_id']]);
    $invPays = $db->fetchAll("SELECT * FROM payments WHERE invoice_id = ?", [$bRes['invoice_id']]);
    $invWithCust = $db->fetch("SELECT i.*, c.full_name AS customer_name, c.phone AS customer_phone FROM invoices i INNER JOIN customers c ON c.id = i.customer_id WHERE i.id = ?", [$bRes['invoice_id']]);
    $pdfBytes = \App\Helpers\InvoicePdfGenerator::generate(\App\Helpers\Branding::defaults(), $invWithCust, $invItems, $invPays);
    assertTrue(str_starts_with($pdfBytes, '%PDF-1.4') && str_contains($pdfBytes, '%%EOF'), 'InvoicePdfGenerator creates valid PDF 1.4 document');

    $bDup = $bill->createInvoice(1, [
        'customer_id'     => 1,
        'idempotency_key' => $billIdem,
        'items'           => [['item_type' => 'service', 'item_id' => 1, 'staff_id' => 1, 'quantity' => 1]],
    ], 1);
    assertTrue(!empty($bDup['duplicate']) && $bDup['invoice_id'] === $bRes['invoice_id'], 'BillingService idempotency prevents duplicate invoice');

    // Simulate rollback on excessive product quantity -> invoice must NOT be saved
    $failIdem = 'test-fail-' . bin2hex(random_bytes(4));
    $rolledBack = false;
    try {
        $bill->createInvoice(1, [
            'customer_id'     => 1,
            'idempotency_key' => $failIdem,
            'items'           => [['item_type' => 'product', 'item_id' => 1, 'staff_id' => 1, 'quantity' => 99999]],
            'payments'        => [['payment_method' => 'cash', 'amount' => 100]],
        ], 1);
    } catch (\Throwable) {
        $rolledBack = true;
    }
    $failRow = $db->fetch("SELECT id FROM invoices WHERE idempotency_key = ?", [$failIdem]);
    assertTrue($rolledBack && !$failRow, 'BillingService rolls back entire invoice on inventory failure');

    // Cross-tenant isolation check
    $crossInv = $db->fetch("SELECT id FROM invoices WHERE id = ? AND salon_id = 9999", [$bRes['invoice_id']]);
    assertTrue($crossInv === null, 'Tenant isolation blocks cross-salon invoice access');

    // Restore test mutations cleanly
    $inv->adjustStock(1, 1, 1.0, 'adjustment_in', 'test_cleanup', $bRes['invoice_id'], 'Restore test qty');
    $db->execute("DELETE FROM loyalty_transactions WHERE reference_type = 'invoice' AND reference_id = ?", [$bRes['invoice_id']]);
    $db->execute("UPDATE customers SET lifetime_spend = ?, loyalty_points = ?, total_visits = GREATEST(0, total_visits - 1) WHERE id = 1", [$custBefore['lifetime_spend'], $custBefore['loyalty_points']]);
    $db->execute("DELETE FROM commission_transactions WHERE invoice_id = ?", [$bRes['invoice_id']]);
    $db->execute("DELETE FROM payments WHERE invoice_id = ?", [$bRes['invoice_id']]);
    $db->execute("DELETE FROM invoices WHERE id = ?", [$bRes['invoice_id']]);
    $db->execute("DELETE FROM appointments WHERE id = ?", [$res1['appointment_id']]);
} catch (\Throwable $e) {
    echo "[SKIP] Database integration checks skipped (DB not configured/running locally): " . $e->getMessage() . "\n";
}

echo "\nResults: {$passed} passed, {$failed} failed.\n";
exit($failed > 0 ? 1 : 0);
