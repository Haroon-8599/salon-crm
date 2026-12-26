<?php $sym = $brand['currency_symbol'] ?? '₹'; ?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h1 class="h4 fw-bold mb-1">Staff, Attendance &amp; Leaves</h1>
        <p class="text-muted small mb-0">Manage stylist profiles, shifts, check-ins, and performance.</p>
    </div>
    <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#newStaffModal">+ Add Staff Member</button>
</div>

<!-- Staff Grid -->
<div class="row g-3 mb-4">
    <?php foreach ($staff as $st): ?>
    <div class="col-md-6 col-xl-4">
        <div class="card-saas p-3 h-100 d-flex flex-column">
            <div class="d-flex align-items-start gap-3 mb-3">
                <img src="<?= e(media_url($st['photo_path'], 'images/staff/default-staff.webp')) ?>" alt="<?= e($st['full_name']) ?>" class="rounded-circle object-fit-cover border" width="56" height="56">
                <div class="flex-grow-1 min-w-0">
                    <div class="d-flex justify-content-between align-items-start gap-1">
                        <a href="<?= e(base_url('/admin/staff/' . $st['id'])) ?>" class="fw-bold text-dark text-truncate"><?= e($st['full_name']) ?></a>
                        <span class="badge rounded-pill <?= status_badge_class($st['availability_status']) ?>"><?= e(ucwords(str_replace('_', ' ', $st['availability_status']))) ?></span>
                    </div>
                    <div class="small text-muted"><?= e($st['designation']) ?> &bull; <?= e(ucfirst($st['experience_tier'])) ?></div>
                    <div class="small text-secondary"><?= e($st['employee_code']) ?> &bull; <?= e($st['phone']) ?></div>
                </div>
            </div>

            <div class="row g-2 text-center bg-light rounded-3 p-2 mb-3 small">
                <div class="col-4">
                    <div class="text-muted" style="font-size:0.7rem;">Completed</div>
                    <div class="fw-bold"><?= (int) $st['completed_appts'] ?></div>
                </div>
                <div class="col-4">
                    <div class="text-muted" style="font-size:0.7rem;">Commission</div>
                    <div class="fw-bold"><?= e(format_money($st['total_commission'], $sym)) ?></div>
                </div>
                <div class="col-4">
                    <div class="text-muted" style="font-size:0.7rem;">Today</div>
                    <div class="fw-bold"><?= e(ucfirst($st['today_attendance'] ?? 'Not In')) ?></div>
                </div>
            </div>

            <div class="d-flex flex-wrap gap-2 mt-auto">
                <form method="post" action="<?= e(base_url('/admin/staff/attendance')) ?>" class="d-inline">
                    <?= csrf_field() ?>
                    <input type="hidden" name="staff_id" value="<?= (int) $st['id'] ?>">
                    <input type="hidden" name="action" value="<?= empty($st['today_check_in']) ? 'check_in' : 'check_out' ?>">
                    <button type="submit" class="btn btn-xs btn-sm <?= empty($st['today_check_in']) ? 'btn-outline-success' : 'btn-outline-secondary' ?>">
                        <?= empty($st['today_check_in']) ? 'Check In' : 'Check Out' ?>
                    </button>
                </form>
                <a href="<?= e(base_url('/admin/staff/' . $st['id'])) ?>" class="btn btn-sm btn-light border ms-auto">Manage &amp; Stats</a>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<!-- Leave Requests -->
