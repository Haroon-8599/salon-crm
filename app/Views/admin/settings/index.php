<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h4 fw-bold mb-1">White-Label Branding &amp; Business Settings</h1>
        <p class="text-muted small mb-0">Customize your salon identity, colours, invoices, booking policies and loyalty rules.</p>
    </div>
</div>

<form method="post" action="<?= e(base_url('/admin/settings')) ?>" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <div class="row g-4">
        <div class="col-lg-6">
            <div class="card-saas p-4 h-100">
                <h2 class="h6 fw-bold mb-3">Business Identity &amp; Contact</h2>
                <div class="row g-3">
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Salon Brand Name *</label>
                        <input type="text" name="brand_name" value="<?= e($settings['brand_name'] ?? $salon['name'] ?? 'Salon CRM') ?>" class="form-control" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Tagline</label>
                        <input type="text" name="tagline" value="<?= e($settings['tagline'] ?? '') ?>" class="form-control">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Business Email *</label>
                        <input type="email" name="email" value="<?= e($salon['email'] ?? '') ?>" class="form-control" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Contact Phone *</label>
                        <input type="tel" name="phone" value="<?= e($salon['phone'] ?? '') ?>" class="form-control" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Address Line 1</label>
                        <input type="text" name="address_line1" value="<?= e($salon['address_line1'] ?? '') ?>" class="form-control">
                    </div>
                    <div class="col-md-4"><label class="form-label small fw-semibold">City</label><input type="text" name="city" value="<?= e($salon['city'] ?? '') ?>" class="form-control"></div>
                    <div class="col-md-4"><label class="form-label small fw-semibold">State</label><input type="text" name="state" value="<?= e($salon['state'] ?? '') ?>" class="form-control"></div>
                    <div class="col-md-4"><label class="form-label small fw-semibold">Postal Code</label><input type="text" name="postal_code" value="<?= e($salon['postal_code'] ?? '') ?>" class="form-control"></div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">About Salon (Public Portal)</label>
                        <textarea name="about_text" rows="2" class="form-control"><?= e($settings['about_text'] ?? '') ?></textarea>
                    </div>
                    <div class="col-md-4"><label class="form-label small fw-semibold">Instagram URL</label><input type="url" name="instagram_url" value="<?= e($settings['instagram_url'] ?? '') ?>" class="form-control"></div>
                    <div class="col-md-4"><label class="form-label small fw-semibold">Facebook URL</label><input type="url" name="facebook_url" value="<?= e($settings['facebook_url'] ?? '') ?>" class="form-control"></div>
                    <div class="col-md-4"><label class="form-label small fw-semibold">WhatsApp Number</label><input type="text" name="whatsapp_number" value="<?= e($settings['whatsapp_number'] ?? '') ?>" class="form-control"></div>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card-saas p-4 h-100">
                <h2 class="h6 fw-bold mb-3">Visual Theme, Logos &amp; Banners</h2>
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Primary Colour</label>
                        <input type="color" name="primary_color" value="<?= e($settings['primary_color'] ?? '#6D28D9') ?>" class="form-control form-control-color w-100">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Secondary Colour</label>
                        <input type="color" name="secondary_color" value="<?= e($settings['secondary_color'] ?? '#EC4899') ?>" class="form-control form-control-color w-100">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Accent Colour</label>
                        <input type="color" name="accent_color" value="<?= e($settings['accent_color'] ?? '#14B8A6') ?>" class="form-control form-control-color w-100">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Salon Logo (PNG/WebP/JPG)</label>
                        <input type="file" name="logo" accept="image/*" class="form-control form-control-sm">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Favicon (ICO/PNG)</label>
                        <input type="file" name="favicon" accept="image/*" class="form-control form-control-sm">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Public Hero Banner</label>
                        <input type="file" name="hero_banner" accept="image/*" class="form-control form-control-sm">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Secondary Lounge Banner</label>
                        <input type="file" name="secondary_banner" accept="image/*" class="form-control form-control-sm">
                    </div>
                    <div class="col-md-4"><label class="form-label small fw-semibold">Opening Time</label><input type="time" name="opening_time" value="<?= substr($settings['opening_time'] ?? '09:30:00', 0, 5) ?>" class="form-control"></div>
                    <div class="col-md-4"><label class="form-label small fw-semibold">Closing Time</label><input type="time" name="closing_time" value="<?= substr($settings['closing_time'] ?? '21:00:00', 0, 5) ?>" class="form-control"></div>
                    <div class="col-md-4"><label class="form-label small fw-semibold">Slot Interval (min)</label><input type="number" name="slot_interval_minutes" value="<?= (int) ($settings['slot_interval_minutes'] ?? 15) ?>" class="form-control"></div>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card-saas p-4">
                <h2 class="h6 fw-bold mb-3">Currency, Tax &amp; Invoice Branding</h2>
                <div class="row g-3">
                    <div class="col-md-3"><label class="form-label small fw-semibold">Currency</label><input type="text" name="currency_code" value="<?= e($settings['currency_code'] ?? 'INR') ?>" class="form-control"></div>
                    <div class="col-md-3"><label class="form-label small fw-semibold">Symbol</label><input type="text" name="currency_symbol" value="<?= e($settings['currency_symbol'] ?? '₹') ?>" class="form-control"></div>
                    <div class="col-md-3"><label class="form-label small fw-semibold">Tax Label</label><input type="text" name="tax_label" value="<?= e($settings['tax_label'] ?? 'GST') ?>" class="form-control"></div>
                    <div class="col-md-3"><label class="form-label small fw-semibold">Default Tax %</label><input type="number" step="0.01" name="default_tax_rate" value="<?= e($settings['default_tax_rate'] ?? '18.00') ?>" class="form-control"></div>
                    <div class="col-md-6"><label class="form-label small fw-semibold">GSTIN</label><input type="text" name="gstin" value="<?= e($salon['gstin'] ?? '') ?>" class="form-control"></div>
                    <div class="col-md-6"><label class="form-label small fw-semibold">Invoice Prefix</label><input type="text" name="invoice_prefix" value="<?= e($settings['invoice_prefix'] ?? 'INV') ?>" class="form-control"></div>
                    <div class="col-12">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" name="split_gst_cgst_sgst" value="1" <?= !empty($settings['split_gst_cgst_sgst']) ? 'checked' : '' ?>>
                            <label class="form-check-label small">Split GST into CGST &amp; SGST on printed invoices</label>
                        </div>
                        <div class="form-check form-switch mt-1">
                            <input class="form-check-input" type="checkbox" name="prices_include_tax" value="1" <?= !empty($settings['prices_include_tax']) ? 'checked' : '' ?>>
                            <label class="form-check-label small">Menu prices are tax-inclusive (extract GST from price)</label>
                        </div>
                        <div class="form-check form-switch mt-1">
                            <input class="form-check-input" type="checkbox" name="allow_partial_payment" value="1" <?= !empty($settings['allow_partial_payment']) ? 'checked' : '' ?>>
                            <label class="form-check-label small">Allow partial payments at POS</label>
                        </div>
                    </div>
                    <div class="col-12"><label class="form-label small fw-semibold">Invoice Footer Note</label><input type="text" name="invoice_footer_note" value="<?= e($settings['invoice_footer_note'] ?? '') ?>" class="form-control"></div>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card-saas p-4">
                <h2 class="h6 fw-bold mb-3">Booking, Loyalty &amp; CRM Segmentation Rules</h2>
                <div class="row g-3">
                    <div class="col-md-4"><label class="form-label small fw-semibold">Buffer (min)</label><input type="number" name="booking_buffer_minutes" value="<?= (int) ($settings['booking_buffer_minutes'] ?? 10) ?>" class="form-control"></div>
                    <div class="col-md-4"><label class="form-label small fw-semibold">Cancel Window (hrs)</label><input type="number" name="cancellation_window_hours" value="<?= (int) ($settings['cancellation_window_hours'] ?? 4) ?>" class="form-control"></div>
                    <div class="col-md-4"><label class="form-label small fw-semibold">Reschedule (hrs)</label><input type="number" name="reschedule_window_hours" value="<?= (int) ($settings['reschedule_window_hours'] ?? 4) ?>" class="form-control"></div>
                    <div class="col-md-4"><label class="form-label small fw-semibold">VIP Min Spend</label><input type="number" name="vip_min_spend" value="<?= e($settings['vip_min_spend'] ?? 15000) ?>" class="form-control"></div>
                    <div class="col-md-4"><label class="form-label small fw-semibold">VIP Min Visits</label><input type="number" name="vip_min_visits" value="<?= (int) ($settings['vip_min_visits'] ?? 8) ?>" class="form-control"></div>
                    <div class="col-md-4"><label class="form-label small fw-semibold">Inactive Days</label><input type="number" name="inactive_days_threshold" value="<?= (int) ($settings['inactive_days_threshold'] ?? 90) ?>" class="form-control"></div>
                    <div class="col-md-4"><label class="form-label small fw-semibold">Pts per 1 Unit</label><input type="number" step="0.001" name="loyalty_points_per_currency" value="<?= e($settings['loyalty_points_per_currency'] ?? 0.05) ?>" class="form-control"></div>
                    <div class="col-md-4"><label class="form-label small fw-semibold">1 Pt Value</label><input type="number" step="0.01" name="loyalty_point_value" value="<?= e($settings['loyalty_point_value'] ?? 1.00) ?>" class="form-control"></div>
                    <div class="col-md-4"><label class="form-label small fw-semibold">Min Redeem Pts</label><input type="number" name="loyalty_min_redeem_points" value="<?= (int) ($settings['loyalty_min_redeem_points'] ?? 50) ?>" class="form-control"></div>
                    <div class="col-12">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" name="online_booking_enabled" value="1" <?= !empty($settings['online_booking_enabled']) ? 'checked' : '' ?>>
                            <label class="form-check-label small">Enable public online booking</label>
                        </div>
                        <div class="form-check form-switch mt-1">
                            <input class="form-check-input" type="checkbox" name="booking_requires_approval" value="1" <?= !empty($settings['booking_requires_approval']) ? 'checked' : '' ?>>
                            <label class="form-check-label small">Require receptionist approval for online bookings</label>
                        </div>
                        <div class="form-check form-switch mt-1">
                            <input class="form-check-input" type="checkbox" name="show_public_reviews" value="1" <?= !empty($settings['show_public_reviews']) ? 'checked' : '' ?>>
                            <label class="form-check-label small">Show customer reviews on public salon website</label>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="mt-4 d-flex justify-content-end">
        <button type="submit" class="btn btn-primary px-5 py-2">Save All Branding &amp; Settings</button>
    </div>
</form>

<?php if (!empty($salon['is_demo'])): ?>
<div class="card-saas p-4 mt-4 border-danger">
    <h2 class="h6 fw-bold text-danger mb-2">Remove Demonstration Data</h2>
    <p class="small text-muted mb-3">
        Before onboarding a real salon client, safely remove all seeded demonstration customers, appointments, invoices, services, products and demo staff accounts. Your owner account and branding settings will be preserved.
    </p>
    <form method="post" action="<?= e(base_url('/admin/settings/purge-demo')) ?>" class="row g-2 align-items-center" data-confirm="This will permanently delete all demonstration records marked as demo data. Continue?" data-confirm-title="Purge Demo Data">
        <?= csrf_field() ?>
        <div class="col-md-4">
            <input type="password" name="confirm_password" class="form-control form-control-sm" placeholder="Enter your owner password to confirm" required>
        </div>
        <div class="col-auto">
            <button type="submit" class="btn btn-sm btn-danger">Remove Demo Data</button>
        </div>
    </form>
</div>
<?php endif; ?>
