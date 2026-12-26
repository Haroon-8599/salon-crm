<?php $sym = $brand['currency_symbol'] ?? '₹'; ?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4 no-print">
    <div>
        <h1 class="h4 fw-bold mb-1">Sales Reports &amp; Business Analytics</h1>
        <p class="text-muted small mb-0"><?= e(format_date($startDate)) ?> to <?= e(format_date($endDate)) ?></p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <form method="get" class="d-flex flex-wrap gap-2">
            <select name="range" class="form-select form-select-sm" style="width:auto;">
                <option value="today" <?= $preset === 'today' ? 'selected' : '' ?>>Today</option>
                <option value="last_7_days" <?= $preset === 'last_7_days' ? 'selected' : '' ?>>Last 7 Days</option>
                <option value="current_month" <?= $preset === 'current_month' ? 'selected' : '' ?>>Current Month</option>
                <option value="previous_month" <?= $preset === 'previous_month' ? 'selected' : '' ?>>Previous Month</option>
                <option value="custom" <?= $preset === 'custom' ? 'selected' : '' ?>>Custom</option>
            </select>
            <input type="date" name="start_date" value="<?= e($startDate) ?>" class="form-control form-control-sm" style="width:auto;">
            <input type="date" name="end_date" value="<?= e($endDate) ?>" class="form-control form-control-sm" style="width:auto;">
            <button type="submit" class="btn btn-sm btn-primary">Generate</button>
        </form>
        <a href="<?= e(base_url('/admin/reports?range=' . $preset . '&start_date=' . $startDate . '&end_date=' . $endDate . '&export=csv')) ?>" class="btn btn-sm btn-outline-primary">Export CSV</a>
        <a href="<?= e(base_url('/admin/reports?range=' . $preset . '&start_date=' . $startDate . '&end_date=' . $endDate . '&print=1')) ?>" target="_blank" class="btn btn-sm btn-light border">Print Report</a>
    </div>
</div>

