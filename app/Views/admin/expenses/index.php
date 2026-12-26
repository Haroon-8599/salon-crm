<?php $sym = $brand['currency_symbol'] ?? '₹'; ?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h4 fw-bold mb-1">Business Expenses</h1>
        <p class="text-muted small mb-0">Current month total: <strong><?= e(format_money($monthlyTotal, $sym)) ?></strong></p>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-4">
        <div class="card-saas p-4">
            <h2 class="h6 fw-bold mb-3">Record Expense</h2>
            <form method="post" action="<?= e(base_url('/admin/expenses')) ?>">
                <?= csrf_field() ?>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Category</label>
                    <select name="category" class="form-select form-select-sm">
                        <option>Rent &amp; Utilities</option>
                        <option>Supplies &amp; Consumables</option>
                        <option>Salaries &amp; Incentives</option>
                        <option>Marketing &amp; Ads</option>
                        <option>Maintenance</option>
                        <option>General</option>
                    </select>
                </div>
                <div class="mb-2"><label class="form-label small fw-semibold">Title *</label><input type="text" name="title" class="form-control form-control-sm" required></div>
                <div class="row g-2 mb-2">
                    <div class="col-6"><label class="form-label small fw-semibold">Amount *</label><input type="number" step="0.01" min="0.01" name="amount" class="form-control form-control-sm" required></div>
                    <div class="col-6"><label class="form-label small fw-semibold">Date</label><input type="date" name="expense_date" value="<?= date('Y-m-d') ?>" class="form-control form-control-sm"></div>
                </div>
                <div class="mb-2"><label class="form-label small fw-semibold">Payment Method</label><select name="payment_method" class="form-select form-select-sm"><option value="cash">Cash</option><option value="upi">UPI</option><option value="bank_transfer">Bank Transfer</option><option value="card">Card</option></select></div>
                <div class="mb-3"><label class="form-label small fw-semibold">Vendor / Notes</label><input type="text" name="vendor_name" class="form-control form-control-sm"></div>
                <button type="submit" class="btn btn-primary btn-sm w-100">Save Expense</button>
            </form>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card-saas overflow-hidden">
            <table class="table table-saas">
                <thead><tr><th>Date</th><th>Category</th><th>Title</th><th>Method</th><th class="text-end">Amount</th></tr></thead>
                <tbody>
                <?php foreach ($expenses as $ex): ?>
                    <tr>
                        <td class="small"><?= e(format_date($ex['expense_date'])) ?></td>
                        <td><span class="badge bg-light text-dark border"><?= e($ex['category']) ?></span></td>
                        <td class="small fw-semibold"><?= e($ex['title']) ?><div class="text-muted" style="font-size:0.72rem;"><?= e($ex['vendor_name'] ?? '') ?></div></td>
                        <td class="small"><?= e(strtoupper($ex['payment_method'])) ?></td>
                        <td class="text-end fw-bold text-danger"><?= e(format_money($ex['amount'], $sym)) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
