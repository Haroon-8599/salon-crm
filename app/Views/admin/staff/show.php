<?php
$sym = $brand['currency_symbol'] ?? '₹';
$dayNames = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
?>
<div class="row g-4 mb-4">
    <div class="col-lg-4">
        <div class="card-saas p-4 text-center">
            <img src="<?= e(media_url($member['photo_path'], 'images/staff/default-staff.webp')) ?>" alt="<?= e($member['full_name']) ?>" class="rounded-circle object-fit-cover border mx-auto mb-3" width="96" height="96">
            <h1 class="h5 fw-bold mb-1"><?= e($member['full_name']) ?></h1>
            <div class="text-muted small mb-2"><?= e($member['designation']) ?> &bull; <?= e($member['employee_code']) ?></div>
            <span class="badge rounded-pill <?= status_badge_class($member['availability_status']) ?> mb-3"><?= e(ucwords(str_replace('_', ' ', $member['availability_status']))) ?></span>

            <div class="row g-2 text-start border-top pt-3 small">
                <div class="col-6"><span class="text-muted">Served:</span> <strong><?= (int) ($stats['customers_served'] ?? 0) ?> clients</strong></div>
                <div class="col-6"><span class="text-muted">Completed:</span> <strong><?= (int) ($stats['completed_appointments'] ?? 0) ?></strong></div>
                <div class="col-6"><span class="text-muted">Revenue:</span> <strong><?= e(format_money($stats['revenue_generated'] ?? 0, $sym)) ?></strong></div>
                <div class="col-6"><span class="text-muted">Commission:</span> <strong><?= e(format_money($stats['commission_earned'] ?? 0, $sym)) ?></strong></div>
            </div>
        </div>

        <div class="card-saas p-3 mt-3">
            <h2 class="h6 fw-bold mb-2">6-Month Revenue Performance</h2>
            <div style="height:200px;"><canvas id="staffPerfChart"></canvas></div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card-saas p-4 mb-4">
            <h2 class="h6 fw-bold mb-3">Employee Profile, Salary &amp; Assigned Services</h2>
            <form method="post" action="<?= e(base_url('/admin/staff/' . $member['id'] . '/update')) ?>" enctype="multipart/form-data" class="row g-3">
                <?= csrf_field() ?>
                <div class="col-md-6"><label class="form-label small fw-semibold">Full Name</label><input type="text" name="full_name" value="<?= e($member['full_name']) ?>" class="form-control" required></div>
                <div class="col-md-6"><label class="form-label small fw-semibold">Phone</label><input type="tel" name="phone" value="<?= e($member['phone']) ?>" class="form-control" required></div>
                <div class="col-md-6"><label class="form-label small fw-semibold">Designation</label><input type="text" name="designation" value="<?= e($member['designation']) ?>" class="form-control"></div>
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Experience Tier</label>
                    <select name="experience_tier" class="form-select">
                        <?php foreach (['junior', 'senior', 'master', 'director'] as $t): ?>
                            <option value="<?= $t ?>" <?= $member['experience_tier'] === $t ? 'selected' : '' ?>><?= ucfirst($t) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4"><label class="form-label small fw-semibold">Monthly Base Salary (Admin Only)</label><input type="number" step="0.01" name="base_salary" value="<?= e($member['base_salary']) ?>" class="form-control"></div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Commission Type</label>
                    <select name="default_commission_type" class="form-select">
                        <option value="percentage" <?= $member['default_commission_type'] === 'percentage' ? 'selected' : '' ?>>Percentage</option>
                        <option value="fixed" <?= $member['default_commission_type'] === 'fixed' ? 'selected' : '' ?>>Fixed</option>
                    </select>
                </div>
                <div class="col-md-4"><label class="form-label small fw-semibold">Commission Rate</label><input type="number" step="0.01" name="default_commission_rate" value="<?= e($member['default_commission_rate']) ?>" class="form-control"></div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Employment Status</label>
                    <select name="employment_status" class="form-select">
                        <?php foreach (['active', 'on_leave', 'resigned', 'archived'] as $es): ?>
                            <option value="<?= $es ?>" <?= $member['employment_status'] === $es ? 'selected' : '' ?>><?= ucwords(str_replace('_', ' ', $es)) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Availability</label>
                    <select name="availability_status" class="form-select">
                        <?php foreach (['available', 'busy', 'on_break', 'off_duty'] as $av): ?>
                            <option value="<?= $av ?>" <?= $member['availability_status'] === $av ? 'selected' : '' ?>><?= ucwords(str_replace('_', ' ', $av)) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4"><label class="form-label small fw-semibold">Update Photo</label><input type="file" name="photo" accept="image/*" class="form-control"></div>
                <div class="col-12">
                    <label class="form-label small fw-semibold">Assigned Services</label>
                    <select name="service_ids[]" class="form-select" multiple size="5">
                        <?php foreach ($allServices as $srv): ?>
                            <option value="<?= (int) $srv['id'] ?>" <?= in_array((int) $srv['id'], $assignedIds, true) ? 'selected' : '' ?>><?= e($srv['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12"><button type="submit" class="btn btn-primary btn-sm px-4">Save Profile</button></div>
            </form>
        </div>

        <div class="card-saas p-4 mb-4">
            <h2 class="h6 fw-bold mb-3">Weekly Shift &amp; Break Schedule</h2>
            <form method="post" action="<?= e(base_url('/admin/staff/' . $member['id'] . '/shifts')) ?>">
                <?= csrf_field() ?>
                <div class="table-responsive">
                    <table class="table table-sm align-middle">
                        <thead><tr><th>Day</th><th>Working</th><th>Shift Start</th><th>Shift End</th><th>Break Start</th><th>Break End</th></tr></thead>
                        <tbody>
                        <?php
                        $shiftMap = [];
                        foreach ($shifts as $sh) { $shiftMap[(int) $sh['day_of_week']] = $sh; }
                        for ($d = 0; $d <= 6; $d++):
                            $s = $shiftMap[$d] ?? ['is_working' => 1, 'start_time' => '10:00:00', 'end_time' => '20:00:00', 'break_start' => '14:00:00', 'break_end' => '14:45:00'];
                        ?>
                            <tr>
                                <td class="fw-medium small"><?= $dayNames[$d] ?></td>
                                <td><input type="checkbox" name="days[<?= $d ?>][is_working]" value="1" class="form-check-input" <?= (int) $s['is_working'] ? 'checked' : '' ?>></td>
                                <td><input type="time" name="days[<?= $d ?>][start_time]" value="<?= substr($s['start_time'], 0, 5) ?>" class="form-control form-control-sm"></td>
                                <td><input type="time" name="days[<?= $d ?>][end_time]" value="<?= substr($s['end_time'], 0, 5) ?>" class="form-control form-control-sm"></td>
                                <td><input type="time" name="days[<?= $d ?>][break_start]" value="<?= $s['break_start'] ? substr($s['break_start'], 0, 5) : '' ?>" class="form-control form-control-sm"></td>
                                <td><input type="time" name="days[<?= $d ?>][break_end]" value="<?= $s['break_end'] ? substr($s['break_end'], 0, 5) : '' ?>" class="form-control form-control-sm"></td>
                            </tr>
                        <?php endfor; ?>
                        </tbody>
                    </table>
                </div>
                <button type="submit" class="btn btn-sm btn-outline-primary">Save Shifts</button>
            </form>
        </div>

        <div class="card-saas p-4">
            <h2 class="h6 fw-bold mb-3">Recent Client Feedback</h2>
            <?php if (empty($feedback)): ?>
                <div class="text-muted small">No feedback received yet.</div>
            <?php else: foreach ($feedback as $fb): ?>
                <div class="border-bottom py-2 small">
                    <span class="fw-bold"><?= (int) $fb['rating'] ?>/5 ★</span> &bull; <?= e($fb['customer_name']) ?>
                    <div class="text-muted"><?= e($fb['review_text'] ?? '') ?></div>
                </div>
            <?php endforeach; endif; ?>
        </div>
    </div>
</div>

<?php
$perfJson = json_encode($monthlyPerf);
$scriptsExtra = <<<HTML
<script>
const STAFF_PERF = {$perfJson};
document.addEventListener('DOMContentLoaded', () => {
    new Chart(document.getElementById('staffPerfChart'), {
        type: 'bar',
        data: {
            labels: STAFF_PERF.map(r => r.label),
            datasets: [{ label: 'Revenue', data: STAFF_PERF.map(r => parseFloat(r.revenue)), backgroundColor: '#6D28D9', borderRadius: 6 }]
        },
        options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } } }
    });
});
</script>
HTML;
?>