<!-- Financial P&L Distinction (Gross vs Discounts vs Taxes vs Refunds vs Net Revenue vs Estimated Profit) -->
<div class="row g-3 mb-4">
    <div class="col-6 col-lg-3">
        <div class="kpi-card">
            <div><div class="kpi-label">Gross Sales</div><div class="kpi-value"><?= e(format_money($financial['gross_sales'] ?? 0, $sym)) ?></div><div class="kpi-sub"><?= (int) ($financial['invoice_count'] ?? 0) ?> invoices</div></div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="kpi-card">
            <div><div class="kpi-label">Discounts &amp; Refunds</div><div class="kpi-value text-danger">-<?= e(format_money((float) ($financial['total_discounts'] ?? 0) + (float) ($financial['total_refunds'] ?? 0), $sym)) ?></div><div class="kpi-sub">Taxes collected: <?= e(format_money($financial['total_taxes'] ?? 0, $sym)) ?></div></div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="kpi-card">
            <div><div class="kpi-label">Net Revenue (Ex-Tax)</div><div class="kpi-value text-brand-primary"><?= e(format_money($financial['net_revenue_ex_tax'] ?? 0, $sym)) ?></div><div class="kpi-sub">Collected: <?= e(format_money($financial['net_collected'] ?? 0, $sym)) ?></div></div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="kpi-card">
            <div><div class="kpi-label">Estimated Profit</div><div class="kpi-value <?= ($financial['estimated_profit'] ?? 0) >= 0 ? 'text-success' : 'text-danger' ?>"><?= e(format_money($financial['estimated_profit'] ?? 0, $sym)) ?></div><div class="kpi-sub">After recorded costs: <?= e(format_money($financial['total_recorded_costs'] ?? 0, $sym)) ?></div></div>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-6">
        <div class="card-saas p-3 h-100">
            <h2 class="h6 fw-bold mb-3">Service-Wise Revenue</h2>
            <table class="table table-saas">
                <thead><tr><th>Service</th><th>Qty</th><th class="text-end">Revenue</th></tr></thead>
                <tbody>
                <?php foreach ($serviceRevenue as $sr): ?>
                    <tr><td class="small fw-semibold"><?= e($sr['item_name']) ?></td><td class="small"><?= (float) $sr['qty_sold'] ?></td><td class="text-end fw-semibold small"><?= e(format_money($sr['revenue'], $sym)) ?></td></tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card-saas p-3 h-100">
            <h2 class="h6 fw-bold mb-3">Staff-Wise Revenue &amp; Commissions</h2>
            <table class="table table-saas">
                <thead><tr><th>Stylist</th><th>Bills</th><th>Revenue</th><th class="text-end">Commission</th></tr></thead>
                <tbody>
                <?php foreach ($staffRevenue as $st): ?>
                    <tr><td class="small fw-semibold"><?= e($st['full_name']) ?></td><td class="small"><?= (int) $st['bills'] ?></td><td class="small fw-semibold"><?= e(format_money($st['revenue'], $sym)) ?></td><td class="text-end small text-brand-primary"><?= e(format_money($st['commission'], $sym)) ?></td></tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card-saas p-3 h-100">
            <h2 class="h6 fw-bold mb-3">Retail Product Sales &amp; Consumable Cost</h2>
            <table class="table table-saas mb-3">
                <thead><tr><th>Product Sold</th><th>Qty</th><th class="text-end">Revenue</th></tr></thead>
                <tbody>
                <?php foreach ($productSales as $ps): ?>
                    <tr><td class="small fw-semibold"><?= e($ps['item_name']) ?></td><td class="small"><?= (float) $ps['qty_sold'] ?></td><td class="text-end small fw-semibold"><?= e(format_money($ps['revenue'], $sym)) ?></td></tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <h3 class="h6 fw-bold mb-2 pt-2 border-top">Service Inventory Consumption</h3>
            <table class="table table-saas">
                <thead><tr><th>Consumable</th><th>Used</th><th class="text-end">Cost Value</th></tr></thead>
                <tbody>
                <?php foreach ($consumption as $c): ?>
                    <tr><td class="small"><?= e($c['name']) ?></td><td class="small"><?= (float) $c['qty_consumed'] ?> <?= e($c['measurement_unit']) ?></td><td class="text-end small"><?= e(format_money($c['cost_value'], $sym)) ?></td></tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card-saas p-3 h-100">
            <h2 class="h6 fw-bold mb-3">Top Customer Spending &amp; Payment Methods</h2>
            <table class="table table-saas mb-3">
                <thead><tr><th>Customer</th><th>Segment</th><th>Bills</th><th class="text-end">Spent</th></tr></thead>
                <tbody>
                <?php foreach (array_slice($customerSpending, 0, 8) as $cs): ?>
                    <tr><td class="small fw-semibold"><?= e($cs['full_name']) ?></td><td><span class="badge bg-light text-dark border"><?= e(strtoupper($cs['segment'])) ?></span></td><td class="small"><?= (int) $cs['invoices_cnt'] ?></td><td class="text-end small fw-semibold"><?= e(format_money($cs['total_spent'], $sym)) ?></td></tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <h3 class="h6 fw-bold mb-2 pt-2 border-top">Payment Methods &amp; Expenses</h3>
            <div class="row g-2 small">
                <div class="col-6">
                    <?php foreach ($paymentMethods as $pm): ?>
                        <div class="d-flex justify-content-between py-1 border-bottom"><span><?= e(strtoupper($pm['payment_method'])) ?></span><strong><?= e(format_money($pm['total'], $sym)) ?></strong></div>
                    <?php endforeach; ?>
                </div>
                <div class="col-6">
                    <?php foreach ($expenses as $ex): ?>
                        <div class="d-flex justify-content-between py-1 border-bottom"><span><?= e($ex['category']) ?></span><strong class="text-danger"><?= e(format_money($ex['total'], $sym)) ?></strong></div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card-saas p-3">
            <h2 class="h6 fw-bold mb-2">Outstanding Dues (<?= count($outstanding) ?>)</h2>
            <table class="table table-saas">
                <thead><tr><th>Invoice</th><th>Customer</th><th class="text-end">Balance Due</th></tr></thead>
                <tbody>
                <?php if (empty($outstanding)): ?>
                    <tr><td colspan="3" class="text-muted small">No outstanding invoice balances.</td></tr>
                <?php else: foreach ($outstanding as $out): ?>
                    <tr><td class="small fw-semibold"><?= e($out['invoice_number']) ?></td><td class="small"><?= e($out['full_name']) ?> (<?= e($out['phone']) ?>)</td><td class="text-end small text-danger fw-bold"><?= e(format_money($out['balance_due'], $sym)) ?></td></tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card-saas p-3">
            <h2 class="h6 fw-bold mb-2">Appointment Cancellations &amp; No-Shows (<?= count($cancellations) ?>)</h2>
            <table class="table table-saas">
                <thead><tr><th>Ref</th><th>Date</th><th>Customer</th><th>Status</th></tr></thead>
                <tbody>
                <?php if (empty($cancellations)): ?>
                    <tr><td colspan="4" class="text-muted small">No cancellations or no-shows in this range.</td></tr>
                <?php else: foreach ($cancellations as $cn): ?>
                    <tr><td class="small fw-semibold"><?= e($cn['booking_ref']) ?></td><td class="small"><?= e(format_date($cn['appointment_date'])) ?></td><td class="small"><?= e($cn['customer_name']) ?></td><td><span class="badge rounded-pill <?= status_badge_class($cn['status']) ?>"><?= e($cn['status']) ?></span></td></tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
