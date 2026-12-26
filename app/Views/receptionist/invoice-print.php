<?php
$sym = $brand['currency_symbol'] ?? '₹';
$isThermal = ($format ?? 'a4') === 'thermal';
$totDisc = (float) $invoice['discount_amount'] + (float) $invoice['membership_discount'] + (float) $invoice['loyalty_discount'];
?>
<?php if ($isThermal): ?>
    <div class="text-center border-bottom pb-2 mb-2">
        <div class="fw-bold fs-6"><?= e($brand['brand_name'] ?? 'Salon CRM') ?></div>
        <div><?= e($brand['address_line1'] ?? '') ?> <?= e($brand['city'] ?? '') ?></div>
        <div>Tel: <?= e($brand['phone'] ?? '') ?></div>
        <?php if (!empty($brand['gstin'])): ?><div>GSTIN: <?= e($brand['gstin']) ?></div><?php endif; ?>
    </div>
    <div class="border-bottom pb-2 mb-2">
        <div><strong>Inv:</strong> <?= e($invoice['invoice_number']) ?></div>
        <div><strong>Date:</strong> <?= e(format_date($invoice['invoice_date'], 'd/m/Y h:i A')) ?></div>
        <div><strong>Client:</strong> <?= e($invoice['customer_name']) ?> (<?= e($invoice['customer_phone']) ?>)</div>
        <div><strong>Status:</strong> <?= e(strtoupper($invoice['payment_status'])) ?></div>
    </div>
    <div class="border-bottom pb-2 mb-2">
        <?php foreach ($items as $it): ?>
            <div class="mb-1">
                <div class="fw-bold"><?= e($it['item_name']) ?></div>
                <div class="d-flex justify-content-between">
                    <span><?= (float) $it['quantity'] ?> x <?= e(format_money($it['unit_price'], $sym)) ?> <?= !empty($it['staff_name']) ? '(' . e(explode(' ', $it['staff_name'])[0]) . ')' : '' ?></span>
                    <span><?= e(format_money($it['line_total'], $sym)) ?></span>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
    <div class="border-bottom pb-2 mb-2">
        <div class="d-flex justify-content-between"><span>Subtotal</span><span><?= e(format_money($invoice['subtotal'], $sym)) ?></span></div>
        <?php if ($totDisc > 0): ?><div class="d-flex justify-content-between"><span>Discounts</span><span>-<?= e(format_money($totDisc, $sym)) ?></span></div><?php endif; ?>
        <?php if (!empty($brand['split_gst_cgst_sgst'])): ?>
            <div class="d-flex justify-content-between"><span>CGST</span><span><?= e(format_money($invoice['cgst_amount'], $sym)) ?></span></div>
            <div class="d-flex justify-content-between"><span>SGST</span><span><?= e(format_money($invoice['sgst_amount'], $sym)) ?></span></div>
        <?php else: ?>
            <div class="d-flex justify-content-between"><span>Tax</span><span><?= e(format_money($invoice['tax_amount'], $sym)) ?></span></div>
        <?php endif; ?>
        <?php if ((float) $invoice['tip_amount'] > 0): ?><div class="d-flex justify-content-between"><span>Tip</span><span><?= e(format_money($invoice['tip_amount'], $sym)) ?></span></div><?php endif; ?>
        <div class="d-flex justify-content-between fw-bold fs-6 mt-1"><span>TOTAL</span><span><?= e(format_money($invoice['total_amount'], $sym)) ?></span></div>
        <div class="d-flex justify-content-between"><span>Paid</span><span><?= e(format_money($invoice['paid_amount'], $sym)) ?></span></div>
        <?php if ((float) $invoice['balance_due'] > 0): ?><div class="d-flex justify-content-between fw-bold"><span>Balance</span><span><?= e(format_money($invoice['balance_due'], $sym)) ?></span></div><?php endif; ?>
    </div>
    <?php if (!empty($payments)): ?>
        <div class="border-bottom pb-2 mb-2">
            <?php foreach ($payments as $p): ?>
                <div class="d-flex justify-content-between"><span><?= e(strtoupper($p['payment_method'])) ?></span><span><?= e(format_money($p['amount'], $sym)) ?></span></div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
    <div class="text-center mt-2">
        <div class="fw-bold"><?= e($brand['invoice_footer_note'] ?? 'Thank you for visiting!') ?></div>
    </div>
