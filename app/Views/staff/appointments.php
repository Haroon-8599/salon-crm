<div class="mb-4">
    <h1 class="h4 fw-bold mb-1">Assigned Services &amp; Completion</h1>
    <p class="text-muted small mb-0">Start services, record consumed salon products, add service notes and complete visits.</p>
</div>

<?php if (empty($appointments)): ?>
    <div class="card-saas p-5 text-center text-muted">No recent or upcoming appointments assigned to you.</div>
<?php else: foreach ($appointments as $ap): ?>
    <div class="card-saas p-4 mb-3">
        <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
            <div>
                <div class="d-flex align-items-center gap-2">
                    <h2 class="h6 fw-bold mb-0"><?= e($ap['customer_name']) ?></h2>
                    <span class="badge rounded-pill <?= status_badge_class($ap['status']) ?>"><?= e(ucwords(str_replace('_', ' ', $ap['status']))) ?></span>
                </div>
                <div class="small text-muted mt-1">
                    <?= e($ap['booking_ref']) ?> &bull; <?= e(format_date($ap['appointment_date'])) ?> at <?= e(format_time($ap['start_time'])) ?> (<?= (int) $ap['total_duration_minutes'] ?> mins)
                </div>
                <?php if (!empty($ap['service_preferences'])): ?>
                    <div class="small text-info-emphasis mt-1">Client Preference: <?= e($ap['service_preferences']) ?></div>
                <?php endif; ?>
            </div>

            <div class="d-flex flex-wrap gap-2">
                <?php if (in_array($ap['status'], ['booked', 'confirmed', 'checked_in', 'waiting'], true)): ?>
                    <form method="post" action="<?= e(base_url('/staff/appointments/' . $ap['id'] . '/start')) ?>">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn btn-sm btn-primary">Start Service</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>

        <div class="mb-3">
            <div class="small fw-bold text-muted mb-1">Services:</div>
            <div class="d-flex flex-wrap gap-2">
                <?php foreach ($ap['services'] as $srv): ?>
                    <span class="badge bg-light text-dark border px-3 py-2"><?= e($srv['service_name']) ?> (<?= (int) $srv['duration_minutes'] ?>m)</span>
                <?php endforeach; ?>
            </div>
        </div>

        <?php if (!empty($ap['consumptions'])): ?>
            <div class="mb-3 small">
                <strong>Products Recorded:</strong>
                <?php foreach ($ap['consumptions'] as $c): ?>
                    <span class="badge bg-teal-soft text-teal me-1"><?= e($c['product_name']) ?>: <?= (float) $c['quantity'] ?> <?= e($c['measurement_unit']) ?></span>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <?php if (!in_array($ap['status'], ['completed', 'cancelled', 'no_show'], true)): ?>
            <div class="row g-3 pt-3 border-top">
                <div class="col-md-5">
                    <form method="post" action="<?= e(base_url('/staff/appointments/' . $ap['id'] . '/consumption')) ?>" class="d-flex gap-2">
                        <?= csrf_field() ?>
                        <select name="product_id" class="form-select form-select-sm" required>
                            <option value="">Record product used...</option>
                            <?php foreach ($consumables as $pr): ?>
                                <option value="<?= (int) $pr['id'] ?>"><?= e($pr['name']) ?> (<?= (float) $pr['available_quantity'] ?> <?= e($pr['measurement_unit']) ?>)</option>
                            <?php endforeach; ?>
                        </select>
                        <input type="number" step="0.01" min="0.01" name="quantity" class="form-control form-control-sm" style="max-width:90px;" placeholder="Qty" required>
                        <button type="submit" class="btn btn-sm btn-outline-primary">Deduct</button>
                    </form>
                </div>

                <div class="col-md-4">
                    <form method="post" action="<?= e(base_url('/staff/appointments/' . $ap['id'] . '/complete')) ?>" class="d-flex gap-2">
                        <?= csrf_field() ?>
                        <input type="text" name="notes" class="form-control form-control-sm" placeholder="Service notes (formula/feedback)...">
                        <button type="submit" class="btn btn-sm btn-success text-nowrap">Complete Service</button>
                    </form>
                </div>

                <div class="col-md-3">
                    <form method="post" action="<?= e(base_url('/staff/appointments/' . $ap['id'] . '/issue')) ?>" class="d-flex gap-1">
                        <?= csrf_field() ?>
                        <select name="issue_type" class="form-select form-select-sm" style="max-width:110px;">
                            <option value="delay">Delay</option>
                            <option value="reassignment">Reassign</option>
                        </select>
                        <input type="text" name="reason" class="form-control form-control-sm" placeholder="Reason..." required>
                        <button type="submit" class="btn btn-sm btn-outline-warning">Send</button>
                    </form>
                </div>
            </div>
        <?php endif; ?>
    </div>
<?php endforeach; endif; ?>
