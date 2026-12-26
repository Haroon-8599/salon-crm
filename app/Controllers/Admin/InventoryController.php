<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Request;
use App\Helpers\AuditLogger;
use App\Helpers\Uploader;
use App\Helpers\Validator;
use App\Services\InventoryService;

class InventoryController extends Controller
{
    public function index(Request $request): void
    {
        $salonId = $this->salonId();
        $filter = (string) $request->query('filter', '');
        $q = trim((string) $request->query('q', ''));

        $where = ["p.salon_id = ?"];
        $params = [$salonId];
        if ($filter === 'low_stock') {
            $where[] = "p.available_quantity <= p.min_stock_threshold AND p.is_active = 1";
        } elseif ($filter === 'retail') {
            $where[] = "p.product_type IN ('retail','both')";
        } elseif ($filter === 'consumable') {
            $where[] = "p.product_type IN ('consumable','both')";
        }
        if ($q !== '') {
            $where[] = "(p.name LIKE ? OR p.sku LIKE ? OR p.barcode LIKE ?)";
            array_push($params, '%' . $q . '%', '%' . $q . '%', '%' . $q . '%');
        }

        $products = $this->db()->fetchAll(
            "SELECT p.*, pc.name AS category_name, sup.name AS supplier_name,
                    (SELECT MIN(ib.expiry_date) FROM inventory_batches ib WHERE ib.product_id = p.id AND ib.quantity_remaining > 0 AND ib.expiry_date IS NOT NULL) AS nearest_expiry
             FROM products p
             INNER JOIN product_categories pc ON pc.id = p.category_id
             LEFT JOIN suppliers sup ON sup.id = p.supplier_id
             WHERE " . implode(' AND ', $where) . "
             ORDER BY (p.available_quantity <= p.min_stock_threshold) DESC, p.name ASC",
            $params
        );

        $valuation = $this->db()->fetch(
            "SELECT
                COUNT(*) AS total_skus,
                COALESCE(SUM(available_quantity * purchase_price), 0) AS cost_valuation,
                COALESCE(SUM(CASE WHEN product_type IN ('retail','both') THEN available_quantity * selling_price ELSE 0 END), 0) AS retail_valuation,
                SUM(CASE WHEN available_quantity <= min_stock_threshold AND is_active = 1 THEN 1 ELSE 0 END) AS low_stock_count
             FROM products WHERE salon_id = ? AND is_active = 1",
            [$salonId]
        ) ?: [];

        $expiringBatches = $this->db()->fetchAll(
            "SELECT ib.*, p.name AS product_name, p.sku
             FROM inventory_batches ib
             INNER JOIN products p ON p.id = ib.product_id
             WHERE ib.salon_id = ? AND ib.quantity_remaining > 0
               AND ib.expiry_date IS NOT NULL AND ib.expiry_date <= DATE_ADD(CURDATE(), INTERVAL 45 DAY)
             ORDER BY ib.expiry_date ASC LIMIT 12",
            [$salonId]
        );

        $movements = $this->db()->fetchAll(
            "SELECT im.*, p.name AS product_name, p.measurement_unit, u.full_name AS actor_name
             FROM inventory_movements im
             INNER JOIN products p ON p.id = im.product_id
             LEFT JOIN users u ON u.id = im.created_by
             WHERE im.salon_id = ?
             ORDER BY im.created_at DESC LIMIT 30",
            [$salonId]
        );

        $categories = $this->db()->fetchAll("SELECT * FROM product_categories WHERE salon_id = ? ORDER BY name ASC", [$salonId]);
        $suppliers = $this->db()->fetchAll("SELECT * FROM suppliers WHERE salon_id = ? AND is_active = 1 ORDER BY name ASC", [$salonId]);
        $purchases = $this->db()->fetchAll(
            "SELECT pu.*, sup.name AS supplier_name FROM purchases pu
             INNER JOIN suppliers sup ON sup.id = pu.supplier_id
             WHERE pu.salon_id = ? ORDER BY pu.purchase_date DESC LIMIT 15",
            [$salonId]
        );

        $this->view('admin/inventory/index', [
            'title'           => 'Inventory & Suppliers',
            'breadcrumbs'     => [['label' => 'Admin', 'url' => '/admin/dashboard'], ['label' => 'Inventory']],
            'products'        => $products,
            'valuation'       => $valuation,
            'expiringBatches' => $expiringBatches,
            'movements'       => $movements,
            'categories'      => $categories,
            'suppliers'       => $suppliers,
            'purchases'       => $purchases,
            'filter'          => $filter,
            'q'               => $q,
        ]);
    }

