<?php $sym = $brand['currency_symbol'] ?? '₹'; ?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h1 class="h4 fw-bold mb-1">Customer CRM Directory</h1>
        <p class="text-muted small mb-0"><?= (int) $total ?> customer records found</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <form method="post" action="<?= e(base_url('/admin/customers/recalculate-segments')) ?>">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn-sm btn-light border">Recalculate Segments</button>
        </form>
        <a href="<?= e(base_url('/admin/customers/export')) ?>" class="btn btn-sm btn-outline-primary">Export CSV</a>
        <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#newCustomerModal">+ New Customer</button>
    </div>
</div>

<!-- Filters -->
<div class="card-saas p-3 mb-3">
    <form method="get" class="row g-2 align-items-center">
        <div class="col-md-4">
            <input type="search" name="q" value="<?= e($q) ?>" class="form-control form-control-sm" placeholder="Search name, mobile, email or ID...">
        </div>
        <div class="col-6 col-md-2">
            <select name="segment" class="form-select form-select-sm">
                <option value="">All Segments</option>
                <option value="vip" <?= $segment === 'vip' ? 'selected' : '' ?>>VIP</option>
                <option value="regular" <?= $segment === 'regular' ? 'selected' : '' ?>>Regular</option>
                <option value="new" <?= $segment === 'new' ? 'selected' : '' ?>>New</option>
                <option value="inactive" <?= $segment === 'inactive' ? 'selected' : '' ?>>Inactive</option>
            </select>
        </div>
        <div class="col-6 col-md-2">
            <select name="status" class="form-select form-select-sm">
                <option value="active" <?= $status === 'active' ? 'selected' : '' ?>>Active</option>
                <option value="archived" <?= $status === 'archived' ? 'selected' : '' ?>>Archived</option>
                <option value="all" <?= $status === 'all' ? 'selected' : '' ?>>All</option>
            </select>
        </div>
        <div class="col-6 col-md-2">
            <select name="sort" class="form-select form-select-sm">
                <option value="recent" <?= $sort === 'recent' ? 'selected' : '' ?>>Recent Visit</option>
                <option value="spend_desc" <?= $sort === 'spend_desc' ? 'selected' : '' ?>>Highest Spend</option>
                <option value="visits_desc" <?= $sort === 'visits_desc' ? 'selected' : '' ?>>Most Visits</option>
                <option value="name_asc" <?= $sort === 'name_asc' ? 'selected' : '' ?>>Name A-Z</option>
            </select>
        </div>
        <div class="col-6 col-md-2 d-flex gap-2">
            <button type="submit" class="btn btn-sm btn-primary w-100">Filter</button>
        </div>
    </form>
</div>

<div class="card-saas overflow-hidden">
    <div class="table-responsive">
        <table class="table table-saas">
            <thead>
                <tr>
                    <th>Customer</th>
                    <th>Contact</th>
                    <th>Visits</th>
                    <th>Lifetime Spend</th>
                    <th>Last Visit</th>
                    <th>Membership</th>
                    <th>Segment</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($customers)): ?>
                <tr><td colspan="8" class="text-center py-4 text-muted">No customers matched your criteria.</td></tr>
            <?php else: ?>
                <?php foreach ($customers as $c):
                    $init = strtoupper(substr($c['full_name'], 0, 2));
                ?>
                <tr>
                    <td>
                        <div class="d-flex align-items-center gap-2">
                            <span class="avatar-circle"><?= e($init) ?></span>
                            <div>
                                <a href="<?= e(base_url('/admin/customers/' . $c['id'])) ?>" class="fw-semibold text-dark"><?= e($c['full_name']) ?></a>
                                <div class="text-muted" style="font-size:0.74rem;"><?= e($c['customer_code']) ?></div>
                            </div>
                        </div>
                    </td>
                    <td class="small">
                        <div><?= e($c['phone']) ?></div>
                        <div class="text-muted" style="font-size:0.74rem;"><?= e($c['email'] ?: '—') ?></div>
                    </td>
                    <td class="fw-semibold"><?= (int) $c['total_visits'] ?></td>
                    <td class="fw-semibold"><?= e(format_money($c['lifetime_spend'], $sym)) ?></td>
                    <td class="small text-muted"><?= e(format_date($c['last_visit_at'])) ?></td>
                    <td>
                        <?php if (!empty($c['active_membership'])): ?>
                            <span class="badge bg-pink-subtle text-pink"><?= e($c['active_membership']) ?></span>
                        <?php else: ?>
                            <span class="text-muted small">None</span>
                        <?php endif; ?>
                    </td>
                    <td><span class="badge rounded-pill <?= status_badge_class($c['segment']) ?>"><?= e(strtoupper($c['segment'])) ?></span></td>
                    <td>
                        <a href="<?= e(base_url('/admin/customers/' . $c['id'])) ?>" class="btn btn-xs btn-light border btn-sm py-1 px-2">Profile</a>
                    </td>
                </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?= \App\Core\View::partial('partials/pagination', ['page' => $page, 'totalPages' => $totalPages, 'baseUrl' => base_url('/admin/customers')]) ?>

<!-- New Customer Modal -->
<div class="modal fade" id="newCustomerModal" tabindex="-1">
    <div class="modal-dialog">
        <form method="post" action="<?= e(base_url('/admin/customers')) ?>" class="modal-content">
            <?= csrf_field() ?>
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Register New Customer</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Full Name *</label>
                    <input type="text" name="full_name" class="form-control" required>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Mobile Number *</label>
                        <input type="tel" name="phone" id="dupPhoneCheck" class="form-control" required>
                        <div id="dupPhoneNotice" class="small text-warning mt-1 d-none"></div>
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Email</label>
                        <input type="email" name="email" class="form-control">
                    </div>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Gender</label>
                        <select name="gender" class="form-select">
                            <option value="female">Female</option>
                            <option value="male">Male</option>
                            <option value="other">Other</option>
                            <option value="prefer_not_to_say">Prefer not to say</option>
                        </select>
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Preferred Stylist</label>
                        <select name="preferred_staff_id" class="form-select">
                            <option value="">No preference</option>
                            <?php foreach ($staffList as $st): ?>
                                <option value="<?= (int) $st['id'] ?>"><?= e($st['full_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Birthday</label>
                        <input type="date" name="date_of_birth" class="form-control">
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Anniversary</label>
                        <input type="date" name="anniversary_date" class="form-control">
                    </div>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Service Preferences</label>
                    <textarea name="service_preferences" rows="2" class="form-control" placeholder="e.g. Ammonia-free hair colour, gentle scalp massage"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary">Save Customer</button>
            </div>
        </form>
    </div>
</div>
