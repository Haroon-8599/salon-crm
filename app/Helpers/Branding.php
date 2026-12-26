<?php
declare(strict_types=1);

namespace App\Helpers;

use App\Core\Database;
use App\Core\Session;

class Branding
{
    private static ?array $cached = null;

    public static function defaults(): array
    {
        return [
            'salon_id'                  => 1,
            'salon_name'                => 'Salon CRM',
            'brand_name'                => 'Salon CRM',
            'slug'                      => env('DEFAULT_SALON_SLUG', 'the-style-studio'),
            'tagline'                   => 'Modern Salon & Beauty Experience',
            'about_text'                => 'Experience precision hair styling, rejuvenating spa rituals and personalized beauty care.',
            'logo_path'                 => 'assets/images/brand/logo-default.svg',
            'favicon_path'              => 'assets/images/brand/favicon.svg',
            'hero_banner_path'          => 'assets/images/salon/hero-salon.webp',
            'secondary_banner_path'     => 'assets/images/salon/interior-lounge.webp',
            'primary_color'             => '#6D28D9',
            'secondary_color'           => '#EC4899',
            'accent_color'              => '#14B8A6',
            'currency_code'             => 'INR',
            'currency_symbol'           => '₹',
            'default_tax_rate'          => 18.00,
            'tax_label'                 => 'GST',
            'split_gst_cgst_sgst'       => 1,
            'invoice_prefix'            => 'INV',
            'invoice_footer_note'       => 'Thank you for visiting us! We look forward to pampering you again.',
            'invoice_terms'             => 'Services once rendered are non-refundable. Unopened retail products may be exchanged within 7 days.',
            'opening_time'              => '09:30:00',
            'closing_time'              => '21:00:00',
            'working_days'              => '1,2,3,4,5,6,0',
            'slot_interval_minutes'     => 15,
            'booking_buffer_minutes'    => 10,
            'online_booking_enabled'    => 1,
            'booking_requires_approval' => 0,
            'advance_payment_enabled'   => 0,
            'advance_payment_percent'   => 20.00,
            'allow_partial_payment'     => 1,
            'cancellation_window_hours' => 4,
            'reschedule_window_hours'   => 4,
            'cancellation_policy_text'  => 'Free cancellation or rescheduling up to 4 hours before your appointment.',
            'loyalty_points_per_currency' => 0.05,
            'loyalty_point_value'       => 1.00,
            'loyalty_min_redeem_points' => 50,
            'vip_min_spend'             => 15000.00,
            'vip_min_visits'            => 8,
            'regular_min_visits'        => 3,
            'inactive_days_threshold'   => 90,
            'revisit_reminder_days'     => 30,
            'address_line1'             => '',
            'city'                      => '',
            'state'                     => '',
            'phone'                     => '',
            'email'                     => '',
            'gstin'                     => '',
            'instagram_url'             => '',
            'facebook_url'              => '',
            'whatsapp_number'           => '',
            'google_maps_url'           => '',
            'show_public_reviews'       => 1,
            'is_demo'                   => 0,
        ];
    }

    public static function current(): array
    {
        if (self::$cached !== null) {
            return self::$cached;
        }

        $salonId = null;
        $user = Session::get('auth_user');
        if (is_array($user) && !empty($user['salon_id'])) {
            $salonId = (int) $user['salon_id'];
        } elseif (Session::has('public_salon_id')) {
            $salonId = (int) Session::get('public_salon_id');
        }

        try {
            $db = Database::getInstance();
            if ($salonId !== null) {
                $row = $db->fetch(
                    "SELECT s.id AS salon_id, s.name AS salon_name, s.slug, s.email, s.phone,
                            s.address_line1, s.address_line2, s.city, s.state, s.postal_code, s.gstin, s.is_demo,
                            ss.*
                     FROM salons s
                     LEFT JOIN salon_settings ss ON ss.salon_id = s.id
                     WHERE s.id = ? AND s.is_active = 1 LIMIT 1",
                    [$salonId]
                );
            } else {
                $slug = (string) env('DEFAULT_SALON_SLUG', 'the-style-studio');
                $row = $db->fetch(
                    "SELECT s.id AS salon_id, s.name AS salon_name, s.slug, s.email, s.phone,
                            s.address_line1, s.address_line2, s.city, s.state, s.postal_code, s.gstin, s.is_demo,
                            ss.*
                     FROM salons s
                     LEFT JOIN salon_settings ss ON ss.salon_id = s.id
                     WHERE s.slug = ? AND s.is_active = 1 LIMIT 1",
                    [$slug]
                );
                if (!$row) {
                    $row = $db->fetch(
                        "SELECT s.id AS salon_id, s.name AS salon_name, s.slug, s.email, s.phone,
                                s.address_line1, s.address_line2, s.city, s.state, s.postal_code, s.gstin, s.is_demo,
                                ss.*
                         FROM salons s
                         LEFT JOIN salon_settings ss ON ss.salon_id = s.id
                         WHERE s.is_active = 1 ORDER BY s.id ASC LIMIT 1"
                    );
                }
            }

            if ($row) {
                $defaults = self::defaults();
                foreach ($row as $k => $v) {
                    if ($v !== null && $v !== '') {
                        $defaults[$k] = $v;
                    }
                }
                if (empty($defaults['brand_name'])) {
                    $defaults['brand_name'] = $defaults['salon_name'] ?: 'Salon CRM';
                }
                self::$cached = $defaults;
                return self::$cached;
            }
        } catch (\Throwable) {
            // Fallback gracefully before DB is installed
        }

        self::$cached = self::defaults();
        return self::$cached;
    }

    public static function clearCache(): void
    {
        self::$cached = null;
    }
}
