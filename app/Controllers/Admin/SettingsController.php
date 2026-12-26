<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Request;
use App\Helpers\AuditLogger;
use App\Helpers\Branding;
use App\Helpers\Uploader;
use App\Helpers\Validator;

class SettingsController extends Controller
{
    public function index(Request $request): void
    {
        $salonId = $this->salonId();
        $salon = $this->db()->fetch("SELECT * FROM salons WHERE id = ?", [$salonId]);
        $settings = $this->db()->fetch("SELECT * FROM salon_settings WHERE salon_id = ?", [$salonId]);

        $this->view('admin/settings/index', [
            'title'       => 'White-Label Branding & Settings',
            'breadcrumbs' => [['label' => 'Admin', 'url' => '/admin/dashboard'], ['label' => 'Settings']],
            'salon'       => $salon,
            'settings'    => $settings ?: Branding::defaults(),
        ]);
    }

    public function update(Request $request): void
    {
        $salonId = $this->salonId();
        $validator = new Validator();
        $clean = $validator->validate($request->all(), [
            'brand_name'      => 'required|min:2|max:140',
            'email'           => 'required|email',
            'phone'           => 'required|phone',
            'primary_color'   => 'required|color',
            'secondary_color' => 'required|color',
            'accent_color'    => 'required|color',
        ]);

        if ($validator->fails()) {
            $this->flash('error', $validator->firstError());
            $this->redirect('/admin/settings');
        }

        $current = $this->db()->fetch("SELECT * FROM salon_settings WHERE salon_id = ?", [$salonId]) ?: [];

        $logoPath = $current['logo_path'] ?? null;
        if (($up = Uploader::uploadImage($request->file('logo'), 'branding', $salonId))['uploaded']) {
            $logoPath = $up['path'];
        }
        $faviconPath = $current['favicon_path'] ?? null;
        if (($up = Uploader::uploadImage($request->file('favicon'), 'branding', $salonId))['uploaded']) {
            $faviconPath = $up['path'];
        }
        $heroPath = $current['hero_banner_path'] ?? null;
        if (($up = Uploader::uploadImage($request->file('hero_banner'), 'branding', $salonId))['uploaded']) {
            $heroPath = $up['path'];
        }
        $secBannerPath = $current['secondary_banner_path'] ?? null;
        if (($up = Uploader::uploadImage($request->file('secondary_banner'), 'branding', $salonId))['uploaded']) {
            $secBannerPath = $up['path'];
        }

        $this->db()->transaction(function ($db) use ($salonId, $clean, $request, $logoPath, $faviconPath, $heroPath, $secBannerPath) {
            $db->execute(
                "UPDATE salons SET name = ?, email = ?, phone = ?, address_line1 = ?, address_line2 = ?, city = ?, state = ?, postal_code = ?, gstin = ? WHERE id = ?",
                [
                    $clean['brand_name'],
                    $clean['email'],
                    $clean['phone'],
                    $request->input('address_line1') ?: null,
                    $request->input('address_line2') ?: null,
                    $request->input('city') ?: null,
                    $request->input('state') ?: null,
                    $request->input('postal_code') ?: null,
                    $request->input('gstin') ?: null,
                    $salonId,
                ]
            );

            $db->execute(
                "UPDATE salon_settings SET
                    brand_name = ?, tagline = ?, about_text = ?, logo_path = ?, favicon_path = ?,
                    hero_banner_path = ?, secondary_banner_path = ?,
                    primary_color = ?, secondary_color = ?, accent_color = ?,
                    currency_code = ?, currency_symbol = ?, default_tax_rate = ?, tax_label = ?,
                    split_gst_cgst_sgst = ?, prices_include_tax = ?, invoice_prefix = ?, invoice_footer_note = ?, invoice_terms = ?,
                    opening_time = ?, closing_time = ?, slot_interval_minutes = ?, booking_buffer_minutes = ?,
                    online_booking_enabled = ?, booking_requires_approval = ?, allow_partial_payment = ?,
                    cancellation_window_hours = ?, reschedule_window_hours = ?, cancellation_policy_text = ?,
                    loyalty_points_per_currency = ?, loyalty_point_value = ?, loyalty_min_redeem_points = ?,
                    vip_min_spend = ?, vip_min_visits = ?, regular_min_visits = ?, inactive_days_threshold = ?,
                    revisit_reminder_days = ?, instagram_url = ?, facebook_url = ?, whatsapp_number = ?,
                    show_public_reviews = ?
                 WHERE salon_id = ?",
                [
                    $clean['brand_name'],
                    $request->input('tagline') ?: null,
                    $request->input('about_text') ?: null,
                    $logoPath,
                    $faviconPath,
                    $heroPath,
                    $secBannerPath,
                    $clean['primary_color'],
                    $clean['secondary_color'],
                    $clean['accent_color'],
                    $request->input('currency_code', 'INR'),
                    $request->input('currency_symbol', '₹'),
                    (float) $request->input('default_tax_rate', 18.00),
                    $request->input('tax_label', 'GST'),
                    $request->input('split_gst_cgst_sgst') ? 1 : 0,
                    $request->input('prices_include_tax') ? 1 : 0,
                    strtoupper((string) $request->input('invoice_prefix', 'INV')),
                    $request->input('invoice_footer_note') ?: null,
                    $request->input('invoice_terms') ?: null,
                    substr((string) $request->input('opening_time', '09:30'), 0, 5) . ':00',
                    substr((string) $request->input('closing_time', '21:00'), 0, 5) . ':00',
                    max(10, (int) $request->input('slot_interval_minutes', 15)),
                    max(0, (int) $request->input('booking_buffer_minutes', 10)),
                    $request->input('online_booking_enabled') ? 1 : 0,
                    $request->input('booking_requires_approval') ? 1 : 0,
                    $request->input('allow_partial_payment') ? 1 : 0,
                    max(0, (int) $request->input('cancellation_window_hours', 4)),
                    max(0, (int) $request->input('reschedule_window_hours', 4)),
                    $request->input('cancellation_policy_text') ?: null,
                    (float) $request->input('loyalty_points_per_currency', 0.05),
                    (float) $request->input('loyalty_point_value', 1.00),
                    max(1, (int) $request->input('loyalty_min_redeem_points', 50)),
                    (float) $request->input('vip_min_spend', 15000),
                    max(1, (int) $request->input('vip_min_visits', 8)),
                    max(1, (int) $request->input('regular_min_visits', 3)),
                    max(7, (int) $request->input('inactive_days_threshold', 90)),
                    max(7, (int) $request->input('revisit_reminder_days', 30)),
                    $request->input('instagram_url') ?: null,
                    $request->input('facebook_url') ?: null,
                    $request->input('whatsapp_number') ?: null,
                    $request->input('show_public_reviews') ? 1 : 0,
                    $salonId,
                ]
            );
        });

        Branding::clearCache();
        AuditLogger::log($salonId, 'update_branding_settings', 'salon_settings', $salonId);
        $this->flash('success', 'Salon branding and business settings updated across all portals.');
        $this->redirect('/admin/settings');
    }

