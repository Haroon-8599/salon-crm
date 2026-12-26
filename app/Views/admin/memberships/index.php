<?php $sym = $brand['currency_symbol'] ?? '₹'; ?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h1 class="h4 fw-bold mb-1">Memberships &amp; Loyalty Program</h1>
        <p class="text-muted small mb-0">Manage Silver, Gold &amp; Platinum plans, customer subscriptions and points ledger.</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <button class="btn btn-sm btn-light border" data-bs-toggle="modal" data-bs-target="#loyaltyModal">Bonus / Adjust Points</button>
        <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#assignMemModal">Sell / Activate Membership</button>
        <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#newPlanModal">+ Create Plan</button>
    </div>
</div>

<!-- Visual Membership Cards -->
<div class="row g-3 mb-4">
    <?php foreach ($plans as $pl): ?>
    <div class="col-md-4">
        <div class="membership-card">
            <div class="membership-card-top" style="background: <?= e($pl['accent_color'] ?: '#6D28D9') ?>;">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="badge bg-white text-dark fw-bold"><?= e($pl['tier_badge']) ?></span>
                    <span class="small opacity-75"><?= (int) $pl['validity_days'] ?> Days</span>
                </div>
                <h2 class="h5 fw-bold mb-1"><?= e($pl['name']) ?></h2>
                <div class="h3 fw-bold mb-0"><?= e(format_money($pl['price'], $sym)) ?></div>
            </div>
            <div class="p-3 d-flex flex-column flex-grow-1 small">
                <p class="text-muted mb-3"><?= e($pl['description'] ?? '') ?></p>
                <ul class="list-unstyled d-flex flex-column gap-1 mb-3">
                    <li>&bull; <strong><?= (float) $pl['service_discount_percent'] ?>% off</strong> on salon services</li>
                    <li>&bull; <strong><?= (float) $pl['product_discount_percent'] ?>% off</strong> on retail products</li>
                    <li>&bull; <strong><?= (int) $pl['complimentary_sessions'] ?></strong> complimentary sessions included</li>
                </ul>
                <div class="mt-auto pt-2 border-top d-flex justify-content-between text-muted">
                    <span><?= (int) $pl['active_subscribers'] ?> active members</span>
                    <span><?= (int) $pl['is_active'] ? 'Active' : 'Inactive' ?></span>
                </div>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<div class="row g-3">
    <div class="col-lg-7">
        <div class="card-saas overflow-hidden">
            <div class="p-3 border-bottom fw-bold small">Customer Subscriptions &amp; Expiry Tracking</div>
            <div class="table-responsive">
                <table class="table table-saas">
                    <thead><tr><th>Code</th><th>Customer</th><th>Plan</th><th>Valid Until</th><th>Sessions Left</th><th>Status</th></tr></thead>
                    <tbody>
                    <?php foreach ($subscriptions as $sub): ?>
                        <tr>
                            <td class="small fw-semibold"><?= e($sub['membership_code']) ?></td>
                            <td class="small"><?= e($sub['customer_name']) ?></td>
                            <td class="small fw-semibold"><?= e($sub['plan_name']) ?></td>
                            <td class="small"><?= e(format_date($sub['end_date'])) ?></td>
                            <td class="small"><?= (int) $sub['remaining_sessions'] ?></td>
                            <td><span class="badge rounded-pill <?= status_badge_class($sub['status']) ?>"><?= e(ucfirst($sub['status'])) ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card-saas overflow-hidden">
            <div class="p-3 border-bottom fw-bold small">Loyalty Transaction Ledger</div>
            <div class="table-responsive">
                <table class="table table-saas">
                    <thead><tr><th>Customer</th><th>Type</th><th>Points</th><th>Balance</th></tr></thead>
                    <tbody>
                    <?php foreach ($loyaltyLogs as $ll): ?>
                        <tr>
                            <td class="small fw-semibold"><?= e($ll['customer_name']) ?><div class="text-muted" style="font-size:0.72rem;"><?= e($ll['description']) ?></div></td>
                            <td><span class="badge bg-light text-dark border"><?= e($ll['transaction_type']) ?></span></td>
                            <td class="fw-bold <?= $ll['points'] >= 0 ? 'text-success' : 'text-danger' ?>"><?= $ll['points'] >= 0 ? '+' : '' ?><?= (int) $ll['points'] ?></td>
                            <td class="small"><?= (int) $ll['balance_after'] ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Modals -->
