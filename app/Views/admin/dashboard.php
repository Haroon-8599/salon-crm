<?php
$sym = $brand['currency_symbol'] ?? '₹';
$totalAppts = max(1, (int) $summary['total_appointments']);
$completionRate = round(((int) $summary['completed_appts'] / $totalAppts) * 100, 1);
?>
<div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
    <div>
        <h1 class="h4 fw-bold mb-1">Business Intelligence Dashboard</h1>
        <p class="text-muted small mb-0">
            Showing metrics for <strong><?= e(format_date($startDate)) ?></strong> to <strong><?= e(format_date($endDate)) ?></strong>
        </p>
    </div>

    <form method="get" action="<?= e(base_url('/admin/dashboard')) ?>" class="d-flex flex-wrap align-items-center gap-2">
        <select name="range" id="rangePreset" class="form-select form-select-sm" style="width:auto;" onchange="toggleCustomRange(this.value)">
            <option value="today" <?= $preset === 'today' ? 'selected' : '' ?>>Today</option>
            <option value="yesterday" <?= $preset === 'yesterday' ? 'selected' : '' ?>>Yesterday</option>
            <option value="last_7_days" <?= $preset === 'last_7_days' ? 'selected' : '' ?>>Last 7 Days</option>
            <option value="current_month" <?= $preset === 'current_month' ? 'selected' : '' ?>>Current Month</option>
            <option value="previous_month" <?= $preset === 'previous_month' ? 'selected' : '' ?>>Previous Month</option>
            <option value="custom" <?= $preset === 'custom' ? 'selected' : '' ?>>Custom Range</option>
        </select>
        <div id="customRangeInputs" class="d-flex gap-2 <?= $preset === 'custom' ? '' : 'd-none' ?>">
            <input type="date" name="start_date" value="<?= e($startDate) ?>" class="form-control form-control-sm">
            <input type="date" name="end_date" value="<?= e($endDate) ?>" class="form-control form-control-sm">
        </div>
        <button type="submit" class="btn btn-sm btn-primary">Apply</button>
    </form>
</div>

