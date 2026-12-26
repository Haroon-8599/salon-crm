<?php $sym = $brand['currency_symbol'] ?? '₹'; ?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h1 class="h4 fw-bold mb-1">Invoices &amp; Daily Cash Reconciliation</h1>
        <p class="text-muted small mb-0">Manage billing records, outstanding dues, refunds and daily cash drawer.</p>
    </div>
    <a href="<?= e(base_url('/receptionist/pos')) ?>" class="btn btn-sm btn-primary">+ New POS Invoice</a>
</div>

<!-- Daily Cash Reconciliation Card -->
<div class="card-saas p-3 mb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-2">
        <h2 class="h6 fw-bold mb-0">Today's Cash Reconciliation (<?= e(format_date(date('Y-m-d'))) ?>)</h2>
        <?php if ($reconciliation): ?>
            <span class="badge bg-success-subtle text-success">Reconciled (Variance: <?= e(format_money($reconciliation['variance'], $sym)) ?>)</span>
        <?php endif; ?>
    </div>
    <form method="post" action="<?= e(base_url('/receptionist/cash-reconciliation')) ?>" class="row g-2 align-items-end">
        <?= csrf_field() ?>
        <div class="col-6 col-md-2">
            <label class="form-label small text-muted mb-1">Opening Cash</label>
            <input type="number" step="0.01" name="opening_cash" value="<?= e($reconciliation['opening_cash'] ?? '2000.00') ?>" class="form-control form-control-sm" required>
        </div>
        <div class="col-6 col-md-2">
            <div class="small text-muted">Cash Sales (+)</div>
            <div class="fw-bold text-success"><?= e(format_money($cashSales, $sym)) ?></div>
        </div>
        <div class="col-6 col-md-2">
            <div class="small text-muted">Cash Refunds (-)</div>
            <div class="fw-bold text-danger"><?= e(format_money($cashRefunds, $sym)) ?></div>
        </div>
        <div class="col-6 col-md-2">
            <div class="small text-muted">Cash Expenses (-)</div>
            <div class="fw-bold text-warning-emphasis"><?= e(format_money($cashExpenses, $sym)) ?></div>
        </div>
        <div class="col-6 col-md-2">
            <label class="form-label small text-muted mb-1">Actual Counted</label>
            <input type="number" step="0.01" name="actual_counted_cash" value="<?= e($reconciliation['actual_counted_cash'] ?? ($cashSales - $cashRefunds - $cashExpenses + 2000)) ?>" class="form-control form-control-sm" required>
        </div>
        <div class="col-6 col-md-2">
            <button type="submit" class="btn btn-sm btn-outline-primary w-100">Save Drawer</button>
        </div>
    </form>
</div>

<!-- Filter -->
<div class="card-saas p-3 mb-3">
    <form method="get" class="row g-2">
        <div class="col-md-5"><input type="search" name="q" value="<?= e($q) ?>" class="form-control form-control-sm" placeholder="Search invoice #, customer name or phone..."></div>
        <div class="col-md-3">
            <select name="status" class="form-select form-select-sm">
                <option value="">All Payment Statuses</option>
                <option value="paid" <?= $status === 'paid' ? 'selected' : '' ?>>Paid</option>
                <option value="unpaid" <?= $status === 'unpaid' ? 'selected' : '' ?>>Unpaid / Partial</option>
                <option value="refunded" <?= $status === 'refunded' ? 'selected' : '' ?>>Refunded</option>
            </select>
        </div>
        <div class="col-md-2"><button type="submit" class="btn btn-sm btn-primary w-100">Filter</button></div>
    </form>
</div>

<div class="card-saas overflow-hidden">
    <div class="table-responsive">
        <table class="table table-saas">
            <thead><tr><th>Invoice #</th><th>Date</th><th>Customer</th><th>Total</th><th>Paid</th><th>Balance</th><th>Status</th><th>Action</th></tr></thead>
            <tbody>
            <?php foreach ($invoices as $inv): ?>
                <tr>
                    <td class="fw-semibold"><a href="<?= e(base_url('/receptionist/invoices/' . $inv['id'])) ?>"><?= e($inv['invoice_number']) ?></a></td>
                    <td class="small"><?= e(format_date($inv['invoice_date'], 'd M Y, h:i A')) ?></td>
                    <td class="small"><?= e($inv['customer_name']) ?><div class="text-muted" style="font-size:0.72rem;"><?= e($inv['customer_phone']) ?></div></td>
                    <td class="fw-semibold"><?= e(format_money($inv['total_amount'], $sym)) ?></td>
                    <td class="small text-success"><?= e(format_money($inv['paid_amount'], $sym)) ?></td>
                    <td class="small <?= (float) $inv['balance_due'] > 0 ? 'text-danger fw-bold' : '' ?>"><?= e(format_money($inv['balance_due'], $sym)) ?></td>
                    <td><span class="badge rounded-pill <?= status_badge_class($inv['payment_status']) ?>"><?= e(ucwords(str_replace('_', ' ', $inv['payment_status']))) ?></span></td>
                    <td>
                        <a href="<?= e(base_url('/receptionist/invoices/' . $inv['id'])) ?>" class="btn btn-xs btn-light border btn-sm py-0 px-2">View</a>
                        <a href="<?= e(base_url('/receptionist/invoices/' . $inv['id'] . '?print=1')) ?>" target="_blank" class="btn btn-xs btn-outline-primary btn-sm py-0 px-2">Print</a>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
