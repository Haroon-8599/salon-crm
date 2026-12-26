<?php
declare(strict_types=1);

namespace App\Controllers\Customer;

use App\Core\Controller;
use App\Core\Request;

class PublicPortalController extends Controller
{
    public function home(Request $request): void
    {
        $salonId = $this->salonId();

        $categories = $this->db()->fetchAll(
            "SELECT * FROM service_categories WHERE salon_id = ? AND is_active = 1 ORDER BY sort_order ASC, name ASC",
            [$salonId]
        );

        $popularServices = $this->db()->fetchAll(
            "SELECT s.*, sc.name AS category_name, sc.slug AS category_slug
             FROM services s
             INNER JOIN service_categories sc ON sc.id = s.category_id
             WHERE s.salon_id = ? AND s.is_active = 1
             ORDER BY s.is_popular DESC, s.id ASC LIMIT 6",
            [$salonId]
        );

        $mensServices = $this->db()->fetchAll(
            "SELECT s.*, sc.name AS category_name, sc.slug AS category_slug
             FROM services s
             INNER JOIN service_categories sc ON sc.id = s.category_id
             WHERE s.salon_id = ? AND s.is_active = 1 AND s.gender_target = 'men'
             ORDER BY s.is_popular DESC, s.id ASC LIMIT 4",
            [$salonId]
        );

        $womensServices = $this->db()->fetchAll(
            "SELECT s.*, sc.name AS category_name, sc.slug AS category_slug
             FROM services s
             INNER JOIN service_categories sc ON sc.id = s.category_id
             WHERE s.salon_id = ? AND s.is_active = 1 AND s.gender_target = 'women'
             ORDER BY s.is_popular DESC, s.id ASC LIMIT 4",
            [$salonId]
        );

        $kidsServices = $this->db()->fetchAll(
            "SELECT s.*, sc.name AS category_name, sc.slug AS category_slug
             FROM services s
             INNER JOIN service_categories sc ON sc.id = s.category_id
             WHERE s.salon_id = ? AND s.is_active = 1 AND s.gender_target = 'kids'
             ORDER BY s.id ASC LIMIT 4",
            [$salonId]
        );

        $promoServices = $this->db()->fetchAll(
            "SELECT s.*, sc.name AS category_name, sc.slug AS category_slug
             FROM services s
             INNER JOIN service_categories sc ON sc.id = s.category_id
             WHERE s.salon_id = ? AND s.is_active = 1 AND s.discounted_price IS NOT NULL AND s.discounted_price < s.base_price
             ORDER BY (s.base_price - s.discounted_price) DESC LIMIT 4",
            [$salonId]
        );

        $stylists = $this->db()->fetchAll(
            "SELECT id, full_name, designation, experience_tier, specializations, bio, photo_path, public_rating
             FROM staff WHERE salon_id = ? AND employment_status = 'active' AND show_on_booking = 1
             ORDER BY public_rating DESC, full_name ASC LIMIT 8",
            [$salonId]
        );

        $memberships = $this->db()->fetchAll(
            "SELECT * FROM membership_plans WHERE salon_id = ? AND is_active = 1 ORDER BY price ASC",
            [$salonId]
        );

        $reviews = $this->db()->fetchAll(
            "SELECT cf.rating, cf.review_text, cf.created_at, c.full_name AS customer_name, st.full_name AS staff_name
             FROM customer_feedback cf
             INNER JOIN customers c ON c.id = cf.customer_id
             LEFT JOIN staff st ON st.id = cf.staff_id
             WHERE cf.salon_id = ? AND cf.is_public = 1 AND cf.rating >= 4
             ORDER BY cf.created_at DESC LIMIT 6",
            [$salonId]
        );

        $this->view('customer/home', [
            'title'           => 'Welcome',
            'categories'      => $categories,
            'popularServices' => $popularServices,
            'mensServices'    => $mensServices,
            'womensServices'  => $womensServices,
            'kidsServices'    => $kidsServices,
            'promoServices'   => $promoServices,
            'stylists'        => $stylists,
            'memberships'     => $memberships,
            'reviews'         => $reviews,
        ], 'layouts/public');
    }

    public function services(Request $request): void
    {
        $salonId = $this->salonId();
        $catId = (int) $request->query('category', 0);
        $maxPrice = (float) $request->query('max_price', 0);
        $gender = (string) $request->query('gender', '');
        $q = trim((string) $request->query('q', ''));

        $where = ["s.salon_id = ?", "s.is_active = 1"];
        $params = [$salonId];
        if ($catId > 0) {
            $where[] = "s.category_id = ?";
            $params[] = $catId;
        }
        if ($maxPrice > 0) {
            $where[] = "COALESCE(s.discounted_price, s.base_price) <= ?";
            $params[] = $maxPrice;
        }
        if (in_array($gender, ['men', 'women', 'kids', 'unisex'], true)) {
            if ($gender === 'kids') {
                $where[] = "s.gender_target = 'kids'";
            } else {
                $where[] = "s.gender_target IN (?, 'unisex')";
                $params[] = $gender;
            }
        }
        if ($q !== '') {
            $where[] = "(s.name LIKE ? OR s.description LIKE ?)";
            $params[] = '%' . $q . '%';
            $params[] = '%' . $q . '%';
        }

        $categories = $this->db()->fetchAll(
            "SELECT * FROM service_categories WHERE salon_id = ? AND is_active = 1 ORDER BY sort_order ASC",
            [$salonId]
        );

        $services = $this->db()->fetchAll(
            "SELECT s.*, sc.name AS category_name
             FROM services s
             INNER JOIN service_categories sc ON sc.id = s.category_id
             WHERE " . implode(' AND ', $where) . "
             ORDER BY sc.sort_order ASC, s.name ASC",
            $params
        );

        $this->view('customer/services', [
            'title'      => 'Service Catalogue',
            'categories' => $categories,
            'services'   => $services,
            'catId'      => $catId,
            'maxPrice'   => $maxPrice,
            'gender'     => $gender,
            'q'          => $q,
        ], 'layouts/public');
    }
}