<!-- 16 Interactive KPI Cards -->
<div class="row g-3 mb-4">
    <div class="col-6 col-md-4 col-xl-3">
        <a href="<?= e(base_url('/admin/reports')) ?>" class="text-decoration-none kpi-card-link">
            <div class="kpi-card">
                <div>
                    <div class="kpi-label">Today's Revenue</div>
                    <div class="kpi-value" data-counter="<?= (float) $summary['today_revenue'] ?>" data-prefix="<?= e($sym) ?>" data-decimals="2"><?= e(format_money($summary['today_revenue'], $sym)) ?></div>
                    <div class="kpi-sub">Collected payments</div>
                </div>
                <div class="kpi-icon bg-brand-soft text-brand-primary"><i data-lucide="indian-rupee"></i></div>
            </div>
        </a>
    </div>
    <div class="col-6 col-md-4 col-xl-3">
        <a href="<?= e(base_url('/admin/reports')) ?>" class="text-decoration-none kpi-card-link">
            <div class="kpi-card">
                <div>
                    <div class="kpi-label">Monthly Revenue</div>
                    <div class="kpi-value" data-counter="<?= (float) $summary['monthly_revenue'] ?>" data-prefix="<?= e($sym) ?>" data-decimals="2"><?= e(format_money($summary['monthly_revenue'], $sym)) ?></div>
                    <div class="kpi-sub">Month to date</div>
                </div>
                <div class="kpi-icon bg-teal-soft text-teal"><i data-lucide="trending-up"></i></div>
            </div>
        </a>
    </div>
    <div class="col-6 col-md-4 col-xl-3">
        <a href="<?= e(base_url('/receptionist/calendar')) ?>" class="text-decoration-none kpi-card-link">
            <div class="kpi-card">
                <div>
                    <div class="kpi-label">Total Appointments</div>
                    <div class="kpi-value" data-counter="<?= (int) $summary['total_appointments'] ?>"><?= (int) $summary['total_appointments'] ?></div>
                    <div class="kpi-sub"><?= $completionRate ?>% completion rate</div>
                </div>
                <div class="kpi-icon bg-pink-subtle text-pink"><i data-lucide="calendar"></i></div>
            </div>
        </a>
    </div>
    <div class="col-6 col-md-4 col-xl-3">
        <a href="<?= e(base_url('/receptionist/calendar')) ?>" class="text-decoration-none kpi-card-link">
            <div class="kpi-card">
                <div>
                    <div class="kpi-label">Completed / Pending / Cancelled</div>
                    <div class="kpi-value fs-5 mt-1">
                        <span class="text-success"><?= (int) $summary['completed_appts'] ?></span> /
                        <span class="text-primary"><?= (int) $summary['pending_appts'] ?></span> /
                        <span class="text-danger"><?= (int) $summary['cancelled_appts'] ?></span>
                    </div>
                    <div class="kpi-sub">In selected range</div>
                </div>
                <div class="kpi-icon bg-success-subtle text-success"><i data-lucide="check-circle-2"></i></div>
            </div>
        </a>
    </div>

    <div class="col-6 col-md-4 col-xl-3">
        <a href="<?= e(base_url('/receptionist/queue')) ?>" class="text-decoration-none kpi-card-link">
            <div class="kpi-card">
                <div>
                    <div class="kpi-label">Walk-in Customers</div>
                    <div class="kpi-value"><?= (int) $summary['walk_in_customers'] ?></div>
                    <div class="kpi-sub">View live walk-in queue</div>
                </div>
                <div class="kpi-icon bg-warning-subtle text-warning-emphasis"><i data-lucide="footprints"></i></div>
            </div>
        </a>
    </div>
    <div class="col-6 col-md-4 col-xl-3">
        <a href="<?= e(base_url('/admin/customers')) ?>" class="text-decoration-none kpi-card-link">
            <div class="kpi-card">
                <div>
                    <div class="kpi-label">Registered Customers</div>
                    <div class="kpi-value"><?= (int) $summary['total_customers'] ?></div>
                    <div class="kpi-sub"><?= (int) $summary['new_customers'] ?> new &bull; <?= (int) $summary['repeat_customers'] ?> repeat</div>
                </div>
                <div class="kpi-icon bg-brand-soft text-brand-primary"><i data-lucide="users"></i></div>
            </div>
        </a>
    </div>
    <div class="col-6 col-md-4 col-xl-3">
        <a href="<?= e(base_url('/admin/staff')) ?>" class="text-decoration-none kpi-card-link">
            <div class="kpi-card">
                <div>
                    <div class="kpi-label">Active &amp; Available Staff</div>
                    <div class="kpi-value"><?= (int) $summary['available_staff'] ?> <span class="fs-6 text-muted fw-normal">/ <?= (int) $summary['active_staff'] ?></span></div>
                    <div class="kpi-sub">Ready for appointments</div>
                </div>
                <div class="kpi-icon bg-teal-soft text-teal"><i data-lucide="user-check"></i></div>
            </div>
        </a>
    </div>
    <div class="col-6 col-md-4 col-xl-3">
        <a href="<?= e(base_url('/admin/inventory?filter=low_stock')) ?>" class="text-decoration-none kpi-card-link">
            <div class="kpi-card">
                <div>
                    <div class="kpi-label">Low-Stock Products</div>
                    <div class="kpi-value <?= (int) $summary['low_stock_products'] > 0 ? 'text-danger' : '' ?>"><?= (int) $summary['low_stock_products'] ?></div>
                    <div class="kpi-sub">Below minimum threshold</div>
                </div>
                <div class="kpi-icon bg-danger-subtle text-danger"><i data-lucide="alert-triangle"></i></div>
            </div>
        </a>
    </div>

    <div class="col-6 col-md-4 col-xl-3">
        <a href="<?= e(base_url('/admin/memberships')) ?>" class="text-decoration-none kpi-card-link">
            <div class="kpi-card">
                <div>
                    <div class="kpi-label">Active Memberships</div>
                    <div class="kpi-value"><?= (int) $summary['active_memberships'] ?></div>
                    <div class="kpi-sub">Silver, Gold &amp; Platinum</div>
                </div>
                <div class="kpi-icon bg-pink-subtle text-pink"><i data-lucide="crown"></i></div>
            </div>
        </a>
    </div>
    <div class="col-6 col-md-4 col-xl-3">
        <a href="<?= e(base_url('/receptionist/invoices?status=unpaid')) ?>" class="text-decoration-none kpi-card-link">
            <div class="kpi-card">
                <div>
                    <div class="kpi-label">Pending Payments</div>
                    <div class="kpi-value text-warning-emphasis"><?= e(format_money($summary['pending_payments'], $sym)) ?></div>
                    <div class="kpi-sub">Outstanding invoice dues</div>
                </div>
                <div class="kpi-icon bg-warning-subtle text-warning-emphasis"><i data-lucide="clock"></i></div>
            </div>
        </a>
    </div>
    <div class="col-6 col-md-4 col-xl-3">
        <a href="<?= e(base_url('/admin/expenses')) ?>" class="text-decoration-none kpi-card-link">
            <div class="kpi-card">
                <div>
                    <div class="kpi-label">Recorded Expenses</div>
                    <div class="kpi-value"><?= e(format_money($summary['recorded_expenses'], $sym)) ?></div>
                    <div class="kpi-sub">In selected range</div>
                </div>
                <div class="kpi-icon bg-secondary-subtle text-secondary"><i data-lucide="wallet"></i></div>
            </div>
        </a>
    </div>
    <div class="col-6 col-md-4 col-xl-3">
        <a href="<?= e(base_url('/admin/marketing')) ?>" class="text-decoration-none kpi-card-link">
            <div class="kpi-card">
                <div>
                    <div class="kpi-label">Retention &amp; Campaigns</div>
                    <div class="kpi-value fs-5 mt-1"><?= (int) $summary['repeat_customers'] ?> Repeat</div>
                    <div class="kpi-sub">Engage clients via campaigns</div>
                </div>
                <div class="kpi-icon bg-brand-soft text-brand-primary"><i data-lucide="megaphone"></i></div>
            </div>
        </a>
    </div>
