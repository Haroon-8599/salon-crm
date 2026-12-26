<?php $sym = $brand['currency_symbol'] ?? '₹'; ?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h1 class="h4 fw-bold mb-1">Welcome, <?= e($member['full_name']) ?></h1>
        <p class="text-muted small mb-0"><?= e($member['designation']) ?> &bull; <?= e($member['employee_code']) ?></p>
    </div>
    <form method="post" action="<?= e(base_url('/staff/availability')) ?>" class="d-flex align-items-center gap-2">
        <?= csrf_field() ?>
        <label class="small fw-semibold text-muted">Status:</label>
        <select name="availability_status" class="form-select form-select-sm" style="width:auto;" onchange="this.form.submit()">
            <option value="available" <?= $member['availability_status'] === 'available' ? 'selected' : '' ?>>Available</option>
            <option value="on_break" <?= $member['availability_status'] === 'on_break' ? 'selected' : '' ?>>On Break</option>
            <option value="off_duty" <?= $member['availability_status'] === 'off_duty' ? 'selected' : '' ?>>Off Duty</option>
        </select>
    </form>
</div>

<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <div class="kpi-card">
            <div><div class="kpi-label">Today's Appointments</div><div class="kpi-value"><?= count($todayAppts) ?></div></div>
            <div class="kpi-icon bg-brand-soft text-brand-primary"><i data-lucide="calendar-check"></i></div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="kpi-card">
            <div><div class="kpi-label">Today's Commission</div><div class="kpi-value"><?= e(format_money($commSummary['today_comm'] ?? 0, $sym)) ?></div></div>
            <div class="kpi-icon bg-teal-soft text-teal"><i data-lucide="indian-rupee"></i></div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="kpi-card">
            <div><div class="kpi-label">Pending Commission</div><div class="kpi-value text-warning-emphasis"><?= e(format_money($commSummary['pending_comm'] ?? 0, $sym)) ?></div></div>
            <div class="kpi-icon bg-warning-subtle text-warning-emphasis"><i data-lucide="clock"></i></div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="kpi-card">
            <div><div class="kpi-label">Paid Commission</div><div class="kpi-value text-success"><?= e(format_money($commSummary['paid_comm'] ?? 0, $sym)) ?></div></div>
            <div class="kpi-icon bg-success-subtle text-success"><i data-lucide="check-circle"></i></div>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-7">
        <div class="card-saas p-3 h-100">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 class="h6 fw-bold mb-0">Today's Assigned Appointments</h2>
                <a href="<?= e(base_url('/staff/appointments')) ?>" class="small fw-semibold">Manage Execution</a>
            </div>
            <?php if (empty($todayAppts)): ?>
                <div class="text-muted small py-4 text-center">No appointments assigned for today.</div>
            <?php else: foreach ($todayAppts as $ap): ?>
                <div class="border rounded-3 p-3 mb-2">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <div class="fw-bold"><?= e($ap['customer_name']) ?> <span class="text-muted small">(<?= e($ap['booking_ref']) ?>)</span></div>
                            <div class="small text-brand-primary fw-medium"><?= e($ap['services_list']) ?></div>
                            <div class="small text-muted mt-1"><?= e(format_time($ap['start_time'])) ?> – <?= e(format_time($ap['end_time'])) ?> (<?= (int) $ap['total_duration_minutes'] ?> mins)</div>
                            <?php if (!empty($ap['service_preferences'])): ?>
                                <div class="small text-secondary mt-1">Preference: <?= e($ap['service_preferences']) ?></div>
                            <?php endif; ?>
                        </div>
                        <span class="badge rounded-pill <?= status_badge_class($ap['status']) ?>"><?= e(ucwords(str_replace('_', ' ', $ap['status']))) ?></span>
                    </div>
                </div>
            <?php endforeach; endif; ?>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card-saas p-3 h-100">
            <h2 class="h6 fw-bold mb-3">Upcoming Schedule</h2>
            <?php if (empty($upcomingAppts)): ?>
                <div class="text-muted small py-4 text-center">No upcoming appointments yet.</div>
            <?php else: foreach ($upcomingAppts as $ua): ?>
                <div class="d-flex justify-content-between py-2 border-bottom small">
                    <div>
                        <div class="fw-semibold"><?= e($ua['customer_name']) ?></div>
                        <div class="text-muted" style="font-size:0.75rem;"><?= e($ua['services_list']) ?></div>
                    </div>
                    <div class="text-end">
                        <div class="fw-semibold"><?= e(format_date($ua['appointment_date'])) ?></div>
                        <div class="text-muted" style="font-size:0.75rem;"><?= e(format_time($ua['start_time'])) ?></div>
                    </div>
                </div>
            <?php endforeach; endif; ?>
        </div>
    </div>
</div>
