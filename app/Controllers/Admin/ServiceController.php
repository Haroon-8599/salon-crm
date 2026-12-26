<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Request;
use App\Helpers\AuditLogger;
use App\Helpers\Uploader;
use App\Helpers\Validator;

class ServiceController extends Controller
{
    public function index(Request $request): void
    {
        $salonId = $this->salonId();
        $catId = (int) $request->query('category_id', 0);
        $q = trim((string) $request->query('q', ''));
        $showArchived = $request->query('archived') === '1';

        $categories = $this->db()->fetchAll(
            "SELECT * FROM service_categories WHERE salon_id = ? ORDER BY sort_order ASC, name ASC",
            [$salonId]
        );

        $where = ["s.salon_id = ?"];
        $params = [$salonId];
        if (!$showArchived) {
            $where[] = "s.is_active = 1";
        }
        if ($catId > 0) {
            $where[] = "s.category_id = ?";
            $params[] = $catId;
        }
        if ($q !== '') {
            $where[] = "(s.name LIKE ? OR s.description LIKE ?)";
            $params[] = '%' . $q . '%';
            $params[] = '%' . $q . '%';
        }

        $services = $this->db()->fetchAll(
            "SELECT s.*, sc.name AS category_name, sc.slug AS category_slug,
                    (SELECT COUNT(*) FROM staff_services ss WHERE ss.service_id = s.id) AS staff_count,
                    (SELECT COUNT(*) FROM service_products sp WHERE sp.service_id = s.id) AS product_count
             FROM services s
             INNER JOIN service_categories sc ON sc.id = s.category_id
             WHERE " . implode(' AND ', $where) . "
             ORDER BY sc.sort_order ASC, s.name ASC",
            $params
        );

        $packages = $this->db()->fetchAll(
            "SELECT sp.*, GROUP_CONCAT(s.name SEPARATOR ' + ') AS included_services
             FROM service_packages sp
             LEFT JOIN service_package_items spi ON spi.package_id = sp.id
             LEFT JOIN services s ON s.id = spi.service_id
             WHERE sp.salon_id = ?
             GROUP BY sp.id ORDER BY sp.is_active DESC, sp.name ASC",
            [$salonId]
        );

        $staffList = $this->db()->fetchAll(
            "SELECT id, full_name, experience_tier FROM staff WHERE salon_id = ? AND employment_status = 'active' ORDER BY full_name ASC",
            [$salonId]
        );

        $consumableProducts = $this->db()->fetchAll(
            "SELECT id, name, measurement_unit FROM products WHERE salon_id = ? AND is_active = 1 AND product_type IN ('consumable','both') ORDER BY name ASC",
            [$salonId]
        );

        $this->view('admin/services/index', [
            'title'              => 'Services & Pricing',
            'breadcrumbs'        => [['label' => 'Admin', 'url' => '/admin/dashboard'], ['label' => 'Services & Pricing']],
            'categories'         => $categories,
            'services'           => $services,
            'packages'           => $packages,
            'staffList'          => $staffList,
            'consumableProducts' => $consumableProducts,
            'catId'              => $catId,
            'q'                  => $q,
            'showArchived'       => $showArchived,
        ]);
    }