    public function storeProduct(Request $request): void
    {
        $salonId = $this->salonId();
        $validator = new Validator();
        $clean = $validator->validate($request->all(), [
            'name'                => 'required|min:2|max:140',
            'category_id'         => 'required|int',
            'sku'                 => 'required|max:60',
            'purchase_price'      => 'required|numeric|min:0',
            'selling_price'       => 'required|numeric|min:0',
            'available_quantity'  => 'required|numeric|min:0',
            'min_stock_threshold' => 'required|numeric|min:0',
        ]);
        if ($validator->fails()) {
            $this->flash('error', $validator->firstError());
            $this->redirect('/admin/inventory');
        }

        $dup = $this->db()->fetchColumn("SELECT id FROM products WHERE salon_id = ? AND sku = ?", [$salonId, $clean['sku']]);
        if ($dup) {
            $this->flash('error', 'A product with this SKU already exists.');
            $this->redirect('/admin/inventory');
        }

        $imgPath = null;
        if (($up = Uploader::uploadImage($request->file('image'), 'products', $salonId))['uploaded']) {
            $imgPath = $up['path'];
        }

        $initialQty = (float) $clean['available_quantity'];
        $this->db()->transaction(function ($db) use ($salonId, $clean, $imgPath, $initialQty, $request) {
            $db->execute(
                "INSERT INTO products (salon_id, category_id, supplier_id, sku, barcode, name, description, image_path, product_type, measurement_unit, purchase_price, selling_price, tax_rate, available_quantity, min_stock_threshold, is_active)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0, ?, 1)",
                [
                    $salonId,
                    (int) $clean['category_id'],
                    $request->input('supplier_id') ? (int) $request->input('supplier_id') : null,
                    $clean['sku'],
                    $request->input('barcode') ?: null,
                    $clean['name'],
                    $request->input('description') ?: null,
                    $imgPath,
                    in_array($request->input('product_type'), ['retail', 'consumable', 'both'], true) ? $request->input('product_type') : 'both',
                    $request->input('measurement_unit', 'pcs'),
                    (float) $clean['purchase_price'],
                    (float) $clean['selling_price'],
                    (float) $request->input('tax_rate', 18),
                    (float) $clean['min_stock_threshold'],
                ]
            );
            $prodId = $db->lastInsertId();

            if ($initialQty > 0) {
                $batchNo = $request->input('batch_number') ?: ('INIT-' . date('ym'));
                $db->execute(
                    "INSERT INTO inventory_batches (salon_id, product_id, batch_number, expiry_date, quantity_received, quantity_remaining, unit_cost)
                     VALUES (?, ?, ?, ?, ?, ?, ?)",
                    [$salonId, $prodId, $batchNo, $request->input('expiry_date') ?: null, $initialQty, $initialQty, (float) $clean['purchase_price']]
                );
                (new InventoryService())->adjustStock($salonId, $prodId, $initialQty, 'purchase', 'initial_stock', $prodId, 'Opening stock entry', (int) $this->authUser()['id']);
            }
        });

        $this->flash('success', 'Product registered with tracked opening stock.');
        $this->redirect('/admin/inventory');
    }

