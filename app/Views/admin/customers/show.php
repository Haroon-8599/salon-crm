<?php $sym = $brand['currency_symbol'] ?? '₹'; ?>
<div class="card-saas p-4 mb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div class="d-flex align-items-center gap-3">
            <span class="avatar-circle lg"><?= e(strtoupper(substr($customer['full_name'], 0, 2))) ?></span>
            <div>
                <div class="d-flex align-items-center gap-2">
                    <h1 class="h4 fw-bold mb-0"><?= e($customer['full_name']) ?></h1>
                    <span class="badge rounded-pill <?= status_badge_class($customer['segment']) ?>"><?= e(strtoupper($customer['segment'])) ?></span>
                    <?php if ($customer['status'] === 'archived'): ?>
                        <span class="badge bg-secondary">Archived</span>
                    <?php endif; ?>
                </div>
                <div class="text-muted small mt-1">
                    <?= e($customer['customer_code']) ?> &bull; <?= e($customer['phone']) ?>
                    <?= $customer['email'] ? ' &bull; ' . e($customer['email']) : '' ?>
                </div>
            </div>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="<?= e(base_url('/receptionist/pos?customer_id=' . $customer['id'])) ?>" class="btn btn-sm btn-primary">Create Bill</a>
            <form method="post" action="<?= e(base_url('/admin/customers/' . $customer['id'] . '/toggle-archive')) ?>">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn-sm btn-outline-secondary">
                    <?= $customer['status'] === 'active' ? 'Archive Customer' : 'Reactivate Customer' ?>
                </button>
            </form>
        </div>
    </div>

    <div class="row g-3 mt-3 pt-3 border-top">
        <div class="col-6 col-md-3">
            <div class="text-muted small">Total Visits</div>
            <div class="h5 fw-bold mb-0"><?= (int) $customer['total_visits'] ?></div>
        </div>
        <div class="col-6 col-md-3">
            <div class="text-muted small">Lifetime Spend</div>
            <div class="h5 fw-bold mb-0"><?= e(format_money($customer['lifetime_spend'], $sym)) ?></div>
        </div>
        <div class="col-6 col-md-3">
            <div class="text-muted small">Loyalty Points</div>
            <div class="h5 fw-bold mb-0 text-brand-primary"><?= (int) $customer['loyalty_points'] ?> pts</div>
        </div>
        <div class="col-6 col-md-3">
            <div class="text-muted small">Preferred Stylist</div>
            <div class="h6 fw-bold mb-0"><?= e($customer['preferred_staff_name'] ?? 'None') ?></div>
        </div>
    </div>
</div>

<!-- Tabbed CRM Profile -->
<ul class="nav nav-tabs mb-3" role="tablist">
    <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tabProfile" type="button">Personal &amp; Preferences</button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabAppts" type="button">Appointments (<?= count($appointments) ?>)</button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabBilling" type="button">Invoices &amp; Payments</button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabLoyalty" type="button">Memberships &amp; Loyalty</button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabClinical" type="button">Consents, Notes &amp; Photos</button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabFeedback" type="button">Feedback (<?= count($feedback) ?>)</button></li>
</ul>