</div>

<!-- Interactive Charts Grid -->
<div class="row g-3 mb-4">
    <div class="col-lg-8">
        <div class="card-saas p-3 h-100">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                <div>
                    <h2 class="h6 fw-bold mb-0">Revenue Performance</h2>
                    <div class="text-muted small">Daily, weekly and monthly revenue overview</div>
                </div>
                <div class="btn-group btn-group-sm" role="group">
                    <button type="button" class="btn btn-outline-primary active" onclick="switchRevChart('daily', this)">Daily</button>
                    <button type="button" class="btn btn-outline-primary" onclick="switchRevChart('weekly', this)">Weekly</button>
                    <button type="button" class="btn btn-outline-primary" onclick="switchRevChart('monthly', this)">Monthly</button>
                </div>
            </div>
            <div style="height:260px;"><canvas id="revenueTrendChart"></canvas></div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card-saas p-3 h-100">
            <h2 class="h6 fw-bold mb-1">Revenue by Service Category</h2>
            <div class="text-muted small mb-3">Top performing service categories</div>
            <div style="height:260px;"><canvas id="categoryRevChart"></canvas></div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card-saas p-3 h-100">
            <h2 class="h6 fw-bold mb-1">Revenue by Stylist / Staff</h2>
            <div class="text-muted small mb-3">Top billed team contributors</div>
            <div style="height:240px;"><canvas id="employeeRevChart"></canvas></div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card-saas p-3 h-100">
            <h2 class="h6 fw-bold mb-1">New vs Returning Customers</h2>
            <div class="text-muted small mb-3">Billed visit mix &amp; completion rate</div>
            <div style="height:240px;"><canvas id="customerMixChart"></canvas></div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card-saas p-3 h-100">
            <h2 class="h6 fw-bold mb-1">Payment Method Distribution</h2>
            <div class="text-muted small mb-3">Cash, UPI, Cards &amp; Gateways</div>
            <div style="height:240px;"><canvas id="paymentMethodChart"></canvas></div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card-saas p-3 h-100">
            <h2 class="h6 fw-bold mb-1">Peak Business Hours &amp; Completion Status</h2>
            <div class="text-muted small mb-3">Appointment volume by hour of day</div>
            <div style="height:220px;"><canvas id="peakHoursChart"></canvas></div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card-saas p-3 h-100">
            <h2 class="h6 fw-bold mb-1">Monthly Revenue vs Expense Trends</h2>
            <div class="text-muted small mb-3">6-month financial trajectory</div>
            <div style="height:220px;"><canvas id="expenseTrendChart"></canvas></div>
        </div>
    </div>
