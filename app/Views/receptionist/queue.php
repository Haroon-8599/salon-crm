<?php
$stats = $board['stats'];
$entries = $board['entries'];
$availStaff = $board['available_staff'];
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h1 class="h4 fw-bold mb-1">Live Walk-In Queue Management</h1>
        <p class="text-muted small mb-0">Auto-refreshes every 15 seconds via AJAX polling. Wait times are estimates.</p>
    </div>
    <div class="d-flex gap-2">
        <a href="<?= e(base_url('/queue-display')) ?>" target="_blank" class="btn btn-sm btn-outline-primary">Public Lobby Screen</a>
        <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#newWalkinModal">+ Add Walk-In</button>
    </div>
</div>

<!-- Live KPIs -->
<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <div class="kpi-card">
            <div><div class="kpi-label">Now Serving Token</div><div class="kpi-value text-brand-primary" id="qStatToken"><?= e($stats['current_token']) ?></div></div>
            <div class="kpi-icon bg-brand-soft text-brand-primary"><i data-lucide="hash"></i></div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="kpi-card">
            <div><div class="kpi-label">Waiting Customers</div><div class="kpi-value" id="qStatWaiting"><?= (int) $stats['waiting_count'] ?></div></div>
            <div class="kpi-icon bg-warning-subtle text-warning-emphasis"><i data-lucide="users"></i></div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="kpi-card">
            <div><div class="kpi-label">In Service Now</div><div class="kpi-value text-pink" id="qStatInService"><?= (int) $stats['in_service_count'] ?></div></div>
            <div class="kpi-icon bg-pink-subtle text-pink"><i data-lucide="scissors"></i></div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="kpi-card">
            <div><div class="kpi-label">Avg Estimated Wait</div><div class="kpi-value" id="qStatWait">~<?= (int) $stats['avg_wait_minutes'] ?>m</div><div class="kpi-sub"><?= (int) $stats['available_count'] ?> stylists free</div></div>
            <div class="kpi-icon bg-teal-soft text-teal"><i data-lucide="clock"></i></div>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-8">
        <div class="card-saas overflow-hidden">
            <div class="p-3 border-bottom d-flex justify-content-between align-items-center">
                <h2 class="h6 fw-bold mb-0">Today's Queue</h2>
                <span class="badge bg-light text-secondary border">Estimated wait times</span>
            </div>
            <div class="table-responsive">
                <table class="table table-saas" id="queueTable">
                    <thead><tr><th>Token</th><th>Customer</th><th>Priority</th><th>Stylist</th><th>Est. Wait</th><th>Status</th><th>Actions</th></tr></thead>
                    <tbody>
                    <?php if (empty($entries)): ?>
                        <tr><td colspan="7" class="text-center text-muted py-4">No walk-ins in today's queue.</td></tr>
                    <?php else: foreach ($entries as $q): ?>
                        <tr>
                            <td class="fw-bold text-brand-primary"><?= e($q['token_display']) ?></td>
                            <td>
                                <div class="fw-semibold"><?= e($q['customer_name']) ?></div>
                                <div class="text-muted" style="font-size:0.74rem;"><?= e($q['customer_phone']) ?></div>
                            </td>
                            <td><span class="badge bg-light text-dark border"><?= e(strtoupper($q['priority'])) ?></span></td>
                            <td class="small"><?= e($q['staff_name'] ?? 'Unassigned') ?></td>
                            <td class="small">~<?= (int) $q['estimated_wait_minutes'] ?> min (est.)</td>
                            <td><span class="badge rounded-pill <?= status_badge_class($q['status']) ?>"><?= e(ucwords(str_replace('_', ' ', $q['status']))) ?></span></td>
                            <td>
                                <div class="d-flex flex-wrap gap-1">
                                    <?php if ($q['status'] === 'waiting'): ?>
                                        <form method="post" action="<?= e(base_url('/receptionist/queue/' . $q['id'] . '/status')) ?>">
                                            <?= csrf_field() ?><input type="hidden" name="status" value="checked_in">
                                            <button class="btn btn-xs btn-outline-primary btn-sm py-0 px-2">Check In</button>
                                        </form>
                                    <?php endif; ?>
                                    <?php if (in_array($q['status'], ['waiting', 'checked_in'], true)): ?>
                                        <form method="post" action="<?= e(base_url('/receptionist/queue/' . $q['id'] . '/status')) ?>">
                                            <?= csrf_field() ?><input type="hidden" name="status" value="in_service">
                                            <button class="btn btn-xs btn-primary btn-sm py-0 px-2">Start</button>
                                        </form>
                                    <?php endif; ?>
                                    <?php if ($q['status'] === 'in_service'): ?>
                                        <a href="<?= e(base_url('/receptionist/pos?customer_id=' . $q['customer_id'] . '&queue_id=' . $q['id'])) ?>" class="btn btn-xs btn-success btn-sm py-0 px-2">Complete &amp; Bill</a>
                                    <?php endif; ?>
                                    <?php if ($q['status'] !== 'completed'): ?>
                                        <form method="post" action="<?= e(base_url('/receptionist/queue/' . $q['id'] . '/status')) ?>">
                                            <?= csrf_field() ?><input type="hidden" name="status" value="cancelled">
                                            <button class="btn btn-xs btn-outline-danger btn-sm py-0 px-2">Cancel</button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card-saas p-3 mb-3">
            <h2 class="h6 fw-bold mb-2">Available Stylists Now</h2>
            <?php if (empty($availStaff)): ?>
                <div class="text-muted small">All stylists are currently occupied.</div>
            <?php else: foreach ($availStaff as $as): ?>
                <div class="d-flex justify-content-between align-items-center py-2 border-bottom small">
                    <span class="fw-semibold"><?= e($as['full_name']) ?></span>
                    <span class="badge bg-success-subtle text-success"><?= e($as['designation']) ?></span>
                </div>
            <?php endforeach; endif; ?>
        </div>

        <div class="card-saas p-3">
            <h2 class="h6 fw-bold mb-2">Upcoming Today's Appointments</h2>
            <?php if (empty($upcomingAppts)): ?>
                <div class="text-muted small">No more scheduled appointments today.</div>
            <?php else: foreach ($upcomingAppts as $ua): ?>
                <div class="d-flex justify-content-between py-2 border-bottom small">
                    <div>
                        <div class="fw-semibold"><?= e($ua['customer_name']) ?></div>
                        <div class="text-muted" style="font-size:0.74rem;"><?= e($ua['staff_name'] ?: 'Any Stylist') ?></div>
                    </div>
                    <span class="fw-semibold"><?= e(format_time($ua['start_time'])) ?></span>
                </div>
            <?php endforeach; endif; ?>
        </div>
    </div>