<?php else: ?>
    <div class="d-flex justify-content-between align-items-start border-bottom pb-3 mb-4">
        <div class="d-flex align-items-center gap-3">
            <img src="<?= e(media_url($brand['logo_path'] ?? null, 'images/brand/logo-default.svg')) ?>" alt="Logo" width="52" height="52" class="rounded-3 object-fit-cover">
            <div>
                <h1 class="h4 fw-bold mb-0"><?= e($brand['brand_name'] ?? 'Salon CRM') ?></h1>
                <div class="small text-muted"><?= e($brand['address_line1'] ?? '') ?> <?= e($brand['city'] ?? '') ?> &bull; <?= e($brand['phone'] ?? '') ?></div>
                <div class="small text-muted"><?= e($brand['email'] ?? '') ?><?= !empty($brand['gstin']) ? ' &bull; GSTIN: ' . e($brand['gstin']) : '' ?></div>
            </div>
        </div>
        <div class="text-end">
            <div class="fw-bold fs-5">TAX INVOICE</div>
            <div class="small">No: <strong><?= e($invoice['invoice_number']) ?></strong></div>
            <div class="small text-muted">Date: <?= e(format_date($invoice['invoice_date'], 'd M Y, h:i A')) ?></div>
        </div>
    </div>

    <div class="row mb-4 small">
        <div class="col-6">
            <div class="text-muted text-uppercase fw-bold" style="font-size:0.72rem;">Billed To</div>
            <div class="fw-bold fs-6"><?= e($invoice['customer_name']) ?></div>
            <div>Phone: <?= e($invoice['customer_phone']) ?></div>
            <?php if (!empty($invoice['customer_gstin'])): ?><div>GSTIN: <?= e($invoice['customer_gstin']) ?></div><?php endif; ?>
        </div>
        <div class="col-6 text-end">
            <div class="text-muted text-uppercase fw-bold" style="font-size:0.72rem;">Payment Status</div>
            <div class="fw-bold fs-6"><?= e(strtoupper(str_replace('_', ' ', $invoice['payment_status']))) ?></div>
            <?php if (!empty($payments)): ?>
                <div class="text-muted mt-1">Methods: <?= e(implode(', ', array_unique(array_map(static fn($p) => strtoupper($p['payment_method']), $payments)))) ?></div>
            <?php endif; ?>
        </div>
    </div>

    <table class="table table-bordered table-sm mb-4">
        <thead class="table-light">
            <tr><th>Description</th><th>Stylist</th><th class="text-end">Qty</th><th class="text-end">Rate</th><th class="text-end">Disc.</th><th class="text-end">Tax</th><th class="text-end">Total</th></tr>
        </thead>
        <tbody>
        <?php foreach ($items as $it): ?>
            <tr>
                <td><?= e($it['item_name']) ?> <span class="text-muted small">(<?= e(ucfirst($it['item_type'])) ?>)</span></td>
                <td><?= e($it['staff_name'] ?? '—') ?></td>
                <td class="text-end"><?= (float) $it['quantity'] ?></td>
                <td class="text-end"><?= e(format_money($it['unit_price'], $sym)) ?></td>
                <td class="text-end"><?= e(format_money($it['discount_amount'], $sym)) ?></td>
                <td class="text-end"><?= e(format_money($it['tax_amount'], $sym)) ?></td>
                <td class="text-end fw-semibold"><?= e(format_money($it['line_total'], $sym)) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>

    <div class="row justify-content-between mb-4">
        <div class="col-6 small">
            <?php if (!empty($payments)): ?>
                <div class="fw-bold text-muted text-uppercase mb-2" style="font-size:0.72rem;">Payment Breakdown</div>
                <?php foreach ($payments as $p): ?>
                    <div class="d-flex justify-content-between py-1 border-bottom">
                        <span><?= e(strtoupper($p['payment_method'])) ?> <?= !empty($p['reference_number']) ? '(' . e($p['reference_number']) . ')' : '' ?></span>
                        <span class="fw-semibold"><?= e(format_money($p['amount'], $sym)) ?></span>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
        <div class="col-5 small">
            <?php if ((float) ($invoice['service_subtotal'] ?? 0) > 0): ?>
                <div class="d-flex justify-content-between py-1"><span>Service Subtotal</span><span><?= e(format_money($invoice['service_subtotal'], $sym)) ?></span></div>
            <?php endif; ?>
            <?php if ((float) ($invoice['product_subtotal'] ?? 0) > 0): ?>
                <div class="d-flex justify-content-between py-1"><span>Product Subtotal</span><span><?= e(format_money($invoice['product_subtotal'], $sym)) ?></span></div>
            <?php endif; ?>
            <div class="d-flex justify-content-between py-1 fw-semibold"><span>Gross Subtotal</span><span><?= e(format_money($invoice['subtotal'], $sym)) ?></span></div>
            <?php if ($totDisc > 0): ?>
                <div class="d-flex justify-content-between py-1"><span>Total Discounts</span><span>-<?= e(format_money($totDisc, $sym)) ?></span></div>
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
            <div class="d-flex justify-content-between py-2 border-top fw-bold fs-6"><span>Grand Total</span><span><?= e(format_money($invoice['total_amount'], $sym)) ?></span></div>
            <div class="d-flex justify-content-between py-1"><span>Paid</span><span><?= e(format_money($invoice['paid_amount'], $sym)) ?></span></div>
            <?php if ((float) $invoice['refunded_amount'] > 0): ?>
                <div class="d-flex justify-content-between py-1 text-danger"><span>Refunded</span><span>-<?= e(format_money($invoice['refunded_amount'], $sym)) ?></span></div>
            <?php endif; ?>
            <div class="d-flex justify-content-between py-1 fw-bold"><span>Balance Due</span><span><?= e(format_money($invoice['balance_due'], $sym)) ?></span></div>
        </div>
    </div>

    <div class="border-top pt-3 small text-muted text-center">
        <div class="fw-semibold text-dark"><?= e($brand['invoice_footer_note'] ?? 'Thank you for visiting!') ?></div>
        <div class="mt-1"><?= e($brand['invoice_terms'] ?? '') ?></div>
    </div>
<?php endif; ?>