</div>

<!-- Operational Panels -->
<div class="row g-3">
    <div class="col-lg-6">
        <div class="card-saas p-3 h-100">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 class="h6 fw-bold mb-0">Upcoming Appointments</h2>
                <a href="<?= e(base_url('/receptionist/calendar')) ?>" class="small fw-semibold">Open Calendar</a>
            </div>
            <?php if (empty($upcomingAppointments)): ?>
                <div class="text-muted small py-3 text-center">No upcoming appointments scheduled.</div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-saas">
                        <thead><tr><th>Ref / Client</th><th>Date &amp; Time</th><th>Stylist</th><th>Status</th></tr></thead>
                        <tbody>
                        <?php foreach ($upcomingAppointments as $ap): ?>
                            <tr>
                                <td>
                                    <div class="fw-semibold"><?= e($ap['customer_name']) ?></div>
                                    <div class="text-muted" style="font-size:0.74rem;"><?= e($ap['booking_ref']) ?></div>
                                </td>
                                <td class="small"><?= e(format_date($ap['appointment_date'])) ?> &bull; <?= e(format_time($ap['start_time'])) ?></td>
                                <td class="small"><?= e($ap['staff_name'] ?? 'Any Available') ?></td>
                                <td><span class="badge rounded-pill <?= status_badge_class($ap['status']) ?>"><?= e(ucwords(str_replace('_', ' ', $ap['status']))) ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card-saas p-3 h-100">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 class="h6 fw-bold mb-0">Recent Invoices &amp; Transactions</h2>
                <a href="<?= e(base_url('/receptionist/invoices')) ?>" class="small fw-semibold">View All</a>
            </div>
            <?php if (empty($recentTransactions)): ?>
                <div class="text-muted small py-3 text-center">No invoices recorded yet.</div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-saas">
                        <thead><tr><th>Invoice</th><th>Customer</th><th>Amount</th><th>Status</th></tr></thead>
                        <tbody>
                        <?php foreach ($recentTransactions as $tx): ?>
                            <tr>
                                <td><a href="<?= e(base_url('/receptionist/invoices/' . $tx['id'])) ?>" class="fw-semibold"><?= e($tx['invoice_number']) ?></a></td>
                                <td class="small"><?= e($tx['customer_name']) ?></td>
                                <td class="fw-semibold small"><?= e(format_money($tx['total_amount'], $sym)) ?></td>
                                <td><span class="badge rounded-pill <?= status_badge_class($tx['payment_status']) ?>"><?= e(ucfirst($tx['payment_status'])) ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card-saas p-3 h-100">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 class="h6 fw-bold mb-0">Staff Availability</h2>
                <a href="<?= e(base_url('/admin/staff')) ?>" class="small fw-semibold">Manage</a>
            </div>
            <div class="d-flex flex-column gap-2">
                <?php foreach ($staffAvailability as $st): ?>
                    <div class="d-flex align-items-center justify-content-between py-1 border-bottom">
                        <div>
                            <div class="fw-semibold small"><?= e($st['full_name']) ?></div>
                            <div class="text-muted" style="font-size:0.74rem;"><?= e($st['designation']) ?></div>
                        </div>
                        <span class="badge rounded-pill <?= status_badge_class($st['availability_status']) ?>"><?= e(ucwords(str_replace('_', ' ', $st['availability_status']))) ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card-saas p-3 h-100">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 class="h6 fw-bold mb-0">Low-Stock &amp; Membership Alerts</h2>
                <a href="<?= e(base_url('/admin/inventory')) ?>" class="small fw-semibold">Inventory</a>
            </div>
            <?php if (empty($lowStockAlerts) && empty($expiringMemberships)): ?>
                <div class="text-muted small py-3 text-center">No inventory or expiry alerts.</div>
            <?php else: ?>
                <?php foreach ($lowStockAlerts as $ls): ?>
                    <div class="d-flex align-items-center justify-content-between py-2 border-bottom">
                        <div>
                            <div class="fw-semibold small text-danger"><?= e($ls['name']) ?></div>
                            <div class="text-muted" style="font-size:0.74rem;">SKU: <?= e($ls['sku']) ?></div>
                        </div>
                        <span class="badge bg-danger-subtle text-danger"><?= (float) $ls['available_quantity'] ?> <?= e($ls['measurement_unit']) ?></span>
                    </div>
                <?php endforeach; ?>
                <?php foreach ($expiringMemberships as $em): ?>
                    <div class="d-flex align-items-center justify-content-between py-2 border-bottom">
                        <div>
                            <div class="fw-semibold small"><?= e($em['customer_name']) ?></div>
                            <div class="text-muted" style="font-size:0.74rem;"><?= e($em['plan_name']) ?> expires <?= e(format_date($em['end_date'])) ?></div>
                        </div>
                        <span class="badge bg-warning-subtle text-warning-emphasis">Expiring</span>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card-saas p-3 h-100">
            <h2 class="h6 fw-bold mb-3">Recent Activity Log</h2>
            <?php if (empty($recentActivity)): ?>
                <div class="text-muted small py-3 text-center">No recent audit events.</div>
            <?php else: ?>
                <div class="d-flex flex-column gap-2">
                    <?php foreach ($recentActivity as $act): ?>
                        <div class="small py-1 border-bottom">
                            <span class="fw-semibold"><?= e($act['actor_name'] ?? 'System') ?></span>
                            <span class="text-muted"><?= e(str_replace('_', ' ', $act['action'])) ?></span>
                            <div class="text-secondary" style="font-size:0.72rem;"><?= e(format_date($act['created_at'], 'd M, h:i A')) ?></div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php