<div class="card-saas p-3">
    <h2 class="h6 fw-bold mb-3">Leave Requests</h2>
    <div class="table-responsive">
        <table class="table table-saas">
            <thead><tr><th>Employee</th><th>Dates</th><th>Type</th><th>Reason</th><th>Status</th><th>Action</th></tr></thead>
            <tbody>
            <?php if (empty($leaves)): ?>
                <tr><td colspan="6" class="text-center text-muted py-3">No leave requests recorded.</td></tr>
            <?php else: foreach ($leaves as $lv): ?>
                <tr>
                    <td class="fw-semibold"><?= e($lv['staff_name']) ?></td>
                    <td class="small"><?= e(format_date($lv['start_date'])) ?> – <?= e(format_date($lv['end_date'])) ?></td>
                    <td class="small"><?= e(ucfirst($lv['leave_type'])) ?></td>
                    <td class="small text-muted"><?= e($lv['reason'] ?: '—') ?></td>
                    <td><span class="badge rounded-pill <?= status_badge_class($lv['status']) ?>"><?= e(ucfirst($lv['status'])) ?></span></td>
                    <td>
                        <?php if ($lv['status'] === 'pending'): ?>
                            <form method="post" action="<?= e(base_url('/admin/staff/leaves/' . $lv['id'] . '/decide')) ?>" class="d-inline-flex gap-1">
                                <?= csrf_field() ?>
                                <button name="decision" value="approved" class="btn btn-xs btn-success btn-sm py-0 px-2">Approve</button>
                                <button name="decision" value="rejected" class="btn btn-xs btn-outline-danger btn-sm py-0 px-2">Reject</button>
                            </form>
                        <?php else: ?>
                            <span class="text-muted small">Reviewed</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Add Staff Modal -->
<div class="modal fade" id="newStaffModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <form method="post" action="<?= e(base_url('/admin/staff')) ?>" enctype="multipart/form-data" class="modal-content">
            <?= csrf_field() ?>
            <div class="modal-header"><h5 class="modal-title fw-bold">Add Staff Member</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body row g-3">
                <div class="col-md-6"><label class="form-label small fw-semibold">Full Name *</label><input type="text" name="full_name" class="form-control" required></div>
                <div class="col-md-6"><label class="form-label small fw-semibold">Mobile *</label><input type="tel" name="phone" class="form-control" required></div>
                <div class="col-md-6"><label class="form-label small fw-semibold">Email (for Staff Login)</label><input type="email" name="email" class="form-control"></div>
                <div class="col-md-6"><label class="form-label small fw-semibold">Portal Password (min 8 chars)</label><input type="password" name="login_password" class="form-control" minlength="8"></div>
                <div class="col-md-4"><label class="form-label small fw-semibold">Designation *</label><input type="text" name="designation" value="Senior Hair Stylist" class="form-control" required></div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Tier</label>
                    <select name="experience_tier" class="form-select"><option value="junior">Junior</option><option value="senior" selected>Senior</option><option value="master">Master</option><option value="director">Director</option></select>
                </div>
                <div class="col-md-4"><label class="form-label small fw-semibold">Joining Date</label><input type="date" name="joining_date" value="<?= date('Y-m-d') ?>" class="form-control"></div>
                <div class="col-md-4"><label class="form-label small fw-semibold">Base Salary</label><input type="number" step="0.01" name="base_salary" value="25000" class="form-control"></div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Commission Type</label>
                    <select name="default_commission_type" class="form-select"><option value="percentage">Percentage (%)</option><option value="fixed">Fixed</option></select>
                </div>
                <div class="col-md-4"><label class="form-label small fw-semibold">Commission Rate</label><input type="number" step="0.01" name="default_commission_rate" value="15" class="form-control"></div>
                <div class="col-md-6"><label class="form-label small fw-semibold">Specializations</label><input type="text" name="specializations" class="form-control" placeholder="Balayage, Bridal, Keratin"></div>
                <div class="col-md-6"><label class="form-label small fw-semibold">Profile Photo</label><input type="file" name="photo" accept="image/*" class="form-control"></div>
                <div class="col-12">
                    <label class="form-label small fw-semibold">Assigned Services</label>
                    <select name="service_ids[]" class="form-select" multiple size="4">
                        <?php foreach ($services as $srv): ?><option value="<?= (int) $srv['id'] ?>" selected><?= e($srv['name']) ?></option><?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary">Save Employee</button>
            </div>
        </form>
    </div>
</div>
