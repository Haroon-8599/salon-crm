<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Helpers\AuditLogger;

class BillingService
{
    private Database $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    public function createInvoice(int $salonId, array $payload, int $actorUserId): array
    {
        $customerId = (int) ($payload['customer_id'] ?? 0);
        $appointmentId = !empty($payload['appointment_id']) ? (int) $payload['appointment_id'] : null;
        $queueId = !empty($payload['queue_id']) ? (int) $payload['queue_id'] : null;
        $items = $payload['items'] ?? [];
        $payments = $payload['payments'] ?? [];
        $idempotencyKey = !empty($payload['idempotency_key']) ? (string) $payload['idempotency_key'] : null;

        if ($customerId <= 0 || empty($items)) {
            return ['ok' => false, 'message' => 'Customer and at least one billable item are required.'];
        }

        if ($idempotencyKey) {
            $existingInv = $this->db->fetch(
                "SELECT id, invoice_number FROM invoices WHERE salon_id = ? AND idempotency_key = ? LIMIT 1",
                [$salonId, $idempotencyKey]
            );
            if ($existingInv) {
                return ['ok' => true, 'invoice_id' => (int) $existingInv['id'], 'invoice_number' => $existingInv['invoice_number'], 'duplicate' => true];
            }
        }

        return $this->db->transaction(function (Database $db) use ($salonId, $customerId, $appointmentId, $queueId, $items, $payments, $idempotencyKey, $payload, $actorUserId) {
            $customer = $db->fetch("SELECT * FROM customers WHERE id = ? AND salon_id = ? FOR UPDATE", [$customerId, $salonId]);
            if (!$customer) {
                return ['ok' => false, 'message' => 'Customer not found in this salon.'];
            }

            $settings = $db->fetch("SELECT * FROM salon_settings WHERE salon_id = ?", [$salonId]);
            $prefix = strtoupper((string) ($settings['invoice_prefix'] ?? 'INV'));
            $splitGst = !empty($settings['split_gst_cgst_sgst']);
            $pricesIncludeTax = !empty($settings['prices_include_tax']);
            $allowPartial = !empty($settings['allow_partial_payment']);
            $pointsPerCur = (float) ($settings['loyalty_points_per_currency'] ?? 0.05);
            $pointValue = (float) ($settings['loyalty_point_value'] ?? 1.00);
            $minRedeem = (int) ($settings['loyalty_min_redeem_points'] ?? 50);

            $membershipSvc = new MembershipService();
            $activeMembership = null;
            if (!empty($payload['apply_membership'])) {
                $activeMembership = $membershipSvc->getActiveCustomerMembership($salonId, $customerId);
            }

            $subtotal = 0.0;
            $serviceSubtotal = 0.0;
            $productSubtotal = 0.0;
            $membershipDiscount = 0.0;
            $manualDiscountReq = max(0.0, (float) ($payload['discount_amount'] ?? 0));
            $tipAmount = max(0.0, (float) ($payload['tip_amount'] ?? 0));
            $resolvedItems = [];

            foreach ($items as $raw) {
                $type = $raw['item_type'] ?? 'service';
                $qty = max(0.001, (float) ($raw['quantity'] ?? 1));
                $staffId = !empty($raw['staff_id']) ? (int) $raw['staff_id'] : null;

                if ($staffId !== null) {
                    $validStaff = $db->fetchColumn("SELECT id FROM staff WHERE id = ? AND salon_id = ?", [$staffId, $salonId]);
                    if (!$validStaff) {
                        throw new \RuntimeException('Selected stylist does not belong to this salon.');
                    }
                }

                if ($type === 'service') {
                    $srv = $db->fetch("SELECT * FROM services WHERE id = ? AND salon_id = ?", [(int) ($raw['item_id'] ?? 0), $salonId]);
                    if (!$srv) {
                        throw new \RuntimeException('Invalid service selected.');
                    }
                    // Authoritative catalogue price from MySQL
                    $unitPrice = (!empty($srv['discounted_price']) && (float) $srv['discounted_price'] > 0)
                        ? (float) $srv['discounted_price']
                        : (float) $srv['base_price'];
                    $taxRate = max(0.0, (float) $srv['tax_rate']);
                    $lineGross = round($unitPrice * $qty, 2);
                    $memDisc = $activeMembership ? round($lineGross * ((float) $activeMembership['service_discount_percent'] / 100), 2) : 0.0;
                    $membershipDiscount += $memDisc;

                    $resolvedItems[] = [
                        'item_type'       => 'service',
                        'service_id'      => (int) $srv['id'],
                        'product_id'      => null,
                        'staff_id'        => $staffId,
                        'item_name'       => $srv['name'],
                        'quantity'        => $qty,
                        'unit_price'      => $unitPrice,
                        'mem_discount'    => $memDisc,
                        'discount_amount' => $memDisc,
                        'tax_rate'        => $taxRate,
                        'line_gross'      => $lineGross,
                    ];
                    $serviceSubtotal += $lineGross;
                    $subtotal += $lineGross;
                } elseif ($type === 'product') {
                    $prod = $db->fetch("SELECT * FROM products WHERE id = ? AND salon_id = ? FOR UPDATE", [(int) ($raw['item_id'] ?? 0), $salonId]);
                    if (!$prod) {
                        throw new \RuntimeException('Invalid retail product selected.');
                    }
                    $unitPrice = (float) $prod['selling_price'];
                    $taxRate = max(0.0, (float) $prod['tax_rate']);
                    $lineGross = round($unitPrice * $qty, 2);
                    $memDisc = $activeMembership ? round($lineGross * ((float) $activeMembership['product_discount_percent'] / 100), 2) : 0.0;
                    $membershipDiscount += $memDisc;

                    $resolvedItems[] = [
                        'item_type'       => 'product',
                        'service_id'      => null,
                        'product_id'      => (int) $prod['id'],
                        'staff_id'        => $staffId,
                        'item_name'       => $prod['name'],
                        'quantity'        => $qty,
                        'unit_price'      => $unitPrice,
                        'mem_discount'    => $memDisc,
                        'discount_amount' => $memDisc,
                        'tax_rate'        => $taxRate,
                        'line_gross'      => $lineGross,
                    ];
                    $productSubtotal += $lineGross;
                    $subtotal += $lineGross;
                } else {
                    throw new \RuntimeException('Unsupported invoice item type.');
                }
            }

            if (empty($resolvedItems) || $subtotal < 0) {
                throw new \RuntimeException('Invoice must contain valid billable items.');
            }

            $redeemPoints = max(0, (int) ($payload['redeem_points'] ?? 0));
            $loyaltyDiscountReq = 0.0;
            if ($redeemPoints > 0) {
                if ($redeemPoints < $minRedeem || $redeemPoints > (int) $customer['loyalty_points']) {
                    throw new \RuntimeException("Loyalty redemption requires at least {$minRedeem} points and cannot exceed available balance.");
                }
                $loyaltyDiscountReq = round($redeemPoints * $pointValue, 2);
            }

            // Clamp discounts cleanly so total discounts never exceed subtotal
            $membershipDiscount = min($subtotal, round($membershipDiscount, 2));
            $remainingCap = max(0.0, round($subtotal - $membershipDiscount, 2));
            $loyaltyDiscount = min($remainingCap, $loyaltyDiscountReq);
            $remainingCap = max(0.0, round($remainingCap - $loyaltyDiscount, 2));
            $manualDiscount = min($remainingCap, round($manualDiscountReq, 2));

            $extraDiscTotal = round($manualDiscount + $loyaltyDiscount, 2);
            $totalDiscounts = round($membershipDiscount + $extraDiscTotal, 2);

            // Compute proportional extra discount + exact tax across line items without rounding drift
            $taxAmount = 0.0;
            $allocatedExtra = 0.0;
            $itemCount = count($resolvedItems);
            $netLinesSum = 0.0;

            foreach ($resolvedItems as $idx => &$ri) {
                $afterMem = max(0.0, round($ri['line_gross'] - $ri['mem_discount'], 2));
                $availBase = max(0.0, round($subtotal - $membershipDiscount, 2));
                if ($idx === $itemCount - 1) {
                    $extraDisc = max(0.0, round($extraDiscTotal - $allocatedExtra, 2));
                } else {
                    $prop = $availBase > 0 ? ($afterMem / $availBase) : 0.0;
                    $extraDisc = min($afterMem, round($extraDiscTotal * $prop, 2));
                    $allocatedExtra += $extraDisc;
                }
                $extraDisc = min($afterMem, $extraDisc);
                $ri['discount_amount'] = round($ri['mem_discount'] + $extraDisc, 2);
                $afterDisc = max(0.0, round($ri['line_gross'] - $ri['discount_amount'], 2));

                if ($pricesIncludeTax && $ri['tax_rate'] > 0) {
                    $netExTax = round($afterDisc / (1 + ($ri['tax_rate'] / 100)), 2);
                    $ri['tax_amount'] = round($afterDisc - $netExTax, 2);
                    $ri['line_total'] = $afterDisc;
                    $netLinesSum += $afterDisc;
                } else {
                    $ri['tax_amount'] = round($afterDisc * ($ri['tax_rate'] / 100), 2);
                    $ri['line_total'] = round($afterDisc + $ri['tax_amount'], 2);
                    $netLinesSum += $afterDisc;
                }
                $taxAmount += $ri['tax_amount'];
            }
            unset($ri);

            $taxAmount = round($taxAmount, 2);
            $cgst = $splitGst ? round($taxAmount / 2, 2) : 0.0;
            $sgst = $splitGst ? round($taxAmount - $cgst, 2) : 0.0;
            $totalAmount = $pricesIncludeTax
                ? round($netLinesSum + $tipAmount, 2)
                : round($netLinesSum + $taxAmount + $tipAmount, 2);
            $totalAmount = max(0.0, $totalAmount);

            // Calculate verified payments
            $paidAmount = 0.0;
            $validPayments = [];
            foreach ($payments as $p) {
                $amt = round((float) ($p['amount'] ?? 0), 2);
                $method = $p['payment_method'] ?? 'cash';
                if ($amt <= 0) {
                    continue;
                }
                if (!in_array($method, ['cash', 'upi', 'debit_card', 'credit_card', 'bank_transfer', 'online_gateway'], true)) {
                    throw new \RuntimeException('Unsupported payment method: ' . $method);
                }
                if ($method === 'online_gateway' && empty($p['gateway_verified'])) {
                    throw new \RuntimeException('Online gateway payments require verified callback confirmation.');
                }
                $paidAmount += $amt;
                $validPayments[] = [
                    'method' => $method,
                    'amount' => $amt,
                    'ref'    => $p['reference_number'] ?? null,
                ];
            }
            $paidAmount = round($paidAmount, 2);

            if ($paidAmount < ($totalAmount - 0.01) && !$allowPartial) {
                throw new \RuntimeException('Full payment is required (partial payments are disabled in salon settings).');
            }
            if ($paidAmount > $totalAmount + 0.01) {
                $paidAmount = $totalAmount;
            }

            $balanceDue = max(0.0, round($totalAmount - $paidAmount, 2));
            $paymentStatus = $paidAmount <= 0 ? 'unpaid' : ($balanceDue <= 0.01 ? 'paid' : 'partial');
            $invoiceNumber = $prefix . '-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(2)));

            $db->execute(
                "INSERT INTO invoices (salon_id, invoice_number, idempotency_key, customer_id, appointment_id, customer_membership_id, invoice_date, subtotal, service_subtotal, product_subtotal, discount_amount, membership_discount, loyalty_points_redeemed, loyalty_discount, tax_amount, cgst_amount, sgst_amount, tip_amount, total_amount, paid_amount, balance_due, payment_status, status, is_gst_invoice, customer_gstin, notes, created_by)
                 VALUES (?, ?, ?, ?, ?, ?, NOW(), ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'finalized', 1, ?, ?, ?)",
                [
                    $salonId,
                    $invoiceNumber,
                    $idempotencyKey,
                    $customerId,
                    $appointmentId,
                    $activeMembership ? (int) $activeMembership['id'] : null,
                    round($subtotal, 2),
                    round($serviceSubtotal, 2),
                    round($productSubtotal, 2),
                    $manualDiscount,
                    $membershipDiscount,
                    $redeemPoints,
                    $loyaltyDiscount,
                    $taxAmount,
                    $cgst,
                    $sgst,
                    $tipAmount,
                    $totalAmount,
                    $paidAmount,
                    $balanceDue,
                    $paymentStatus,
                    $payload['customer_gstin'] ?? null,
                    $payload['notes'] ?? null,
                    $actorUserId,
                ]
            );
            $invoiceId = $db->lastInsertId();

            $inventorySvc = new InventoryService();
            $commissionSvc = new CommissionService();

            // Pre-check already-recorded service consumptions for this appointment to avoid double deduction
            $alreadyConsumedServiceIds = [];
            if ($appointmentId) {
                $consumedRows = $db->fetchAll(
                    "SELECT DISTINCT aps.service_id FROM service_consumption sc
                     INNER JOIN appointment_services aps ON aps.id = sc.appointment_service_id
                     WHERE sc.salon_id = ? AND sc.appointment_id = ?",
                    [$salonId, $appointmentId]
                );
                $alreadyConsumedServiceIds = array_map(static fn($r) => (int) $r['service_id'], $consumedRows);
            }

            foreach ($resolvedItems as $ri) {
                $db->execute(
                    "INSERT INTO invoice_items (salon_id, invoice_id, item_type, service_id, product_id, staff_id, item_name, quantity, unit_price, discount_amount, tax_rate, tax_amount, line_total)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
                    [
                        $salonId,
                        $invoiceId,
                        $ri['item_type'],
                        $ri['service_id'],
                        $ri['product_id'],
                        $ri['staff_id'],
                        $ri['item_name'],
                        $ri['quantity'],
                        $ri['unit_price'],
                        $ri['discount_amount'],
                        $ri['tax_rate'],
                        $ri['tax_amount'],
                        $ri['line_total'],
                    ]
                );
                $ri['id'] = $db->lastInsertId();

                // 4. Commission calculation
                $commissionSvc->recordForInvoiceItem($salonId, $invoiceId, $ri);

                // 5. Inventory deduction (retail + unrecorded service consumables)
                if ($ri['item_type'] === 'product' && $ri['product_id']) {
                    $inventorySvc->adjustStock(
                        $salonId,
                        (int) $ri['product_id'],
                        -1 * (float) $ri['quantity'],
                        'retail_sale',
                        'invoice',
                        $invoiceId,
                        "Sold on {$invoiceNumber}",
                        $actorUserId
                    );
                } elseif ($ri['item_type'] === 'service' && $ri['service_id'] && !in_array((int) $ri['service_id'], $alreadyConsumedServiceIds, true)) {
                    $mappedConsumables = $db->fetchAll(
                        "SELECT sp.product_id, sp.estimated_quantity, p.available_quantity
                         FROM service_products sp
                         INNER JOIN products p ON p.id = sp.product_id
                         WHERE sp.salon_id = ? AND sp.service_id = ?",
                        [$salonId, (int) $ri['service_id']]
                    );
                    foreach ($mappedConsumables as $mc) {
                        $qtyNeeded = round((float) $mc['estimated_quantity'] * (float) $ri['quantity'], 3);
                        if ($qtyNeeded > 0 && (float) $mc['available_quantity'] >= $qtyNeeded) {
                            $movId = $inventorySvc->adjustStock(
                                $salonId,
                                (int) $mc['product_id'],
                                -1 * $qtyNeeded,
                                'service_consumption',
                                'invoice',
                                $invoiceId,
                                "Service consumable for {$ri['item_name']} ({$invoiceNumber})",
                                $actorUserId
                            );
                            $db->execute(
                                "INSERT INTO service_consumption (salon_id, appointment_id, invoice_id, product_id, staff_id, quantity, inventory_movement_id)
                                 VALUES (?, ?, ?, ?, ?, ?, ?)",
                                [$salonId, $appointmentId, $invoiceId, (int) $mc['product_id'], $ri['staff_id'], $qtyNeeded, $movId]
                            );
                        }
                    }
                }
            }

            // Record payments
            foreach ($validPayments as $vp) {
                $db->execute(
                    "INSERT INTO payments (salon_id, invoice_id, customer_id, payment_method, amount, reference_number, payment_status, received_by)
                     VALUES (?, ?, ?, ?, ?, ?, 'verified', ?)",
                    [$salonId, $invoiceId, $customerId, $vp['method'], $vp['amount'], $vp['ref'], $actorUserId]
                );
            }

            // 6. Loyalty redemption + earning
            if ($redeemPoints > 0) {
                $membershipSvc->recordLoyalty($salonId, $customerId, 'redeem', -1 * $redeemPoints, 'invoice', $invoiceId, "Redeemed on {$invoiceNumber}");
            }
            if ($paidAmount > 0 && $pointsPerCur > 0) {
                $earnedPts = (int) floor($paidAmount * $pointsPerCur);
                if ($earnedPts > 0) {
                    $membershipSvc->recordLoyalty($salonId, $customerId, 'earn', $earnedPts, 'invoice', $invoiceId, "Earned on {$invoiceNumber}");
                }
            }

            // 7. Membership usage
            if ($activeMembership && $membershipDiscount > 0) {
                $membershipSvc->recordUsage($salonId, (int) $activeMembership['id'], $invoiceId, $membershipDiscount, 0);
            }

            // 2. Customer spend & visit update + segment recalculation
            $db->execute(
                "UPDATE customers SET total_visits = total_visits + 1, lifetime_spend = lifetime_spend + ?, last_visit_at = NOW()
                 WHERE id = ? AND salon_id = ?",
                [$paidAmount, $customerId, $salonId]
            );
            (new SegmentationService())->classifyCustomer($salonId, $customerId);

            // 3. Complete linked appointment & queue
            if ($appointmentId) {
                (new BookingService())->updateStatus($salonId, $appointmentId, 'completed', $actorUserId, "Completed & billed ({$invoiceNumber})");
            }
            if ($queueId) {
                (new QueueService())->updateQueueStatus($salonId, $queueId, 'completed');
            }

            // 8. Notification log for digital receipt & revisit reminder queue
            $notifSvc = new NotificationService();
            $notifSvc->dispatch(
                $salonId,
                $customerId,
                'digital_invoice',
                'whatsapp',
                $customer['phone'],
                "Thank you {$customer['full_name']} for visiting! Your invoice {$invoiceNumber} total is " . format_money($totalAmount, $settings['currency_symbol'] ?? '₹') . ".",
                "inv-receipt-{$invoiceId}",
                false
            );

            AuditLogger::log($salonId, 'create_invoice', 'invoice', $invoiceId, null, ['number' => $invoiceNumber, 'total' => $totalAmount, 'paid' => $paidAmount], $actorUserId);

            return ['ok' => true, 'invoice_id' => $invoiceId, 'invoice_number' => $invoiceNumber];
        });
    }

