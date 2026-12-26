<?php $sym = $brand['currency_symbol'] ?? '₹'; ?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h1 class="h4 fw-bold mb-1">My Bookings &amp; Rewards</h1>
        <p class="text-muted small mb-0">Manage your salon visits, receipts, membership perks and loyalty points.</p>
    </div>
    <a href="<?= e(base_url('/book')) ?>" class="btn btn-sm btn-primary">+ Book New Appointment</a>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="kpi-card">
            <div><div class="kpi-label">Loyalty Points</div><div class="kpi-value text-brand-primary"><?= (int) $customer['loyalty_points'] ?> pts</div><div class="kpi-sub">Worth <?= e(format_money((int) $customer['loyalty_points'] * (float) ($brand['loyalty_point_value'] ?? 1), $sym)) ?></div></div>
            <div class="kpi-icon bg-brand-soft text-brand-primary"><i data-lucide="sparkles"></i></div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="kpi-card">
            <div>
                <div class="kpi-label">Active Membership</div>
                <div class="kpi-value fs-5"><?= $activeMembership ? e($activeMembership['plan_name']) : 'None' ?></div>
                <div class="kpi-sub"><?= $activeMembership ? 'Valid until ' . format_date($activeMembership['end_date']) . ' (' . (float) $activeMembership['service_discount_percent'] . '% off)' : 'Ask at reception to join' ?></div>
            </div>
            <div class="kpi-icon bg-pink-subtle text-pink"><i data-lucide="crown"></i></div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="kpi-card">
            <div><div class="kpi-label">Total Visits</div><div class="kpi-value"><?= (int) $customer['total_visits'] ?></div><div class="kpi-sub">Lifetime spend: <?= e(format_money($customer['lifetime_spend'], $sym)) ?></div></div>
            <div class="kpi-icon bg-teal-soft text-teal"><i data-lucide="calendar-heart"></i></div>
        </div>
    </div>
</div>

<ul class="nav nav-tabs mb-3" role="tablist">
    <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tabUpcoming" type="button">Upcoming (<?= count($upcoming) ?>)</button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabCompleted" type="button">Completed (<?= count($completed) ?>)</button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabCancelled" type="button">Cancelled (<?= count($cancelled) ?>)</button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabInvoices" type="button">Invoices (<?= count($invoices) ?>)</button></li>
</ul>

<div class="tab-content">
    <div class="tab-pane fade show active" id="tabUpcoming">
        <?php if (empty($upcoming)): ?>
            <div class="card-saas p-4 text-center text-muted">No upcoming appointments. <a href="<?= e(base_url('/book')) ?>">Book your next visit!</a></div>
        <?php else: foreach ($upcoming as $ap): ?>
            <div class="card-saas p-3 mb-2">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div>
                        <span class="badge bg-brand-soft text-brand-primary me-2"><?= e($ap['booking_ref']) ?></span>
                        <span class="fw-bold"><?= e($ap['services_list']) ?></span>
                        <div class="small text-muted mt-1">
                            <?= e(format_date($ap['appointment_date'])) ?> at <?= e(format_time($ap['start_time'])) ?> &bull; Stylist: <?= e($ap['staff_name'] ?? 'Any Available') ?>
                        </div>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <span class="badge rounded-pill <?= status_badge_class($ap['status']) ?>"><?= e(ucwords(str_replace('_', ' ', $ap['status']))) ?></span>
                        <?php if (in_array($ap['status'], ['booked', 'confirmed'], true)): ?>
                            <button class="btn btn-xs btn-outline-primary btn-sm py-1 px-2" onclick="openReschedule(<?= (int) $ap['id'] ?>, '<?= e($ap['appointment_date']) ?>')">Reschedule</button>
                            <form method="post" action="<?= e(base_url('/customer/appointments/' . $ap['id'] . '/cancel')) ?>" data-confirm="Cancel this appointment?">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn btn-xs btn-outline-danger btn-sm py-1 px-2">Cancel</button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endforeach; endif; ?>
    </div>

    <div class="tab-pane fade" id="tabCompleted">
        <?php if (empty($completed)): ?>
            <div class="card-saas p-4 text-center text-muted">No completed visits yet.</div>
        <?php else: foreach ($completed as $ap): ?>
            <div class="card-saas p-3 mb-2">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div>
                        <span class="fw-bold"><?= e($ap['services_list']) ?></span>
                        <div class="small text-muted"><?= e($ap['booking_ref']) ?> &bull; <?= e(format_date($ap['appointment_date'])) ?> &bull; Stylist: <?= e($ap['staff_name'] ?? '—') ?></div>
                    </div>
                    <div class="d-flex flex-wrap gap-2">
                        <a href="<?= e(base_url('/book?services=' . urlencode((string) $ap['service_ids_csv']))) ?>" class="btn btn-sm btn-primary">Book Again</a>
                        <?php if (!empty($ap['invoice_id'])): ?>
                            <a href="<?= e(base_url('/customer/invoices/' . $ap['invoice_id'])) ?>" target="_blank" class="btn btn-sm btn-light border">Receipt</a>
                        <?php endif; ?>
                        <button class="btn btn-sm btn-outline-secondary" onclick="openFeedbackModal(<?= (int) $ap['id'] ?>)">Rate Visit</button>
                    </div>
                </div>
            </div>
        <?php endforeach; endif; ?>
    </div>

    <div class="tab-pane fade" id="tabCancelled">
        <?php if (empty($cancelled)): ?>
            <div class="card-saas p-4 text-center text-muted">No cancelled appointments.</div>
        <?php else: foreach ($cancelled as $ap): ?>
            <div class="card-saas p-3 mb-2 d-flex justify-content-between align-items-center">
                <div>
                    <div class="fw-semibold"><?= e($ap['services_list']) ?> (<?= e($ap['booking_ref']) ?>)</div>
                    <div class="small text-muted"><?= e(format_date($ap['appointment_date'])) ?> &bull; <?= e($ap['cancellation_reason'] ?? '') ?></div>
                </div>
                <a href="<?= e(base_url('/book?services=' . urlencode((string) $ap['service_ids_csv']))) ?>" class="btn btn-sm btn-outline-primary">Rebook</a>
            </div>
        <?php endforeach; endif; ?>
    </div>

    <div class="tab-pane fade" id="tabInvoices">
        <div class="card-saas overflow-hidden">
            <table class="table table-saas">
                <thead><tr><th>Invoice</th><th>Date</th><th>Total</th><th>Status</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($invoices as $inv): ?>
                    <tr>
                        <td class="fw-semibold"><?= e($inv['invoice_number']) ?></td>
                        <td class="small"><?= e(format_date($inv['invoice_date'])) ?></td>
                        <td class="fw-semibold"><?= e(format_money($inv['total_amount'], $sym)) ?></td>
                        <td><span class="badge rounded-pill <?= status_badge_class($inv['payment_status']) ?>"><?= e(ucfirst($inv['payment_status'])) ?></span></td>
                        <td>
                            <a href="<?= e(base_url('/customer/invoices/' . $inv['id'])) ?>" target="_blank" class="btn btn-xs btn-light border btn-sm py-0 px-2">Print</a>
                            <a href="<?= e(base_url('/customer/invoices/' . $inv['id'] . '/pdf')) ?>" class="btn btn-xs btn-outline-primary btn-sm py-0 px-2">PDF</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Reschedule & Feedback Modals -->
