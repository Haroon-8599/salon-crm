<?php $sym = $brand['currency_symbol'] ?? '₹'; ?>
<div class="row g-4">
    <div class="col-lg-4">
        <div class="card-saas p-4">
            <h1 class="h5 fw-bold mb-1">Quick Customer Registration</h1>
            <p class="text-muted small mb-3">Fast front-desk onboarding synced directly with owner CRM.</p>
            <form method="post" action="<?= e(base_url('/receptionist/customers')) ?>">
                <?= csrf_field() ?>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Full Name *</label>
                    <input type="text" name="full_name" class="form-control" required autofocus>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Mobile Number *</label>
                    <input type="tel" name="phone" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Email (Optional)</label>
                    <input type="email" name="email" class="form-control">
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Preferences / Notes (Optional)</label>
                    <input type="text" name="service_preferences" class="form-control" placeholder="e.g. Prefers warm water wash">
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Next Step</label>
                    <select name="after_action" class="form-select form-select-sm">
                        <option value="stay">Save &amp; Stay on Desk</option>
                        <option value="pos">Save &amp; Open POS Billing</option>
                        <option value="queue">Save &amp; Add to Walk-in Queue</option>
                    </select>
                </div>
                <button type="submit" class="btn btn-primary w-100">Register Customer</button>
            </form>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card-saas p-3 mb-3">
            <form method="get" class="d-flex gap-2">
                <input type="search" name="q" value="<?= e($q) ?>" class="form-control form-control-sm" placeholder="Search customer by name, mobile or ID...">
                <button type="submit" class="btn btn-sm btn-primary px-3">Search</button>
            </form>
        </div>

        <div class="card-saas overflow-hidden">
            <div class="table-responsive">
                <table class="table table-saas">
                    <thead><tr><th>Customer</th><th>Mobile</th><th>Membership</th><th>Points</th><th>Quick Actions</th></tr></thead>
                    <tbody>
                    <?php foreach ($customers as $c): ?>
                        <tr>
                            <td>
                                <div class="fw-semibold"><?= e($c['full_name']) ?></div>
                                <div class="text-muted" style="font-size:0.74rem;"><?= e($c['customer_code']) ?> &bull; <?= (int) $c['total_visits'] ?> visits</div>
                            </td>
                            <td class="small"><?= e($c['phone']) ?></td>
                            <td>
                                <?php if (!empty($c['active_membership'])): ?>
                                    <span class="badge bg-pink-subtle text-pink"><?= e($c['active_membership']) ?></span>
                                <?php else: ?>
                                    <span class="text-muted small">None</span>
                                <?php endif; ?>
                            </td>
                            <td class="fw-semibold small"><?= (int) $c['loyalty_points'] ?> pts</td>
                            <td>
                                <div class="d-flex flex-wrap gap-1">
                                    <a href="<?= e(base_url('/receptionist/pos?customer_id=' . $c['id'])) ?>" class="btn btn-xs btn-primary btn-sm py-0 px-2">POS Bill</a>
                                    <a href="<?= e(base_url('/receptionist/calendar')) ?>" class="btn btn-xs btn-outline-primary btn-sm py-0 px-2">Book</a>
                                    <a href="<?= e(base_url('/receptionist/queue')) ?>" class="btn btn-xs btn-light border btn-sm py-0 px-2">Queue</a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
