<div class="container py-5">
    <div class="text-center mb-4">
        <span class="badge bg-brand-soft text-brand-primary px-3 py-2 rounded-pill mb-2">Live Queue Status (Auto-Updating)</span>
        <h1 class="h3 fw-bold">Current Walk-In Tokens</h1>
        <p class="text-muted small">Personal customer information is hidden for privacy. Estimated wait times are approximate.</p>
    </div>

    <div class="row g-3 mb-4 justify-content-center">
        <div class="col-md-3">
            <div class="card-saas p-3 text-center">
                <div class="small text-muted">Now Serving</div>
                <div class="display-6 fw-bold text-brand-primary"><?= e($stats['current_token']) ?></div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card-saas p-3 text-center">
                <div class="small text-muted">Waiting</div>
                <div class="display-6 fw-bold"><?= (int) $stats['waiting_count'] ?></div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card-saas p-3 text-center">
                <div class="small text-muted">Est. Wait Time</div>
                <div class="display-6 fw-bold text-teal">~<?= (int) $stats['avg_wait_minutes'] ?>m</div>
            </div>
        </div>
    </div>

    <div class="card-saas overflow-hidden mx-auto" style="max-width:760px;">
        <table class="table table-saas">
            <thead><tr><th>Token</th><th>Stylist</th><th>Est. Wait</th><th>Status</th></tr></thead>
            <tbody>
            <?php if (empty($entries)): ?>
                <tr><td colspan="4" class="text-center py-4 text-muted">No active tokens in queue.</td></tr>
            <?php else: foreach ($entries as $e): ?>
                <tr>
                    <td class="fw-bold fs-5 text-brand-primary"><?= e($e['token_display']) ?></td>
                    <td><?= e($e['staff_first_name']) ?></td>
                    <td>~<?= (int) $e['estimated_wait_minutes'] ?> mins (est.)</td>
                    <td><span class="badge rounded-pill <?= status_badge_class($e['status']) ?>"><?= e(ucwords(str_replace('_', ' ', $e['status']))) ?></span></td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>
<script>setTimeout(() => window.location.reload(), 15000);</script>