</div>

<!-- Add Walk-In Modal -->
<div class="modal fade" id="newWalkinModal" tabindex="-1">
    <div class="modal-dialog">
        <form method="post" action="<?= e(base_url('/receptionist/queue')) ?>" class="modal-content">
            <?= csrf_field() ?>
            <div class="modal-header"><h5 class="modal-title fw-bold">Register Walk-In Customer</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Existing Customer</label>
                    <select name="customer_id" class="form-select">
                        <option value="0">-- Or register new walk-in below --</option>
                        <?php foreach ($customers as $c): ?>
                            <option value="<?= (int) $c['id'] ?>"><?= e($c['full_name']) ?> (<?= e($c['phone']) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="row g-2 mb-3 p-2 bg-light rounded-3">
                    <div class="col-6"><input type="text" name="new_customer_name" class="form-control form-control-sm" placeholder="New customer name"></div>
                    <div class="col-6"><input type="tel" name="new_customer_phone" class="form-control form-control-sm" placeholder="Mobile number"></div>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Requested Services</label>
                    <select name="service_ids[]" class="form-select" multiple size="4">
                        <?php foreach ($services as $s): ?><option value="<?= (int) $s['id'] ?>"><?= e($s['name']) ?> (<?= (int) $s['duration_minutes'] ?>m)</option><?php endforeach; ?>
                    </select>
                </div>
                <div class="row g-2">
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Assign Stylist</label>
                        <select name="staff_id" class="form-select">
                            <option value="">Next Available</option>
                            <?php foreach ($staff as $st): ?><option value="<?= (int) $st['id'] ?>"><?= e($st['full_name']) ?> (<?= e($st['availability_status']) ?>)</option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Priority</label>
                        <select name="priority" class="form-select"><option value="normal">Normal</option><option value="high">High</option><option value="vip">VIP</option></select>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary">Issue Token</button>
            </div>
        </form>
    </div>
</div>

<?php
$scriptsExtra = <<<'HTML'
<script>
setInterval(async () => {
    try {
        const res = await SalonCRM.request('receptionist/queue/poll');
        if (res.board && res.board.stats) {
            document.getElementById('qStatToken').textContent = res.board.stats.current_token;
            document.getElementById('qStatWaiting').textContent = res.board.stats.waiting_count;
            document.getElementById('qStatInService').textContent = res.board.stats.in_service_count;
            document.getElementById('qStatWait').textContent = '~' + res.board.stats.avg_wait_minutes + 'm';
        }
    } catch (e) {}
}, 15000);
</script>
HTML;
?>