    public function storeCategory(Request $request): void
    {
        $salonId = $this->salonId();
        $name = trim((string) $request->input('name', ''));
        if ($name === '') {
            $this->flash('error', 'Category name is required.');
            $this->redirect('/admin/services');
        }

        $slug = str_slug($name);
        $this->db()->execute(
            "INSERT INTO service_categories (salon_id, name, slug, description, sort_order)
             VALUES (?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE name = VALUES(name), description = VALUES(description)",
            [$salonId, $name, $slug, $request->input('description') ?: null, (int) $request->input('sort_order', 10)]
        );

        $this->flash('success', 'Service category saved.');
        $this->redirect('/admin/services');
    }

    public function store(Request $request): void
    {
        $salonId = $this->salonId();
        $validator = new Validator();
        $clean = $validator->validate($request->all(), [
            'name'             => 'required|min:2|max:140',
            'category_id'      => 'required|int',
            'base_price'       => 'required|numeric|min:0',
            'duration_minutes' => 'required|int|min:5|max:600',
            'tax_rate'         => 'numeric|min:0|max:100',
        ]);

        if ($validator->fails()) {
            $this->flash('error', $validator->firstError());
            $this->redirect('/admin/services');
        }

        $imagePath = null;
        $up = Uploader::uploadImage($request->file('image'), 'services', $salonId);
        if ($up['uploaded']) {
            $imagePath = $up['path'];
        } elseif ($up['error']) {
            $this->flash('error', $up['error']);
            $this->redirect('/admin/services');
        }

        $slug = str_slug($clean['name']) . '-' . random_int(100, 999);
        $discounted = $request->input('discounted_price') !== '' && $request->input('discounted_price') !== null
            ? (float) $request->input('discounted_price') : null;
        $imageAlt = trim((string) $request->input('image_alt', '')) ?: $clean['name'];

        $this->db()->transaction(function ($db) use ($salonId, $clean, $slug, $discounted, $imagePath, $imageAlt, $request) {
            $db->execute(
                "INSERT INTO services (salon_id, category_id, name, slug, description, image_path, image_alt, thumbnail_path, base_price, discounted_price, duration_minutes, tax_rate, commission_type, commission_value, gender_target, is_popular, is_active)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)",
                [
                    $salonId,
                    (int) $clean['category_id'],
                    $clean['name'],
                    $slug,
                    $request->input('description') ?: null,
                    $imagePath,
                    $imageAlt,
                    $imagePath,
                    (float) $clean['base_price'],
                    $discounted,
                    (int) $clean['duration_minutes'],
                    (float) ($clean['tax_rate'] ?? 18.00),
                    in_array($request->input('commission_type'), ['default', 'percentage', 'fixed'], true) ? $request->input('commission_type') : 'default',
                    (float) $request->input('commission_value', 0),
                    in_array($request->input('gender_target'), ['unisex', 'men', 'women', 'kids'], true) ? $request->input('gender_target') : 'unisex',
                    $request->input('is_popular') ? 1 : 0,
                ]
            );
            $serviceId = $db->lastInsertId();

            foreach ((array) $request->input('staff_ids', []) as $sid) {
                $db->execute("INSERT IGNORE INTO staff_services (staff_id, service_id) VALUES (?, ?)", [(int) $sid, $serviceId]);
            }

            $prodId = (int) $request->input('consumable_product_id', 0);
            $prodQty = (float) $request->input('consumable_qty', 0);
            if ($prodId > 0 && $prodQty > 0) {
                $db->execute(
                    "INSERT INTO service_products (salon_id, service_id, product_id, estimated_quantity) VALUES (?, ?, ?, ?)",
                    [$salonId, $serviceId, $prodId, $prodQty]
                );
            }
        });

        AuditLogger::log($salonId, 'create_service', 'service', null, null, ['name' => $clean['name']]);
        $this->flash('success', 'Service added to catalogue.');
        $this->redirect('/admin/services');
    }

    public function update(Request $request, array $params): void
    {
        $salonId = $this->salonId();
        $serviceId = (int) ($params['id'] ?? 0);

        $existing = $this->db()->fetch("SELECT * FROM services WHERE id = ? AND salon_id = ?", [$serviceId, $salonId]);
        if (!$existing) {
            $this->flash('error', 'Service not found.');
            $this->redirect('/admin/services');
        }

        $imagePath = $existing['image_path'];
        $up = Uploader::uploadImage($request->file('image'), 'services', $salonId);
        if ($up['uploaded']) {
            $imagePath = $up['path'];
        }
        $imageAlt = trim((string) $request->input('image_alt', '')) ?: ($existing['image_alt'] ?: trim((string) $request->input('name', $existing['name'])));
        $genderTarget = in_array($request->input('gender_target'), ['unisex', 'men', 'women', 'kids'], true)
            ? $request->input('gender_target')
            : $existing['gender_target'];

        $discounted = $request->input('discounted_price') !== '' && $request->input('discounted_price') !== null
            ? (float) $request->input('discounted_price') : null;

        $this->db()->transaction(function ($db) use ($salonId, $serviceId, $request, $discounted, $imagePath, $imageAlt, $genderTarget, $existing) {
            $db->execute(
                "UPDATE services SET category_id = ?, name = ?, description = ?, image_path = ?, image_alt = ?, thumbnail_path = ?, base_price = ?,
                 discounted_price = ?, duration_minutes = ?, tax_rate = ?, commission_type = ?, commission_value = ?,
                 gender_target = ?, is_popular = ?
                 WHERE id = ? AND salon_id = ?",
                [
                    (int) $request->input('category_id', $existing['category_id']),
                    trim((string) $request->input('name', $existing['name'])),
                    $request->input('description') ?: null,
                    $imagePath,
                    $imageAlt,
                    $imagePath,
                    (float) $request->input('base_price', $existing['base_price']),
                    $discounted,
                    (int) $request->input('duration_minutes', $existing['duration_minutes']),
                    (float) $request->input('tax_rate', $existing['tax_rate']),
                    $request->input('commission_type', $existing['commission_type']),
                    (float) $request->input('commission_value', $existing['commission_value']),
                    $genderTarget,
                    $request->input('is_popular') ? 1 : 0,
                    $serviceId,
                    $salonId,
                ]
            );

            if ($request->input('sync_staff') === '1') {
                $db->execute("DELETE FROM staff_services WHERE service_id = ?", [$serviceId]);
                foreach ((array) $request->input('staff_ids', []) as $sid) {
                    $db->execute("INSERT IGNORE INTO staff_services (staff_id, service_id) VALUES (?, ?)", [(int) $sid, $serviceId]);
                }
            }
        });

        AuditLogger::log($salonId, 'update_service', 'service', $serviceId);
        $this->flash('success', 'Service updated (historical invoice prices remain preserved).');
        $this->redirect('/admin/services');
    }

    public function toggleArchive(Request $request, array $params): void
    {
        $salonId = $this->salonId();
        $serviceId = (int) ($params['id'] ?? 0);
        $srv = $this->db()->fetch("SELECT id, is_active FROM services WHERE id = ? AND salon_id = ?", [$serviceId, $salonId]);
        if (!$srv) {
            $this->redirect('/admin/services');
        }
        $next = (int) $srv['is_active'] === 1 ? 0 : 1;
        $this->db()->execute(
            "UPDATE services SET is_active = ?, archived_at = ? WHERE id = ? AND salon_id = ?",
            [$next, $next === 0 ? date('Y-m-d H:i:s') : null, $serviceId, $salonId]
        );
        $this->flash('success', $next ? 'Service reactivated.' : 'Service archived.');
        $this->redirect('/admin/services');
    }

    public function storePackage(Request $request): void
    {
        $salonId = $this->salonId();
        $name = trim((string) $request->input('name', ''));
        $price = (float) $request->input('package_price', 0);
        $serviceIds = array_map('intval', (array) $request->input('service_ids', []));

        if ($name === '' || empty($serviceIds)) {
            $this->flash('error', 'Package name and at least one service are required.');
            $this->redirect('/admin/services');
        }

        $placeholders = implode(',', array_fill(0, count($serviceIds), '?'));
        $selected = $this->db()->fetchAll(
            "SELECT id, base_price, duration_minutes FROM services WHERE salon_id = ? AND id IN ({$placeholders})",
            array_merge([$salonId], $serviceIds)
        );

        $regularTotal = 0.0;
        $totalDuration = 0;
        foreach ($selected as $s) {
            $regularTotal += (float) $s['base_price'];
            $totalDuration += (int) $s['duration_minutes'];
        }

        $this->db()->transaction(function ($db) use ($salonId, $name, $price, $regularTotal, $totalDuration, $selected, $request) {
            $db->execute(
                "INSERT INTO service_packages (salon_id, name, description, package_price, regular_total, total_duration_minutes, is_active)
                 VALUES (?, ?, ?, ?, ?, ?, 1)",
                [$salonId, $name, $request->input('description') ?: null, $price, $regularTotal, $totalDuration]
            );
            $pkgId = $db->lastInsertId();
            foreach ($selected as $s) {
                $db->execute(
                    "INSERT INTO service_package_items (package_id, service_id, quantity) VALUES (?, ?, 1)",
                    [$pkgId, (int) $s['id']]
                );
            }
        });

        $this->flash('success', 'Promotional service package created.');
        $this->redirect('/admin/services');
    }
}