    /**
     * Safely removes seeded demonstration records before onboarding a real salon.
     * Requires owner password verification.
     */
    public function purgeDemoData(Request $request): void
    {
        $salonId = $this->salonId();
        $user = $this->authUser();
        $password = (string) $request->input('confirm_password', '');

        $dbUser = $this->db()->fetch("SELECT password_hash FROM users WHERE id = ? AND salon_id = ?", [(int) $user['id'], $salonId]);
        if (!$dbUser || !password_verify($password, $dbUser['password_hash'])) {
            $this->flash('error', 'Owner password verification failed. Demo data was not removed.');
            $this->redirect('/admin/settings');
        }

        $this->db()->transaction(function ($db) use ($salonId, $user) {
            $db->execute("DELETE FROM commission_transactions WHERE salon_id = ?", [$salonId]);
            $db->execute("DELETE FROM commission_settlements WHERE salon_id = ?", [$salonId]);
            $db->execute("DELETE FROM payments WHERE salon_id = ?", [$salonId]);
            $db->execute("DELETE FROM refunds WHERE salon_id = ?", [$salonId]);
            $db->execute("DELETE FROM invoices WHERE salon_id = ? AND is_demo = 1", [$salonId]);
            $db->execute("DELETE FROM walkin_queue WHERE salon_id = ?", [$salonId]);
            $db->execute("DELETE FROM appointments WHERE salon_id = ? AND is_demo = 1", [$salonId]);
            $db->execute("DELETE FROM loyalty_transactions WHERE salon_id = ?", [$salonId]);
            $db->execute("DELETE FROM customer_memberships WHERE salon_id = ? AND is_demo = 1", [$salonId]);
            $db->execute("DELETE FROM expenses WHERE salon_id = ? AND is_demo = 1", [$salonId]);
            $db->execute("DELETE FROM inventory_movements WHERE salon_id = ?", [$salonId]);
            $db->execute("DELETE FROM customers WHERE salon_id = ? AND is_demo = 1", [$salonId]);
            $db->execute("DELETE FROM staff WHERE salon_id = ? AND is_demo = 1", [$salonId]);
            $db->execute("DELETE FROM products WHERE salon_id = ? AND is_demo = 1", [$salonId]);
            $db->execute("DELETE FROM suppliers WHERE salon_id = ? AND is_demo = 1", [$salonId]);
            $db->execute("DELETE FROM services WHERE salon_id = ? AND is_demo = 1", [$salonId]);
            $db->execute("DELETE FROM users WHERE salon_id = ? AND is_demo = 1 AND id != ?", [$salonId, (int) $user['id']]);
            $db->execute("UPDATE salons SET is_demo = 0 WHERE id = ?", [$salonId]);
        });

        Branding::clearCache();
        AuditLogger::log($salonId, 'purge_demo_data', 'salon', $salonId);
        $this->flash('success', 'Demonstration data has been cleanly removed. Your salon workspace is ready for live onboarding.');
        $this->redirect('/admin/settings');
    }
}
