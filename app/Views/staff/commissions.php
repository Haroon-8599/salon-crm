<?php $sym = $brand['currency_symbol'] ?? '₹'; ?>
<div class="mb-4">
    <h1 class="h4 fw-bold mb-1">My Commission Dashboard</h1>
    <p class="text-muted small mb-0">Track your completed services, revenue generated, pending and settled commissions.</p>
</div>

<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <div class="kpi-card">
            <div><div class="kpi-label">Services Completed</div><div class="kpi-value"><?= (int) ($stats['month_services'] ?? 0) ?></div><div class="kpi-sub">Today: <?= (int) ($stats['today_services'] ?? 0) ?> &bull; Week: <?= (int) ($stats['week_services'] ?? 0) ?></div></div>
            <div class="kpi-icon bg-brand-soft text-brand-primary"><i data-lucide="scissors"></i></div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="kpi-card">
            <div><div class="kpi-label">Revenue Generated</div><div class="kpi-value"><?= e(format_money($stats['revenue_generated'] ?? 0, $sym)) ?></div></div>
            <div class="kpi-icon bg-teal-soft text-teal"><i data-lucide="trending-up"></i></div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="kpi-card">
            <div><div class="kpi-label">Pending Commission</div><div class="kpi-value text-warning-emphasis"><?= e(format_money($stats['pending_commission'] ?? 0, $sym)) ?></div></div>
            <div class="kpi-icon bg-warning-subtle text-warning-emphasis"><i data-lucide="clock"></i></div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="kpi-card">
            <div><div class="kpi-label">Paid &amp; Incentives</div><div class="kpi-value text-success"><?= e(format_money($stats['paid_commission'] ?? 0, $sym)) ?></div><div class="kpi-sub">Incentives: <?= e(format_money($stats['total_incentives'] ?? 0, $sym)) ?></div></div>
            <div class="kpi-icon bg-success-subtle text-success"><i data-lucide="badge-percent"></i></div>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-8">
        <div class="card-saas overflow-hidden">
            <div class="p-3 border-bottom fw-bold small">Commission Ledger</div>
            <div class="table-responsive">
                <table class="table table-saas">
                    <thead><tr><th>Date</th><th>Invoice</th><th>Service / Product</th><th>Base</th><th>Rule</th><th>Earned</th><th>Status</th></tr></thead>
                    <tbody>
                    <?php if (empty($history)): ?>
                        <tr><td colspan="7" class="text-center py-4 text-muted">No commission transactions yet.</td></tr>
                    <?php else: foreach ($history as $h): ?>
                        <tr>
                            <td class="small"><?= e(format_date($h['earned_at'])) ?></td>
                            <td class="small fw-semibold"><?= e($h['invoice_number']) ?></td>
                            <td class="small"><?= e($h['item_name']) ?></td>
                            <td class="small"><?= e(format_money($h['base_amount'], $sym)) ?></td>
                            <td class="small text-muted"><?= $h['rule_type'] === 'percentage' ? (float) $h['rule_rate'] . '%' : format_money($h['rule_rate'], $sym) ?></td>
                            <td class="fw-semibold"><?= e(format_money($h['commission_amount'], $sym)) ?></td>
                            <td><span class="badge rounded-pill <?= status_badge_class($h['status']) ?>"><?= e(ucfirst($h['status'])) ?></span></td>
                        </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card-saas p-3">
            <h2 class="h6 fw-bold mb-3">Settlement Payouts</h2>
            <?php if (empty($settlements)): ?>
                <div class="text-muted small">No settlements processed yet.</div>
            <?php else: foreach ($settlements as $st): ?>
                <div class="border rounded-3 p-3 mb-2 small">
                    <div class="d-flex justify-content-between fw-bold">
                        <span><?= e($st['settlement_number']) ?></span>
                        <span class="text-success"><?= e(format_money($st['net_payable'], $sym)) ?></span>
                    </div>
                    <div class="text-muted"><?= e(format_date($st['period_start'])) ?> – <?= e(format_date($st['period_end'])) ?></div>
                    <span class="badge rounded-pill <?= status_badge_class($st['status']) ?> mt-1"><?= e(ucfirst($st['status'])) ?></span>
                </div>
            <?php endforeach; endif; ?>
        </div>
    </div>
</div>