$chartsJson = json_encode($charts, JSON_UNESCAPED_UNICODE);
$symJson = json_encode($sym);
$scriptsExtra = <<<HTML
<script>
const DASH_CHARTS = {$chartsJson};
const CURRENCY_SYM = {$symJson};

function toggleCustomRange(val) {
    const el = document.getElementById('customRangeInputs');
    if (el) el.classList.toggle('d-none', val !== 'custom');
}

const brandPrimary = getComputedStyle(document.documentElement).getPropertyValue('--brand-primary').trim() || '#6D28D9';
const brandSecondary = getComputedStyle(document.documentElement).getPropertyValue('--brand-secondary').trim() || '#EC4899';
const brandAccent = getComputedStyle(document.documentElement).getPropertyValue('--brand-accent').trim() || '#14B8A6';

let revChartInstance = null;
function renderRevChart(mode) {
    const ctx = document.getElementById('revenueTrendChart');
    if (!ctx) return;
    let labels = [], values = [];
    if (mode === 'weekly') {
        labels = DASH_CHARTS.weekly_revenue.map(r => 'Wk ' + r.label);
        values = DASH_CHARTS.weekly_revenue.map(r => parseFloat(r.revenue));
    } else if (mode === 'monthly') {
        labels = DASH_CHARTS.monthly_revenue.map(r => r.label);
        values = DASH_CHARTS.monthly_revenue.map(r => parseFloat(r.revenue));
    } else {
        labels = DASH_CHARTS.daily_revenue.map(r => r.dt);
        values = DASH_CHARTS.daily_revenue.map(r => parseFloat(r.revenue));
    }
    if (revChartInstance) revChartInstance.destroy();
    revChartInstance = new Chart(ctx, {
        type: 'line',
        data: {
            labels: labels.length ? labels : ['No Data'],
            datasets: [{
                label: 'Revenue (' + CURRENCY_SYM + ')',
                data: values.length ? values : [0],
                borderColor: brandPrimary,
                backgroundColor: 'rgba(109, 40, 217, 0.12)',
                fill: true,
                tension: 0.35,
                pointRadius: 3
            }]
        },
        options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } } }
    });
}
function switchRevChart(mode, btn) {
    btn.closest('.btn-group').querySelectorAll('button').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
    renderRevChart(mode);
}

