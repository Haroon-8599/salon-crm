<?php
declare(strict_types=1);

namespace App\Helpers;

/**
 * Pure-PHP PDF 1.4 Invoice Generator (Zero external dependencies, Hostinger compatible).
 */
class InvoicePdfGenerator
{
    public static function generate(array $brand, array $invoice, array $items, array $payments): string
    {
        $cur = ($brand['currency_code'] ?? 'INR') === 'INR' ? 'Rs. ' : (($brand['currency_symbol'] ?? '$') . ' ');
        $money = static fn($v): string => $cur . number_format((float) ($v ?? 0), 2, '.', ',');

        $lines = [];
        $push = static function (string $text, int $size = 10, bool $bold = false, int $x = 45) use (&$lines): void {
            $lines[] = ['text' => $text, 'size' => $size, 'bold' => $bold, 'x' => $x];
        };

        $brandName = self::ascii($brand['brand_name'] ?? 'Salon CRM');
        $addr = trim(self::ascii(($brand['address_line1'] ?? '') . ' ' . ($brand['city'] ?? '') . ' ' . ($brand['state'] ?? '')));

        $push($brandName, 16, true, 45);
        if ($addr !== '') {
            $push($addr, 9, false, 45);
        }
        $contact = trim(self::ascii('Phone: ' . ($brand['phone'] ?? '') . '   Email: ' . ($brand['email'] ?? '')));
        $push($contact, 9, false, 45);
        if (!empty($brand['gstin'])) {
            $push('GSTIN: ' . self::ascii($brand['gstin']), 9, true, 45);
        }
        $push(str_repeat('-', 92), 9, false, 45);

        $push('TAX INVOICE : ' . self::ascii($invoice['invoice_number']), 12, true, 45);
        $push('Date        : ' . date('d M Y, h:i A', strtotime((string) $invoice['invoice_date'])), 10, false, 45);
        $push('Billed To   : ' . self::ascii($invoice['customer_name'] ?? '') . ' (' . self::ascii($invoice['customer_phone'] ?? '') . ')', 10, false, 45);
        if (!empty($invoice['customer_gstin'])) {
            $push('Client GSTIN: ' . self::ascii($invoice['customer_gstin']), 9, false, 45);
        }
        $push('Status      : ' . strtoupper(str_replace('_', ' ', (string) $invoice['payment_status'])), 10, true, 45);
        $push(str_repeat('-', 92), 9, false, 45);

        $push(sprintf('%-34s %-16s %6s %11s %11s %12s', 'Item Description', 'Stylist', 'Qty', 'Rate', 'Tax', 'Line Total'), 9, true, 45);
        $push(str_repeat('-', 92), 9, false, 45);

        foreach ($items as $it) {
            $name = substr(self::ascii($it['item_name'] ?? ''), 0, 33);
            $stylist = substr(self::ascii($it['staff_name'] ?? '-'), 0, 15);
            $qty = rtrim(rtrim(number_format((float) $it['quantity'], 2, '.', ''), '0'), '.');
            $row = sprintf(
                '%-34s %-16s %6s %11s %11s %12s',
                $name,
                $stylist,
                $qty,
                number_format((float) $it['unit_price'], 2),
                number_format((float) $it['tax_amount'], 2),
                number_format((float) $it['line_total'], 2)
            );
            $push($row, 9, false, 45);
        }

        $push(str_repeat('-', 92), 9, false, 45);
        if ((float) ($invoice['service_subtotal'] ?? 0) > 0) {
            $push(sprintf('%-64s %26s', 'Service Subtotal:', $money($invoice['service_subtotal'])), 9, false, 45);
        }
        if ((float) ($invoice['product_subtotal'] ?? 0) > 0) {
            $push(sprintf('%-64s %26s', 'Retail Product Subtotal:', $money($invoice['product_subtotal'])), 9, false, 45);
        }
        $push(sprintf('%-64s %26s', 'Gross Subtotal:', $money($invoice['subtotal'])), 10, true, 45);

        $totDisc = (float) $invoice['discount_amount'] + (float) $invoice['membership_discount'] + (float) $invoice['loyalty_discount'];
        if ($totDisc > 0) {
            $push(sprintf('%-64s %26s', 'Total Discounts (Manual / Membership / Loyalty):', '-' . $money($totDisc)), 9, false, 45);
        }
        if (!empty($brand['split_gst_cgst_sgst'])) {
            $push(sprintf('%-64s %26s', 'CGST:', $money($invoice['cgst_amount'])), 9, false, 45);
            $push(sprintf('%-64s %26s', 'SGST:', $money($invoice['sgst_amount'])), 9, false, 45);
        } else {
            $push(sprintf('%-64s %26s', 'Tax:', $money($invoice['tax_amount'])), 9, false, 45);
        }
        if ((float) $invoice['tip_amount'] > 0) {
            $push(sprintf('%-64s %26s', 'Stylist Tip:', $money($invoice['tip_amount'])), 9, false, 45);
        }

        $push(str_repeat('=', 92), 9, false, 45);
        $push(sprintf('%-58s %26s', 'GRAND TOTAL:', $money($invoice['total_amount'])), 11, true, 45);
        $push(sprintf('%-64s %26s', 'Amount Paid:', $money($invoice['paid_amount'])), 10, true, 45);
        if ((float) $invoice['refunded_amount'] > 0) {
            $push(sprintf('%-64s %26s', 'Refunded:', $money($invoice['refunded_amount'])), 9, false, 45);
        }
        $push(sprintf('%-64s %26s', 'Balance Due:', $money($invoice['balance_due'])), 10, true, 45);

        if (!empty($payments)) {
            $push('', 9, false, 45);
            $push('Payment Transactions:', 9, true, 45);
            foreach ($payments as $p) {
                $ref = !empty($p['reference_number']) ? ' (Ref: ' . self::ascii($p['reference_number']) . ')' : '';
                $push('  - ' . strtoupper((string) $p['payment_method']) . ': ' . $money($p['amount']) . $ref, 9, false, 45);
            }
        }

        $push('', 9, false, 45);
        $push(str_repeat('-', 92), 9, false, 45);
        $push(self::ascii($brand['invoice_footer_note'] ?? 'Thank you for visiting us!'), 10, true, 45);
        if (!empty($brand['invoice_terms'])) {
            $push(substr(self::ascii($brand['invoice_terms']), 0, 95), 8, false, 45);
        }

        return self::buildPdfDocument($lines);
    }