<div class="tab-content">
    <div class="tab-pane fade show active" id="tabProfile">
        <div class="card-saas p-4">
            <h2 class="h6 fw-bold mb-3">Update Customer Information</h2>
            <form method="post" action="<?= e(base_url('/admin/customers/' . $customer['id'] . '/update')) ?>" class="row g-3">
                <?= csrf_field() ?>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Full Name</label>
                    <input type="text" name="full_name" value="<?= e($customer['full_name']) ?>" class="form-control" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Mobile Number</label>
                    <input type="tel" name="phone" value="<?= e($customer['phone']) ?>" class="form-control" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Email</label>
                    <input type="email" name="email" value="<?= e($customer['email'] ?? '') ?>" class="form-control">
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold">Gender</label>
                    <select name="gender" class="form-select">
                        <option value="female" <?= $customer['gender'] === 'female' ? 'selected' : '' ?>>Female</option>
                        <option value="male" <?= $customer['gender'] === 'male' ? 'selected' : '' ?>>Male</option>
                        <option value="other" <?= $customer['gender'] === 'other' ? 'selected' : '' ?>>Other</option>
                        <option value="prefer_not_to_say" <?= $customer['gender'] === 'prefer_not_to_say' ? 'selected' : '' ?>>Prefer not to say</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold">Birthday</label>
                    <input type="date" name="date_of_birth" value="<?= e($customer['date_of_birth'] ?? '') ?>" class="form-control">
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold">Anniversary</label>
                    <input type="date" name="anniversary_date" value="<?= e($customer['anniversary_date'] ?? '') ?>" class="form-control">
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold">Preferred Stylist</label>
                    <select name="preferred_staff_id" class="form-select">
                        <option value="">None</option>
                        <?php foreach ($staffList as $st): ?>
                            <option value="<?= (int) $st['id'] ?>" <?= (int) $customer['preferred_staff_id'] === (int) $st['id'] ? 'selected' : '' ?>><?= e($st['full_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Address</label>
                    <input type="text" name="address" value="<?= e($customer['address'] ?? '') ?>" class="form-control">
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Preferred Services</label>
                    <input type="text" name="preferred_services" value="<?= e($customer['preferred_services'] ?? '') ?>" class="form-control">
                </div>
                <div class="col-12">
                    <label class="form-label small fw-semibold">Service Preferences</label>
                    <textarea name="service_preferences" rows="2" class="form-control"><?= e($customer['service_preferences'] ?? '') ?></textarea>
                </div>
                <div class="col-12">
                    <button type="submit" class="btn btn-primary btn-sm px-4">Save Changes</button>
                </div>
            </form>
        </div>
    </div>

    <div class="tab-pane fade" id="tabAppts">
        <div class="card-saas overflow-hidden">
            <table class="table table-saas">
                <thead><tr><th>Ref</th><th>Date &amp; Time</th><th>Services</th><th>Stylist</th><th>Status</th><th>Est. Total</th></tr></thead>
                <tbody>
                <?php if (empty($appointments)): ?>
                    <tr><td colspan="6" class="text-center py-4 text-muted">No appointment history.</td></tr>
                <?php else: foreach ($appointments as $ap): ?>
                    <tr>
                        <td class="fw-semibold"><?= e($ap['booking_ref']) ?></td>
                        <td class="small"><?= e(format_date($ap['appointment_date'])) ?> <?= e(format_time($ap['start_time'])) ?></td>
                        <td class="small"><?= e($ap['services_list'] ?: '—') ?></td>
                        <td class="small"><?= e($ap['staff_name'] ?? '—') ?></td>
                        <td><span class="badge rounded-pill <?= status_badge_class($ap['status']) ?>"><?= e($ap['status']) ?></span></td>
                        <td class="fw-semibold"><?= e(format_money($ap['estimated_total'], $sym)) ?></td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="tab-pane fade" id="tabBilling">
        <div class="row g-3">
            <div class="col-lg-7">
                <div class="card-saas overflow-hidden">
                    <div class="p-3 border-bottom fw-bold small">Invoices</div>
                    <table class="table table-saas">
                        <thead><tr><th>Invoice</th><th>Date</th><th>Total</th><th>Paid</th><th>Status</th></tr></thead>
                        <tbody>
                        <?php foreach ($invoices as $inv): ?>
                            <tr>
                                <td><a href="<?= e(base_url('/receptionist/invoices/' . $inv['id'])) ?>" class="fw-semibold"><?= e($inv['invoice_number']) ?></a></td>
                                <td class="small"><?= e(format_date($inv['invoice_date'])) ?></td>
                                <td class="fw-semibold"><?= e(format_money($inv['total_amount'], $sym)) ?></td>
                                <td class="small"><?= e(format_money($inv['paid_amount'], $sym)) ?></td>
                                <td><span class="badge rounded-pill <?= status_badge_class($inv['payment_status']) ?>"><?= e($inv['payment_status']) ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="col-lg-5">
                <div class="card-saas overflow-hidden">
                    <div class="p-3 border-bottom fw-bold small">Payment History</div>
                    <table class="table table-saas">
                        <thead><tr><th>Invoice</th><th>Method</th><th>Amount</th><th>Date</th></tr></thead>
                        <tbody>
                        <?php foreach ($payments as $p): ?>
                            <tr>
                                <td class="small fw-semibold"><?= e($p['invoice_number']) ?></td>
                                <td class="small"><?= e(strtoupper($p['payment_method'])) ?></td>
                                <td class="fw-semibold"><?= e(format_money($p['amount'], $sym)) ?></td>
                                <td class="small text-muted"><?= e(format_date($p['paid_at'])) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="tab-pane fade" id="tabLoyalty">
        <div class="row g-3">
            <div class="col-lg-5">
                <div class="card-saas p-3">
                    <h3 class="h6 fw-bold mb-3">Memberships</h3>
                    <?php if (empty($memberships)): ?>
                        <div class="text-muted small">No memberships purchased.</div>
                    <?php else: foreach ($memberships as $m): ?>
                        <div class="border rounded-3 p-3 mb-2">
                            <div class="d-flex justify-content-between">
                                <span class="fw-bold"><?= e($m['plan_name']) ?></span>
                                <span class="badge rounded-pill <?= status_badge_class($m['status']) ?>"><?= e($m['status']) ?></span>
                            </div>
                            <div class="small text-muted mt-1"><?= e($m['membership_code']) ?> &bull; Valid until <?= e(format_date($m['end_date'])) ?></div>
                            <div class="small mt-1">Discount: <?= (float) $m['service_discount_percent'] ?>% &bull; Complimentary left: <?= (int) $m['remaining_sessions'] ?></div>
                        </div>
                    <?php endforeach; endif; ?>
                </div>
            </div>
            <div class="col-lg-7">
                <div class="card-saas overflow-hidden">
                    <div class="p-3 border-bottom fw-bold small">Loyalty Points Ledger</div>
                    <table class="table table-saas">
                        <thead><tr><th>Date</th><th>Type</th><th>Points</th><th>Balance</th><th>Description</th></tr></thead>
                        <tbody>
                        <?php foreach ($loyaltyLedger as $lt): ?>
                            <tr>
                                <td class="small"><?= e(format_date($lt['created_at'])) ?></td>
                                <td><span class="badge bg-light text-dark border"><?= e($lt['transaction_type']) ?></span></td>
                                <td class="fw-bold <?= $lt['points'] >= 0 ? 'text-success' : 'text-danger' ?>"><?= $lt['points'] >= 0 ? '+' . $lt['points'] : $lt['points'] ?></td>
                                <td class="small"><?= (int) $lt['balance_after'] ?></td>
                                <td class="small text-muted"><?= e($lt['description']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="tab-pane fade" id="tabClinical">
        <div class="row g-3">
            <div class="col-lg-4">
                <div class="card-saas p-3">
                    <h3 class="h6 fw-bold mb-2">Customer Consents</h3>
                    <p class="text-muted small">Consent is enforced before storing sensitive treatment notes, photos, or marketing messages.</p>
                    <form method="post" action="<?= e(base_url('/admin/customers/' . $customer['id'] . '/consents')) ?>">
                        <?= csrf_field() ?>
                        <?php
                        $consentLabels = [
                            'treatment_notes'     => 'Treatment & allergy notes storage',
                            'before_after_photos' => 'Before & after photography',
                            'marketing_whatsapp'  => 'WhatsApp offers & reminders',
                            'marketing_sms'       => 'SMS reminders & campaigns',
                            'marketing_email'     => 'Email newsletters & invoices',
                        ];
                        foreach ($consentLabels as $key => $label): ?>
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="checkbox" name="consent_<?= $key ?>" value="1" id="c_<?= $key ?>" <?= !empty($consents[$key]) ? 'checked' : '' ?>>
                                <label class="form-check-label small" for="c_<?= $key ?>"><?= e($label) ?></label>
                            </div>
                        <?php endforeach; ?>
                        <button type="submit" class="btn btn-sm btn-primary mt-2 w-100">Save Consents</button>
                    </form>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="card-saas p-3">
                    <h3 class="h6 fw-bold mb-2">Treatment &amp; Service Notes</h3>
                    <form method="post" action="<?= e(base_url('/admin/customers/' . $customer['id'] . '/notes')) ?>" class="mb-3">
                        <?= csrf_field() ?>
                        <select name="note_type" class="form-select form-select-sm mb-2">
                            <option value="general">General Preference</option>
                            <option value="treatment">Treatment Formula (Requires Consent)</option>
                            <option value="allergy">Allergy / Sensitivity (Requires Consent)</option>
                        </select>
                        <textarea name="note" rows="2" class="form-control form-control-sm mb-2" placeholder="Record note..." required></textarea>
                        <button type="submit" class="btn btn-sm btn-outline-primary w-100">Add Note</button>
                    </form>
                    <?php foreach ($notes as $n): ?>
                        <div class="border rounded-2 p-2 mb-2 small">
                            <div class="d-flex justify-content-between">
                                <span class="badge bg-light text-dark border"><?= e($n['note_type']) ?></span>
                                <span class="text-muted" style="font-size:0.72rem;"><?= e(format_date($n['created_at'])) ?></span>
                            </div>
                            <div class="mt-1"><?= e($n['note']) ?></div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="card-saas p-3">
                    <h3 class="h6 fw-bold mb-2">Before &amp; After Photos</h3>
                    <form method="post" action="<?= e(base_url('/admin/customers/' . $customer['id'] . '/photos')) ?>" enctype="multipart/form-data" class="mb-3">
                        <?= csrf_field() ?>
                        <select name="photo_type" class="form-select form-select-sm mb-2">
                            <option value="before">Before</option>
                            <option value="after">After</option>
                        </select>
                        <input type="file" name="photo" accept="image/*" class="form-control form-control-sm mb-2" required>
                        <input type="text" name="caption" class="form-control form-control-sm mb-2" placeholder="Caption (optional)">
                        <button type="submit" class="btn btn-sm btn-outline-primary w-100">Upload Photo</button>
                    </form>
                    <div class="row g-2">
                        <?php foreach ($photos as $ph): ?>
                            <div class="col-6">
                                <img src="<?= e(base_url('/secure-file/customer-photo/' . $ph['id'])) ?>" class="img-fluid rounded-2 border" alt="<?= e($ph['photo_type']) ?>">
                                <div class="text-muted mt-1" style="font-size:0.7rem;"><?= e(ucfirst($ph['photo_type'])) ?> &bull; <?= e($ph['caption'] ?? '') ?></div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="tab-pane fade" id="tabFeedback">
        <div class="card-saas p-3">
            <?php if (empty($feedback)): ?>
                <div class="text-muted small">No feedback submitted by this customer yet.</div>
            <?php else: foreach ($feedback as $fb): ?>
                <div class="border-bottom py-2">
                    <div class="fw-semibold small"><?= (int) $fb['rating'] ?>/5 Stars &bull; Stylist: <?= e($fb['staff_name'] ?? 'General') ?></div>
                    <div class="small text-muted"><?= e($fb['review_text'] ?? '') ?></div>
                </div>
            <?php endforeach; endif; ?>
        </div>
    </div>
</div>