    public function addPayment(int $salonId, int $invoiceId, float $amount, string $method, ?string $ref, int $actorUserId): array
    {
        if ($amount <= 0) {
            return ['ok' => false, 'message' => 'Payment amount must be positive.'];
        }
        return $this->db->transaction(function (Database $db) use ($salonId, $invoiceId, $amount, $method, $ref, $actorUserId) {
            $inv = $db->fetch("SELECT * FROM invoices WHERE id = ? AND salon_id = ? FOR UPDATE", [$invoiceId, $salonId]);
            if (!$inv || $inv['status'] !== 'finalized') {
                return ['ok' => false, 'message' => 'Invoice not found or cancelled.'];
            }
            $payAmt = min($amount, (float) $inv['balance_due']);
            if ($payAmt <= 0) {
                return ['ok' => false, 'message' => 'Invoice has no remaining balance due.'];
            }

            $db->execute(
                "INSERT INTO payments (salon_id, invoice_id, customer_id, payment_method, amount, reference_number, payment_status, received_by)
                 VALUES (?, ?, ?, ?, ?, ?, 'verified', ?)",
                [$salonId, $invoiceId, (int) $inv['customer_id'], $method, $payAmt, $ref, $actorUserId]
            );

            $newPaid = round((float) $inv['paid_amount'] + $payAmt, 2);
            $newBalance = max(0.0, round((float) $inv['total_amount'] - $newPaid, 2));
            $status = $newBalance <= 0.01 ? 'paid' : 'partial';

            $db->execute(
                "UPDATE invoices SET paid_amount = ?, balance_due = ?, payment_status = ? WHERE id = ?",
                [$newPaid, $newBalance, $status, $invoiceId]
            );
            $db->execute(
                "UPDATE customers SET lifetime_spend = lifetime_spend + ? WHERE id = ? AND salon_id = ?",
                [$payAmt, (int) $inv['customer_id'], $salonId]
            );

            AuditLogger::log($salonId, 'record_payment', 'invoice', $invoiceId, null, ['amount' => $payAmt, 'method' => $method], $actorUserId);
            return ['ok' => true];
        });
    }

