<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h1 class="h4 fw-bold mb-1">Marketing &amp; Automated Notifications</h1>
        <p class="text-muted small mb-0">
            WhatsApp: <span class="badge <?= $isLiveWa ? 'bg-success-subtle text-success' : 'bg-warning-subtle text-warning-emphasis' ?>"><?= $isLiveWa ? 'Live API Configured' : 'Simulation Mode (No API Credentials)' ?></span>
            &bull; SMS: <span class="badge <?= $isLiveSms ? 'bg-success-subtle text-success' : 'bg-warning-subtle text-warning-emphasis' ?>"><?= $isLiveSms ? 'Live API Configured' : 'Simulation Mode' ?></span>
        </p>
    </div>
    <button class="btn btn-sm btn-light border" data-bs-toggle="modal" data-bs-target="#newTplModal">+ Message Template</button>
</div>

<div class="row g-4 mb-4">
    <div class="col-lg-5">
        <div class="card-saas p-4">
            <h2 class="h6 fw-bold mb-3">Campaign Builder</h2>
            <form method="post" action="<?= e(base_url('/admin/marketing/campaigns')) ?>">
                <?= csrf_field() ?>
                <div class="mb-2"><label class="form-label small fw-semibold">Campaign Name *</label><input type="text" name="name" class="form-control form-control-sm" required></div>
                <div class="row g-2 mb-2">
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Type</label>
                        <select name="campaign_type" class="form-select form-select-sm">
                            <option value="promotional">Festival / Promo</option>
                            <option value="revisit">Revisit Reminder</option>
                            <option value="inactive_winback">Inactive Win-Back</option>
                            <option value="birthday">Birthday Offer</option>
                            <option value="membership_expiry">Membership Expiry</option>
                            <option value="feedback">Feedback Request</option>
                        </select>
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Target Segment</label>
                        <select name="target_segment" class="form-select form-select-sm">
                            <option value="all">All Active Customers</option>
                            <option value="vip">VIP Customers</option>
                            <option value="regular">Regular Customers</option>
                            <option value="inactive">Inactive Customers</option>
                            <option value="birthday_month">Birthday This Month</option>
                        </select>
                    </div>
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Channel</label>
                        <select name="channel" class="form-select form-select-sm"><option value="whatsapp">WhatsApp</option><option value="sms">SMS</option><option value="email">Email</option></select>
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Use Template</label>
                        <select class="form-select form-select-sm" onchange="if(this.value) document.getElementById('campBody').value=this.value">
                            <option value="">Custom message...</option>
                            <?php foreach ($templates as $tp): ?><option value="<?= e($tp['body']) ?>"><?= e($tp['name']) ?></option><?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Message Body * <span class="text-muted fw-normal">(Use {{name}})</span></label>
                    <textarea name="message_body" id="campBody" rows="3" class="form-control form-control-sm" required></textarea>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <select name="send_mode" class="form-select form-select-sm">
                            <option value="send_now">Send Now</option>
                            <option value="schedule">Schedule for Cron</option>
                        </select>
                    </div>
                    <div class="col-6"><input type="datetime-local" name="scheduled_at" class="form-control form-control-sm"></div>
                </div>
                <button type="submit" class="btn btn-primary btn-sm w-100">Launch / Schedule Campaign</button>
            </form>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="card-saas p-3 mb-3">
            <h2 class="h6 fw-bold mb-2">Quick WhatsApp Click-to-Chat (Manual Outreach)</h2>
            <div class="row g-2">
                <div class="col-md-6">
                    <div class="small fw-semibold text-muted mb-1">Birthdays This Month</div>
                    <?php if (empty($birthdays)): ?>
                        <div class="small text-muted">No birthdays this month.</div>
                    <?php else: foreach ($birthdays as $b):
                        $url = \App\Services\NotificationService::whatsappClickToChatUrl($b['phone'], "Happy Birthday {$b['full_name']}! Enjoy a special 20% birthday treat at " . ($brand['brand_name'] ?? 'our salon') . " this week.");
                    ?>
                        <div class="d-flex justify-content-between align-items-center py-1 border-bottom small">
                            <span><?= e($b['full_name']) ?></span>
                            <a href="<?= e($url) ?>" target="_blank" rel="noopener" class="btn btn-xs btn-success btn-sm py-0 px-2">WhatsApp</a>
                        </div>
                    <?php endforeach; endif; ?>
                </div>
                <div class="col-md-6">
                    <div class="small fw-semibold text-muted mb-1">Expiring Memberships</div>
                    <?php if (empty($expiring)): ?>
                        <div class="small text-muted">No memberships expiring in 15 days.</div>
                    <?php else: foreach ($expiring as $ex):
                        $url = \App\Services\NotificationService::whatsappClickToChatUrl($ex['phone'], "Hi {$ex['full_name']}, your {$ex['plan_name']} membership expires on " . format_date($ex['end_date']) . ". Renew today to keep enjoying priority benefits!");
                    ?>
                        <div class="d-flex justify-content-between align-items-center py-1 border-bottom small">
                            <span><?= e($ex['full_name']) ?></span>
                            <a href="<?= e($url) ?>" target="_blank" rel="noopener" class="btn btn-xs btn-success btn-sm py-0 px-2">Remind</a>
                        </div>
                    <?php endforeach; endif; ?>
                </div>
            </div>
        </div>

        <div class="card-saas overflow-hidden">
            <div class="p-3 border-bottom fw-bold small">Campaign History</div>
            <table class="table table-saas">
                <thead><tr><th>Campaign</th><th>Segment</th><th>Channel</th><th>Delivered</th><th>Status</th></tr></thead>
                <tbody>
                <?php foreach ($campaigns as $cp): ?>
                    <tr>
                        <td class="small fw-semibold"><?= e($cp['name']) ?></td>
                        <td class="small"><?= e(strtoupper($cp['target_segment'])) ?></td>
                        <td class="small"><?= e(strtoupper($cp['channel'])) ?></td>
                        <td class="small"><?= (int) $cp['delivered_count'] ?> / <?= (int) $cp['recipient_count'] ?></td>
                        <td><span class="badge rounded-pill <?= status_badge_class($cp['status']) ?>"><?= e(ucfirst($cp['status'])) ?></span></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="card-saas overflow-hidden">
    <div class="p-3 border-bottom fw-bold small">Notification Delivery Logs</div>
    <div class="table-responsive">
        <table class="table table-saas">
            <thead><tr><th>Time</th><th>Event</th><th>Recipient</th><th>Channel</th><th>Mode</th><th>Status</th></tr></thead>
            <tbody>
            <?php foreach ($logs as $lg): ?>
                <tr>
                    <td class="small"><?= e(format_date($lg['sent_at'], 'd M, h:i A')) ?></td>
                    <td class="small"><?= e($lg['event_type']) ?></td>
                    <td class="small"><?= e($lg['customer_name'] ?: $lg['recipient']) ?></td>
                    <td class="small"><?= e(strtoupper($lg['channel'])) ?></td>
                    <td><span class="badge bg-light text-dark border"><?= e(ucfirst($lg['delivery_mode'])) ?></span></td>
                    <td><span class="badge rounded-pill <?= status_badge_class($lg['status']) ?>"><?= e(ucfirst($lg['status'])) ?></span></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="modal fade" id="newTplModal" tabindex="-1">
    <div class="modal-dialog">
        <form method="post" action="<?= e(base_url('/admin/marketing/templates')) ?>" class="modal-content">
            <?= csrf_field() ?>
            <div class="modal-header"><h5 class="modal-title fw-bold">Save Message Template</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="mb-2"><label class="form-label small fw-semibold">Template Name</label><input type="text" name="name" class="form-control" required></div>
                <div class="mb-2"><label class="form-label small fw-semibold">Channel</label><select name="channel" class="form-select"><option value="whatsapp">WhatsApp</option><option value="sms">SMS</option><option value="email">Email</option></select></div>
                <div><label class="form-label small fw-semibold">Body</label><textarea name="body" rows="3" class="form-control" required></textarea></div>
            </div>
            <div class="modal-footer"><button type="submit" class="btn btn-primary btn-sm">Save Template</button></div>
        </form>
    </div>
</div>