document.addEventListener('DOMContentLoaded', () => {
    renderRevChart('daily');

    new Chart(document.getElementById('categoryRevChart'), {
        type: 'doughnut',
        data: {
            labels: DASH_CHARTS.by_category.map(r => r.category),
            datasets: [{
                data: DASH_CHARTS.by_category.map(r => parseFloat(r.revenue)),
                backgroundColor: [brandPrimary, brandSecondary, brandAccent, '#F59E0B', '#3B82F6', '#8B5CF6', '#10B981', '#F43F5E']
            }]
        },
        options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom', labels: { boxWidth: 10, font: { size: 11 } } } } }
    });

    new Chart(document.getElementById('employeeRevChart'), {
        type: 'bar',
        data: {
            labels: DASH_CHARTS.by_employee.map(r => r.staff_name.split(' ')[0]),
            datasets: [{ label: 'Revenue', data: DASH_CHARTS.by_employee.map(r => parseFloat(r.revenue)), backgroundColor: brandAccent, borderRadius: 6 }]
        },
        options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } } }
    });

    new Chart(document.getElementById('customerMixChart'), {
        type: 'pie',
        data: {
            labels: ['New Customers', 'Returning Customers'],
            datasets: [{
                data: [parseInt(DASH_CHARTS.new_vs_returning.new_cnt || 0), parseInt(DASH_CHARTS.new_vs_returning.returning_cnt || 0)],
                backgroundColor: [brandSecondary, brandPrimary]
            }]
        },
        options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom' } } }
    });

    new Chart(document.getElementById('paymentMethodChart'), {
        type: 'doughnut',
        data: {
            labels: DASH_CHARTS.payment_methods.map(r => r.payment_method.toUpperCase()),
            datasets: [{
                data: DASH_CHARTS.payment_methods.map(r => parseFloat(r.total)),
                backgroundColor: [brandAccent, brandPrimary, brandSecondary, '#F59E0B', '#64748B']
            }]
        },
        options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom' } } }
    });

    new Chart(document.getElementById('peakHoursChart'), {
        type: 'bar',
        data: {
            labels: DASH_CHARTS.peak_hours.map(r => r.hr + ':00'),
            datasets: [{ label: 'Bookings', data: DASH_CHARTS.peak_hours.map(r => parseInt(r.cnt)), backgroundColor: brandPrimary, borderRadius: 5 }]
        },
        options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } } }
    });

    const expMap = {};
    DASH_CHARTS.monthly_expenses.forEach(e => { expMap[e.label] = parseFloat(e.expense); });
    const mLabels = DASH_CHARTS.monthly_revenue.map(r => r.label);
    new Chart(document.getElementById('expenseTrendChart'), {
        type: 'bar',
        data: {
            labels: mLabels,
            datasets: [
                { label: 'Revenue', data: DASH_CHARTS.monthly_revenue.map(r => parseFloat(r.revenue)), backgroundColor: brandAccent, borderRadius: 4 },
                { label: 'Expenses', data: mLabels.map(l => expMap[l] || 0), backgroundColor: '#F59E0B', borderRadius: 4 }
            ]
        },
        options: { responsive: true, maintainAspectRatio: false }
    });
});
</script>
HTML;
?>