    public function adjustStock(Request $request): void
    {
        $salonId = $this->salonId();
        $prodId = (int) $request->input('product_id');
        $type = (string) $request->input('direction', 'in');
        $qty = abs((float) $request->input('quantity', 0));
        $notes = trim((string) $request->input('notes', ''));

        if ($prodId <= 0 || $qty <= 0 || $notes === '') {
            $this->flash('error', 'Product, positive quantity, and reason are required for stock adjustments.');
            $this->redirect('/admin/inventory');
        }

        try {
            $delta = $type === 'out' ? -1 * $qty : $qty;
            $movType = $type === 'out'
                ? ($request->input('is_expired') ? 'expired_writeoff' : 'adjustment_out')
                : 'adjustment_in';

            (new InventoryService())->adjustStock($salonId, $prodId, $delta, $movType, 'manual_adjustment', null, $notes, (int) $this->authUser()['id']);
            AuditLogger::log($salonId, 'inventory_adjust', 'product', $prodId, null, ['delta' => $delta, 'notes' => $notes]);
            $this->flash('success', 'Stock adjusted and movement logged.');
        } catch (\Throwable $e) {
            $this->flash('error', $e->getMessage());
        }
        $this->redirect('/admin/inventory');
    }

    public function recordPurchase(Request $request): void
    {
        $salonId = $this->salonId();
        $supplierId = (int) $request->input('supplier_id');
        $prodId = (int) $request->input('product_id');
        $qty = (float) $request->input('quantity', 0);
        $unitCost = (float) $request->input('unit_cost', 0);

        if ($supplierId <= 0 || $prodId <= 0 || $qty <= 0) {
            $this->flash('error', 'Supplier, product, and positive quantity are required.');
            $this->redirect('/admin/inventory');
        }

        $this->db()->transaction(function ($db) use ($salonId, $supplierId, $prodId, $qty, $unitCost, $request) {
            $pNum = 'PUR-' . date('Ymd') . '-' . random_int(100, 999);
            $lineTotal = round($qty * $unitCost, 2);

            $db->execute(
                "INSERT INTO purchases (salon_id, supplier_id, purchase_number, purchase_date, total_amount, notes, created_by)
                 VALUES (?, ?, ?, ?, ?, ?, ?)",
                [$salonId, $supplierId, $pNum, $request->input('purchase_date') ?: date('Y-m-d'), $lineTotal, $request->input('notes') ?: null, (int) $this->authUser()['id']]
            );
            $purchaseId = $db->lastInsertId();

            $batch = $request->input('batch_number') ?: ('B-' . date('ymd'));
            $expiry = $request->input('expiry_date') ?: null;

            $db->execute(
                "INSERT INTO purchase_items (purchase_id, product_id, quantity, unit_cost, line_total, batch_number, expiry_date)
                 VALUES (?, ?, ?, ?, ?, ?, ?)",
                [$purchaseId, $prodId, $qty, $unitCost, $lineTotal, $batch, $expiry]
            );

            $db->execute(
                "INSERT INTO inventory_batches (salon_id, product_id, batch_number, expiry_date, quantity_received, quantity_remaining, unit_cost)
                 VALUES (?, ?, ?, ?, ?, ?, ?)",
                [$salonId, $prodId, $batch, $expiry, $qty, $qty, $unitCost]
            );

            $db->execute("UPDATE products SET purchase_price = ? WHERE id = ? AND salon_id = ?", [$unitCost, $prodId, $salonId]);
            (new InventoryService())->adjustStock($salonId, $prodId, $qty, 'purchase', 'purchase', $purchaseId, "Purchase {$pNum}", (int) $this->authUser()['id'], $unitCost);
        });

        $this->flash('success', 'Stock purchase recorded and batch updated.');
        $this->redirect('/admin/inventory');
    }

    public function storeSupplier(Request $request): void
    {
        $salonId = $this->salonId();
        $name = trim((string) $request->input('name', ''));
        $phone = trim((string) $request->input('phone', ''));
        if ($name === '' || $phone === '') {
            $this->flash('error', 'Supplier name and phone are required.');
            $this->redirect('/admin/inventory');
        }

        $this->db()->execute(
            "INSERT INTO suppliers (salon_id, name, contact_person, phone, email, gstin, address) VALUES (?, ?, ?, ?, ?, ?, ?)",
            [$salonId, $name, $request->input('contact_person') ?: null, $phone, $request->input('email') ?: null, $request->input('gstin') ?: null, $request->input('address') ?: null]
        );
        $this->flash('success', 'Supplier added.');
        $this->redirect('/admin/inventory');
    }
}