    private static function buildPdfDocument(array $lines): string
    {
        $stream = "BT\n";
        $y = 790;
        foreach ($lines as $ln) {
            if ($y < 50) {
                break;
            }
            $font = $ln['bold'] ? '/F2' : '/F1';
            $esc = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $ln['text']);
            $stream .= sprintf("%s %d Tf 1 0 0 1 %d %d Tm (%s) Tj\n", $font, $ln['size'], $ln['x'], $y, $esc);
            $y -= ($ln['size'] >= 14 ? 20 : ($ln['size'] >= 11 ? 16 : 13));
        }
        $stream .= "ET";

        $objects = [];
        $objects[] = "1 0 obj\n<< /Type /Catalog /Pages 2 0 R >>\nendobj\n";
        $objects[] = "2 0 obj\n<< /Type /Pages /Kids [3 0 R] /Count 1 >>\nendobj\n";
        $objects[] = "3 0 obj\n<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Contents 4 0 R /Resources << /Font << /F1 5 0 R /F2 6 0 R >> >> >>\nendobj\n";
        $objects[] = "4 0 obj\n<< /Length " . strlen($stream) . " >>\nstream\n" . $stream . "\nendstream\nendobj\n";
        $objects[] = "5 0 obj\n<< /Type /Font /Subtype /Type1 /BaseFont /Courier >>\nendobj\n";
        $objects[] = "6 0 obj\n<< /Type /Font /Subtype /Type1 /BaseFont /Courier-Bold >>\nendobj\n";

        $pdf = "%PDF-1.4\n";
        $offsets = [0];
        foreach ($objects as $obj) {
            $offsets[] = strlen($pdf);
            $pdf .= $obj;
        }
        $xrefPos = strlen($pdf);
        $pdf .= "xref\n0 " . (count($objects) + 1) . "\n";
        $pdf .= "0000000000 65535 f \n";
        for ($i = 1; $i <= count($objects); $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }
        $pdf .= "trailer\n<< /Size " . (count($objects) + 1) . " /Root 1 0 R >>\nstartxref\n" . $xrefPos . "\n%%EOF";

        return $pdf;
    }

    private static function ascii(string $text): string
    {
        $t = str_replace('₹', 'Rs.', $text);
        return preg_replace('/[^\x20-\x7E]/', ' ', $t) ?? '';
    }
}