<div class="modal fade" id="custReschModal" tabindex="-1">
    <div class="modal-dialog modal-sm">
        <form method="post" id="custReschForm" class="modal-content">
            <?= csrf_field() ?>
            <div class="modal-header"><h5 class="modal-title fw-bold">Reschedule Visit</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="mb-2"><label class="form-label small fw-semibold">New Date</label><input type="date" name="appointment_date" id="crDate" min="<?= date('Y-m-d') ?>" class="form-control" required></div>
                <div><label class="form-label small fw-semibold">New Time</label><input type="time" name="start_time" value="11:00" class="form-control" required></div>
            </div>
            <div class="modal-footer"><button type="submit" class="btn btn-primary btn-sm">Confirm Reschedule</button></div>
        </form>
    </div>
</div>

<div class="modal fade" id="custFeedbackModal" tabindex="-1">
    <div class="modal-dialog modal-sm">
        <form method="post" id="custFeedbackForm" class="modal-content">
            <?= csrf_field() ?>
            <div class="modal-header"><h5 class="modal-title fw-bold">Rate Your Visit</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="mb-2"><label class="form-label small fw-semibold">Rating</label><select name="rating" class="form-select"><option value="5">5 Stars — Excellent</option><option value="4">4 Stars — Good</option><option value="3">3 Stars — Okay</option><option value="2">2 Stars — Fair</option><option value="1">1 Star — Poor</option></select></div>
                <div><label class="form-label small fw-semibold">Review</label><textarea name="review_text" rows="3" class="form-control" placeholder="Share your experience..."></textarea></div>
            </div>
            <div class="modal-footer"><button type="submit" class="btn btn-primary btn-sm">Submit Review</button></div>
        </form>
    </div>
</div>

<?php
$scriptsExtra = <<<'HTML'
<script>
function openReschedule(id, dt) {
    document.getElementById('custReschForm').action = SalonCRM.url('customer/appointments/' + id + '/reschedule');
    document.getElementById('crDate').value = dt;
    new bootstrap.Modal(document.getElementById('custReschModal')).show();
}
function openFeedbackModal(id) {
    document.getElementById('custFeedbackForm').action = SalonCRM.url('customer/appointments/' + id + '/feedback');
    new bootstrap.Modal(document.getElementById('custFeedbackModal')).show();
}
</script>
HTML;
?>