<div class="modal fade" id="assignMemModal" tabindex="-1">
    <div class="modal-dialog">
        <form method="post" action="<?= e(base_url('/admin/memberships/assign')) ?>" class="modal-content">
            <?= csrf_field() ?>
            <div class="modal-header"><h5 class="modal-title fw-bold">Sell / Activate Membership</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="mb-3"><label class="form-label small fw-semibold">Customer *</label><select name="customer_id" class="form-select" required><?php foreach ($customers as $c): ?><option value="<?= (int) $c['id'] ?>"><?= e($c['full_name']) ?> (<?= e($c['phone']) ?>)</option><?php endforeach; ?></select></div>
                <div class="mb-2"><label class="form-label small fw-semibold">Membership Plan *</label><select name="plan_id" class="form-select" required><?php foreach ($plans as $p): ?><option value="<?= (int) $p['id'] ?>"><?= e($p['name']) ?> — <?= e(format_money($p['price'], $sym)) ?></option><?php endforeach; ?></select></div>
            </div>
            <div class="modal-footer"><button type="submit" class="btn btn-primary">Activate &amp; Bill</button></div>
        </form>
    </div>
</div>

<div class="modal fade" id="newPlanModal" tabindex="-1">
    <div class="modal-dialog">
        <form method="post" action="<?= e(base_url('/admin/memberships/plans')) ?>" class="modal-content">
            <?= csrf_field() ?>
            <div class="modal-header"><h5 class="modal-title fw-bold">Create Membership Plan</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body row g-2">
                <div class="col-8"><label class="form-label small fw-semibold">Plan Name *</label><input type="text" name="name" class="form-control" required></div>
                <div class="col-4"><label class="form-label small fw-semibold">Tier Badge</label><input type="text" name="tier_badge" value="VIP" class="form-control"></div>
                <div class="col-4"><label class="form-label small fw-semibold">Price *</label><input type="number" step="0.01" name="price" class="form-control" required></div>
                <div class="col-4"><label class="form-label small fw-semibold">Validity (Days)</label><input type="number" name="validity_days" value="180" class="form-control"></div>
                <div class="col-4"><label class="form-label small fw-semibold">Card Color</label><input type="color" name="accent_color" value="#6D28D9" class="form-control form-control-color w-100"></div>
                <div class="col-4"><label class="form-label small fw-semibold">Service Disc %</label><input type="number" step="0.01" name="service_discount_percent" value="15" class="form-control"></div>
                <div class="col-4"><label class="form-label small fw-semibold">Product Disc %</label><input type="number" step="0.01" name="product_discount_percent" value="10" class="form-control"></div>
                <div class="col-4"><label class="form-label small fw-semibold">Free Sessions</label><input type="number" name="complimentary_sessions" value="2" class="form-control"></div>
                <div class="col-12"><label class="form-label small fw-semibold">Description</label><textarea name="description" rows="2" class="form-control"></textarea></div>
            </div>
            <div class="modal-footer"><button type="submit" class="btn btn-primary">Save Plan</button></div>
        </form>
    </div>
</div>

<div class="modal fade" id="loyaltyModal" tabindex="-1">
    <div class="modal-dialog modal-sm">
        <form method="post" action="<?= e(base_url('/admin/memberships/loyalty')) ?>" class="modal-content">
            <?= csrf_field() ?>
            <div class="modal-header"><h5 class="modal-title fw-bold">Loyalty Adjustment</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="mb-2"><label class="form-label small fw-semibold">Customer</label><select name="customer_id" class="form-select" required><?php foreach ($customers as $c): ?><option value="<?= (int) $c['id'] ?>"><?= e($c['full_name']) ?> (<?= (int) $c['loyalty_points'] ?> pts)</option><?php endforeach; ?></select></div>
                <div class="mb-2"><label class="form-label small fw-semibold">Type</label><select name="transaction_type" class="form-select"><option value="referral_bonus">Referral Bonus</option><option value="adjustment">Manual Adjustment</option></select></div>
                <div class="mb-2"><label class="form-label small fw-semibold">Points (+/-)</label><input type="number" name="points" value="100" class="form-control" required></div>
                <div><label class="form-label small fw-semibold">Description</label><input type="text" name="description" value="Referral reward bonus" class="form-control" required></div>
            </div>
            <div class="modal-footer"><button type="submit" class="btn btn-primary btn-sm">Update Points</button></div>
        </form>
    </div>
</div>
