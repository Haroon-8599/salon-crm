<?php $sym = $brand['currency_symbol'] ?? '₹'; ?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h4 fw-bold mb-1">Commission Rules &amp; Settlements</h1>
        <p class="text-muted small mb-0">Configure employee, service &amp; product commission rules and settle payouts.</p>
    </div>
    <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#newRuleModal">+ Add Commission Rule</button>
</div>

<div class="row g-4 mb-4">
    <div class="col-lg-7">
        <div class="card-saas overflow-hidden">
            <div class="p-3 border-bottom fw-bold small">Pending Commission Balances</div>
            <table class="table table-saas">
                <thead><tr><th>Employee</th><th>Pending</th><th>Total Paid</th><th>Settle</th></tr></thead>
                <tbody>
                <?php foreach ($staffBalances as $sb): ?>
                    <tr>
                        <td><div class="fw-semibold small"><?= e($sb['full_name']) ?></div><div class="text-muted" style="font-size:0.72rem;"><?= e($sb['designation']) ?></div></td>
                        <td class="fw-bold text-warning-emphasis"><?= e(format_money($sb['unpaid_commission'], $sym)) ?></td>
                        <td class="small text-success"><?= e(format_money($sb['paid_commission'], $sym)) ?></td>
                        <td>
                            <?php if ((float) $sb['unpaid_commission'] > 0): ?>
                                <form method="post" action="<?= e(base_url('/admin/commissions/settle')) ?>" class="d-flex gap-1">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="staff_id" value="<?= (int) $sb['id'] ?>">
                                    <input type="number" step="0.01" name="incentive_bonus" class="form-control form-control-sm" style="width:80px;" placeholder="+Bonus">
                                    <button type="submit" class="btn btn-xs btn-success btn-sm py-0 px-2">Pay Now</button>
                                </form>
                            <?php else: ?>
                                <span class="text-muted small">Settled</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card-saas overflow-hidden">
            <div class="p-3 border-bottom fw-bold small">Active Commission Rules</div>
            <table class="table table-saas">
                <thead><tr><th>Scope</th><th>Type</th><th>Value</th></tr></thead>
                <tbody>
                <?php foreach ($rules as $r): ?>
                    <tr>
                        <td class="small">
                            <strong><?= e($r['staff_name'] ?: 'All Staff') ?></strong> &bull;
                            <?= e($r['service_name'] ?: ($r['product_name'] ?: 'All ' . ucfirst($r['item_type']) . 's')) ?>
                        </td>
                        <td class="small"><?= e(ucfirst($r['rule_type'])) ?></td>
                        <td class="fw-semibold small"><?= $r['rule_type'] === 'percentage' ? (float) $r['rule_value'] . '%' : format_money($r['rule_value'] ?? 0, $sym) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="card-saas overflow-hidden">
    <div class="p-3 border-bottom fw-bold small">Settlement History</div>
    <table class="table table-saas">
        <thead><tr><th>Settlement #</th><th>Employee</th><th>Period</th><th>Commission</th><th>Bonus</th><th>Net Paid</th><th>Date</th></tr></thead>
        <tbody>
        <?php foreach ($settlements as $st): ?>
            <tr>
                <td class="fw-semibold small"><?= e($st['settlement_number']) ?></td>
                <td class="small"><?= e($st['staff_name']) ?></td>
                <td class="small text-muted"><?= e(format_date($st['period_start'])) ?> – <?= e(format_date($st['period_end'])) ?></td>
                <td class="small"><?= e(format_money($st['total_commission'], $sym)) ?></td>
                <td class="small text-teal"><?= e(format_money($st['incentive_bonus'], $sym)) ?></td>
                <td class="fw-bold text-success"><?= e(format_money($st['net_payable'], $sym)) ?></td>
                <td class="small text-muted"><?= e(format_date($st['paid_at'])) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<div class="modal fade" id="newRuleModal" tabindex="-1">
    <div class="modal-dialog">
        <form method="post" action="<?= e(base_url('/admin/commissions/rules')) ?>" class="modal-content">
            <?= csrf_field() ?>
            <div class="modal-header"><h5 class="modal-title fw-bold">Add Commission Rule</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body row g-2">
                <div class="col-6"><label class="form-label small fw-semibold">Staff (Optional)</label><select name="staff_id" class="form-select"><option value="">All Staff</option><?php foreach ($staff as $s): ?><option value="<?= (int) $s['id'] ?>"><?= e($s['full_name']) ?></option><?php endforeach; ?></select></div>
                <div class="col-6"><label class="form-label small fw-semibold">Applies To</label><select name="item_type" class="form-select"><option value="service">Services</option><option value="product">Retail Products</option></select></div>
                <div class="col-6"><label class="form-label small fw-semibold">Specific Service</label><select name="service_id" class="form-select"><option value="">All Services</option><?php foreach ($services as $sr): ?><option value="<?= (int) $sr['id'] ?>"><?= e($sr['name']) ?></option><?php endforeach; ?></select></div>
                <div class="col-6"><label class="form-label small fw-semibold">Specific Product</label><select name="product_id" class="form-select"><option value="">All Products</option><?php foreach ($products as $pr): ?><option value="<?= (int) $pr['id'] ?>"><?= e($pr['name']) ?></option><?php endforeach; ?></select></div>
                <div class="col-6"><label class="form-label small fw-semibold">Rule Type</label><select name="rule_type" class="form-select"><option value="percentage">Percentage (%)</option><option value="fixed">Fixed Amount</option></select></div>
                <div class="col-6"><label class="form-label small fw-semibold">Value *</label><input type="number" step="0.01" min="0.01" name="rule_value" class="form-control" required></div>
                <div class="col-12 mt-2"><div class="form-check"><input class="form-check-input" type="checkbox" name="apply_after_discount" value="1" checked><label class="form-check-label small">Calculate commission after discounts</label></div></div>
            </div>
            <div class="modal-footer"><button type="submit" class="btn btn-primary btn-sm">Save Rule</button></div>
        </form>
    </div>
</div>