    public function processRefund(int $salonId, int $invoiceId, float $amount, string $method, string $reason, int $actorUserId): array
    {
        if ($amount <= 0 || trim($reason) === '') {
            return ['ok' => false, 'message' => 'Valid refund amount and reason are required.'];
        }

        return $this->db->transaction(function (Database $db) use ($salonId, $invoiceId, $amount, $method, $reason, $actorUserId) {
            $inv = $db->fetch("SELECT * FROM invoices WHERE id = ? AND salon_id = ? FOR UPDATE", [$invoiceId, $salonId]);
            if (!$inv) {
                return ['ok' => false, 'message' => 'Invoice not found.'];
            }
            $refundable = (float) $inv['paid_amount'] - (float) $inv['refunded_amount'];
            if ($amount > $refundable) {
                return ['ok' => false, 'message' => 'Refund cannot exceed net paid amount (' . $refundable . ').'];
            }

            $db->execute(
                "INSERT INTO refunds (salon_id, invoice_id, amount, refund_method, reason, processed_by) VALUES (?, ?, ?, ?, ?, ?)",
                [$salonId, $invoiceId, $amount, $method, $reason, $actorUserId]
            );

            $newRefunded = round((float) $inv['refunded_amount'] + $amount, 2);
            $payStatus = $newRefunded >= (float) $inv['paid_amount'] ? 'refunded' : 'partially_refunded';

            $db->execute(
                "UPDATE invoices SET refunded_amount = ?, payment_status = ? WHERE id = ?",
                [$newRefunded, $payStatus, $invoiceId]
            );
            $db->execute(
                "UPDATE customers SET lifetime_spend = GREATEST(0, lifetime_spend - ?) WHERE id = ? AND salon_id = ?",
                [$amount, (int) $inv['customer_id'], $salonId]
            );

            if ($payStatus === 'refunded') {
                (new CommissionService())->reverseForInvoice($salonId, $invoiceId);
            }

            AuditLogger::log($salonId, 'refund_invoice', 'invoice', $invoiceId, null, ['amount' => $amount, 'reason' => $reason], $actorUserId);
            return ['ok' => true];
        });
    }
}
