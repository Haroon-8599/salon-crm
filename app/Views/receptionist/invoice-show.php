<?php $sym = $brand['currency_symbol'] ?? '₹'; ?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h1 class="h4 fw-bold mb-1">Invoice <?= e($invoice['invoice_number']) ?></h1>
        <p class="text-muted small mb-0">Issued on <?= e(format_date($invoice['invoice_date'], 'd M Y, h:i A')) ?> to <?= e($invoice['customer_name']) ?></p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="<?= e($whatsappShareUrl) ?>" target="_blank" rel="noopener" class="btn btn-sm btn-success">Share on WhatsApp</a>
        <a href="<?= e(base_url('/receptionist/invoices/' . $invoice['id'] . '?print=1')) ?>" target="_blank" class="btn btn-sm btn-primary">Print A4</a>
        <a href="<?= e(base_url('/receptionist/invoices/' . $invoice['id'] . '?print=1&format=thermal')) ?>" target="_blank" class="btn btn-sm btn-outline-primary">80mm Thermal</a>
        <a href="<?= e(base_url('/receptionist/invoices/' . $invoice['id'] . '/pdf')) ?>" class="btn btn-sm btn-dark">Download PDF</a>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="card-saas p-4 mb-3">
            <div class="d-flex justify-content-between align-items-start border-bottom pb-3 mb-3">
                <div>
                    <div class="fw-bold fs-5"><?= e($brand['brand_name'] ?? 'Salon CRM') ?></div>
                    <div class="small text-muted"><?= e($brand['address_line1'] ?? '') ?> <?= e($brand['city'] ?? '') ?></div>
                    <?php if (!empty($brand['gstin'])): ?><div class="small text-muted">GSTIN: <?= e($brand['gstin']) ?></div><?php endif; ?>
                </div>
                <div class="text-end">
                    <span class="badge rounded-pill <?= status_badge_class($invoice['payment_status']) ?> px-3 py-2"><?= e(strtoupper(str_replace('_', ' ', $invoice['payment_status']))) ?></span>
                    <?php if (!empty($invoice['customer_gstin'])): ?><div class="small text-muted mt-1">Client GSTIN: <?= e($invoice['customer_gstin']) ?></div><?php endif; ?>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-saas">
                    <thead><tr><th>Item</th><th>Stylist</th><th>Qty</th><th>Rate</th><th>Discount</th><th>Tax</th><th class="text-end">Total</th></tr></thead>
                    <tbody>
                    <?php foreach ($items as $it): ?>
                        <tr>
                            <td class="fw-semibold"><?= e($it['item_name']) ?></td>
                            <td class="small"><?= e($it['staff_name'] ?? '—') ?></td>
                            <td class="small"><?= (float) $it['quantity'] ?></td>
                            <td class="small"><?= e(format_money($it['unit_price'], $sym)) ?></td>
                            <td class="small text-muted"><?= e(format_money($it['discount_amount'], $sym)) ?></td>
                            <td class="small"><?= e(format_money($it['tax_amount'], $sym)) ?> (<?= (float) $it['tax_rate'] ?>%)</td>
                            <td class="fw-semibold text-end"><?= e(format_money($it['line_total'], $sym)) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div class="row justify-content-end mt-3">
                <div class="col-md-5 small">
                    <div class="d-flex justify-content-between py-1"><span>Subtotal</span><span><?= e(format_money($invoice['subtotal'], $sym)) ?></span></div>
                    <?php if ((float) $invoice['membership_discount'] > 0): ?>
                        <div class="d-flex justify-content-between py-1 text-pink"><span>Membership Discount</span><span>-<?= e(format_money($invoice['membership_discount'], $sym)) ?></span></div>
                    <?php endif; ?>
                    <?php if ((float) $invoice['loyalty_discount'] > 0): ?>
                        <div class="d-flex justify-content-between py-1 text-brand-primary"><span>Loyalty Redemption (<?= (int) $invoice['loyalty_points_redeemed'] ?> pts)</span><span>-<?= e(format_money($invoice['loyalty_discount'], $sym)) ?></span></div>
                    <?php endif; ?>
                    <?php if ((float) $invoice['discount_amount'] > 0): ?>
                        <div class="d-flex justify-content-between py-1"><span>Discount</span><span>-<?= e(format_money($invoice['discount_amount'], $sym)) ?></span></div>
                    <?php endif; ?>
                    <?php if (!empty($brand['split_gst_cgst_sgst'])): ?>
                        <div class="d-flex justify-content-between py-1"><span>CGST</span><span><?= e(format_money($invoice['cgst_amount'], $sym)) ?></span></div>
                        <div class="d-flex justify-content-between py-1"><span>SGST</span><span><?= e(format_money($invoice['sgst_amount'], $sym)) ?></span></div>
                    <?php else: ?>
                        <div class="d-flex justify-content-between py-1"><span>Tax</span><span><?= e(format_money($invoice['tax_amount'], $sym)) ?></span></div>
                    <?php endif; ?>
                    <?php if ((float) $invoice['tip_amount'] > 0): ?>
                        <div class="d-flex justify-content-between py-1"><span>Tip</span><span><?= e(format_money($invoice['tip_amount'], $sym)) ?></span></div>
                    <?php endif; ?>
                    <hr class="my-2">
                    <div class="d-flex justify-content-between fw-bold fs-6"><span>Total</span><span><?= e(format_money($invoice['total_amount'], $sym)) ?></span></div>
                    <div class="d-flex justify-content-between text-success fw-semibold mt-1"><span>Paid</span><span><?= e(format_money($invoice['paid_amount'], $sym)) ?></span></div>
                    <?php if ((float) $invoice['refunded_amount'] > 0): ?>
                        <div class="d-flex justify-content-between text-danger"><span>Refunded</span><span>-<?= e(format_money($invoice['refunded_amount'], $sym)) ?></span></div>
                    <?php endif; ?>
                    <div class="d-flex justify-content-between fw-bold mt-1"><span>Balance Due</span><span><?= e(format_money($invoice['balance_due'], $sym)) ?></span></div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <?php if ((float) $invoice['balance_due'] > 0): ?>
        <div class="card-saas p-3 mb-3">
            <h2 class="h6 fw-bold mb-2">Record Balance Payment</h2>
            <form method="post" action="<?= e(base_url('/receptionist/invoices/' . $invoice['id'] . '/payment')) ?>">
                <?= csrf_field() ?>
                <div class="mb-2"><label class="form-label small fw-semibold">Amount</label><input type="number" step="0.01" max="<?= (float) $invoice['balance_due'] ?>" name="amount" value="<?= e($invoice['balance_due']) ?>" class="form-control form-control-sm" required></div>
                <div class="mb-2"><label class="form-label small fw-semibold">Method</label><select name="payment_method" class="form-select form-select-sm"><option value="upi">UPI</option><option value="cash">Cash</option><option value="credit_card">Credit Card</option><option value="debit_card">Debit Card</option></select></div>
                <div class="mb-3"><label class="form-label small fw-semibold">Reference #</label><input type="text" name="reference_number" class="form-control form-control-sm"></div>
                <button type="submit" class="btn btn-sm btn-primary w-100">Collect Payment</button>
            </form>
        </div>
        <?php endif; ?>

        <div class="card-saas p-3 mb-3">
            <h2 class="h6 fw-bold mb-2">Payment History</h2>
            <?php foreach ($payments as $p): ?>
                <div class="d-flex justify-content-between py-1 border-bottom small">
                    <span><?= e(strtoupper($p['payment_method'])) ?> <?= $p['reference_number'] ? '(' . e($p['reference_number']) . ')' : '' ?></span>
                    <span class="fw-semibold"><?= e(format_money($p['amount'], $sym)) ?></span>
                </div>
            <?php endforeach; ?>
        </div>

        <?php if ((float) $invoice['paid_amount'] > (float) $invoice['refunded_amount']): ?>
        <div class="card-saas p-3">
            <h2 class="h6 fw-bold text-danger mb-2">Process Refund</h2>
            <form method="post" action="<?= e(base_url('/receptionist/invoices/' . $invoice['id'] . '/refund')) ?>" data-confirm="Process this refund and adjust customer spend?">
                <?= csrf_field() ?>
                <div class="mb-2"><input type="number" step="0.01" max="<?= (float) $invoice['paid_amount'] - (float) $invoice['refunded_amount'] ?>" name="amount" class="form-control form-control-sm" placeholder="Refund amount" required></div>
                <div class="mb-2"><select name="refund_method" class="form-select form-select-sm"><option value="cash">Cash</option><option value="upi">UPI</option><option value="card">Card</option></select></div>
                <div class="mb-2"><input type="text" name="reason" class="form-control form-control-sm" placeholder="Reason for refund" required></div>
                <button type="submit" class="btn btn-sm btn-outline-danger w-100">Issue Refund</button>
            </form>
        </div>
        <?php endif; ?>
    </div>
</div>
