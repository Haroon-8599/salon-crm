<?php $sym = $brand['currency_symbol'] ?? '₹'; ?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h1 class="h4 fw-bold mb-1">Inventory, Batches &amp; Suppliers</h1>
        <p class="text-muted small mb-0">Track retail stock, consumables, batches, expiry alerts and audit movements.</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <button class="btn btn-sm btn-light border" data-bs-toggle="modal" data-bs-target="#newSupplierModal">+ Supplier</button>
        <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#purchaseModal">+ Record Purchase</button>
        <button class="btn btn-sm btn-warning" data-bs-toggle="modal" data-bs-target="#adjustModal">Stock Adjustment</button>
        <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#newProductModal">+ Add Product</button>
    </div>
</div>

<!-- Inventory Valuation KPIs -->
<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <div class="kpi-card">
            <div><div class="kpi-label">Active SKUs</div><div class="kpi-value"><?= (int) ($valuation['total_skus'] ?? 0) ?></div></div>
            <div class="kpi-icon bg-brand-soft text-brand-primary"><i data-lucide="package"></i></div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="kpi-card">
            <div><div class="kpi-label">Cost Valuation</div><div class="kpi-value"><?= e(format_money($valuation['cost_valuation'] ?? 0, $sym)) ?></div></div>
            <div class="kpi-icon bg-teal-soft text-teal"><i data-lucide="layers"></i></div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="kpi-card">
            <div><div class="kpi-label">Retail Value</div><div class="kpi-value"><?= e(format_money($valuation['retail_valuation'] ?? 0, $sym)) ?></div></div>
            <div class="kpi-icon bg-pink-subtle text-pink"><i data-lucide="tag"></i></div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="kpi-card">
            <div><div class="kpi-label">Low-Stock Alerts</div><div class="kpi-value text-danger"><?= (int) ($valuation['low_stock_count'] ?? 0) ?></div></div>
            <div class="kpi-icon bg-danger-subtle text-danger"><i data-lucide="alert-triangle"></i></div>
        </div>
    </div>
</div>

<div class="card-saas p-3 mb-3">
    <form method="get" class="row g-2 align-items-center">
        <div class="col-md-5"><input type="search" name="q" value="<?= e($q) ?>" class="form-control form-control-sm" placeholder="Search product name, SKU or barcode..."></div>
        <div class="col-md-3">
            <select name="filter" class="form-select form-select-sm">
                <option value="">All Products</option>
                <option value="low_stock" <?= $filter === 'low_stock' ? 'selected' : '' ?>>Low Stock Only</option>
                <option value="retail" <?= $filter === 'retail' ? 'selected' : '' ?>>Retail Products</option>
                <option value="consumable" <?= $filter === 'consumable' ? 'selected' : '' ?>>Salon Consumables</option>
            </select>
        </div>
        <div class="col-md-2"><button type="submit" class="btn btn-sm btn-primary w-100">Filter</button></div>
    </form>
</div>

<ul class="nav nav-tabs mb-3" role="tablist">
    <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tabProducts" type="button">Products (<?= count($products) ?>)</button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabMovements" type="button">Stock Movements</button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabExpiry" type="button">Expiry Alerts (<?= count($expiringBatches) ?>)</button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabSuppliers" type="button">Suppliers &amp; Purchases</button></li>
</ul>

<div class="tab-content">
    <div class="tab-pane fade show active" id="tabProducts">
        <div class="card-saas overflow-hidden">
            <div class="table-responsive">
                <table class="table table-saas">
                    <thead><tr><th>Product</th><th>Type</th><th>Supplier</th><th>Cost</th><th>Selling</th><th>In Stock</th><th>Expiry</th></tr></thead>
                    <tbody>
                    <?php foreach ($products as $p):
                        $isLow = (float) $p['available_quantity'] <= (float) $p['min_stock_threshold'];
                    ?>
                        <tr>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <img src="<?= e(media_url($p['image_path'], 'images/products/default-product.webp')) ?>" width="36" height="36" class="rounded-2 object-fit-cover border" alt="">
                                    <div>
                                        <div class="fw-semibold"><?= e($p['name']) ?></div>
                                        <div class="text-muted" style="font-size:0.74rem;"><?= e($p['sku']) ?> &bull; <?= e($p['category_name']) ?></div>
                                    </div>
                                </div>
                            </td>
                            <td><span class="badge bg-light text-dark border"><?= e(ucfirst($p['product_type'])) ?></span></td>
                            <td class="small"><?= e($p['supplier_name'] ?? '—') ?></td>
                            <td class="small"><?= e(format_money($p['purchase_price'], $sym)) ?></td>
                            <td class="small fw-semibold"><?= e(format_money($p['selling_price'], $sym)) ?></td>
                            <td>
                                <span class="badge <?= $isLow ? 'bg-danger-subtle text-danger' : 'bg-success-subtle text-success' ?>">
                                    <?= (float) $p['available_quantity'] ?> <?= e($p['measurement_unit']) ?>
                                </span>
                            </td>
                            <td class="small text-muted"><?= e(format_date($p['nearest_expiry'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="tab-pane fade" id="tabMovements">
        <div class="card-saas overflow-hidden">
            <div class="table-responsive">
                <table class="table table-saas">
                    <thead><tr><th>Date</th><th>Product</th><th>Type</th><th>Delta</th><th>Before &rarr; After</th><th>Notes</th><th>By</th></tr></thead>
                    <tbody>
                    <?php foreach ($movements as $m): ?>
                        <tr>
                            <td class="small"><?= e(format_date($m['created_at'], 'd M, h:i A')) ?></td>
                            <td class="fw-semibold small"><?= e($m['product_name']) ?></td>
                            <td><span class="badge bg-light text-dark border"><?= e(str_replace('_', ' ', $m['movement_type'])) ?></span></td>
                            <td class="fw-bold <?= $m['quantity_change'] >= 0 ? 'text-success' : 'text-danger' ?>"><?= $m['quantity_change'] >= 0 ? '+' : '' ?><?= (float) $m['quantity_change'] ?></td>
                            <td class="small text-muted"><?= (float) $m['quantity_before'] ?> &rarr; <?= (float) $m['quantity_after'] ?> <?= e($m['measurement_unit']) ?></td>
                            <td class="small text-muted"><?= e($m['notes'] ?? '') ?></td>
                            <td class="small"><?= e($m['actor_name'] ?? 'System') ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="tab-pane fade" id="tabExpiry">
        <div class="card-saas p-3">
            <?php if (empty($expiringBatches)): ?>
                <div class="text-muted small">No batches expiring within the next 45 days.</div>
            <?php else: ?>
                <table class="table table-saas">
                    <thead><tr><th>Product</th><th>Batch #</th><th>Expiry Date</th><th>Qty Remaining</th></tr></thead>
                    <tbody>
                    <?php foreach ($expiringBatches as $eb): ?>
                        <tr>
                            <td class="fw-semibold"><?= e($eb['product_name']) ?> (<?= e($eb['sku']) ?>)</td>
                            <td class="small"><?= e($eb['batch_number']) ?></td>
                            <td class="text-danger fw-semibold small"><?= e(format_date($eb['expiry_date'])) ?></td>
                            <td class="small"><?= (float) $eb['quantity_remaining'] ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>

    <div class="tab-pane fade" id="tabSuppliers">
        <div class="row g-3">
            <div class="col-md-5">
                <div class="card-saas p-3">
                    <h3 class="h6 fw-bold mb-3">Suppliers</h3>
                    <?php foreach ($suppliers as $sup): ?>
                        <div class="border-bottom py-2 small">
                            <div class="fw-bold"><?= e($sup['name']) ?></div>
                            <div class="text-muted"><?= e($sup['contact_person'] ?? '') ?> &bull; <?= e($sup['phone']) ?></div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="col-md-7">
                <div class="card-saas p-3">
                    <h3 class="h6 fw-bold mb-3">Recent Purchases</h3>
                    <table class="table table-saas">
                        <thead><tr><th>PO #</th><th>Date</th><th>Supplier</th><th>Total</th></tr></thead>
                        <tbody>
                        <?php foreach ($purchases as $pu): ?>
                            <tr>
                                <td class="fw-semibold small"><?= e($pu['purchase_number']) ?></td>
                                <td class="small"><?= e(format_date($pu['purchase_date'])) ?></td>
                                <td class="small"><?= e($pu['supplier_name']) ?></td>
                                <td class="fw-semibold small"><?= e(format_money($pu['total_amount'], $sym)) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modals -->
<div class="modal fade" id="newProductModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <form method="post" action="<?= e(base_url('/admin/inventory/products')) ?>" enctype="multipart/form-data" class="modal-content">
            <?= csrf_field() ?>
            <div class="modal-header"><h5 class="modal-title fw-bold">Register Product</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body row g-3">
                <div class="col-md-6"><label class="form-label small fw-semibold">Product Name *</label><input type="text" name="name" class="form-control" required></div>
                <div class="col-md-3"><label class="form-label small fw-semibold">SKU *</label><input type="text" name="sku" class="form-control" required></div>
                <div class="col-md-3"><label class="form-label small fw-semibold">Barcode</label><input type="text" name="barcode" class="form-control"></div>
                <div class="col-md-4"><label class="form-label small fw-semibold">Category *</label><select name="category_id" class="form-select"><?php foreach ($categories as $c): ?><option value="<?= (int) $c['id'] ?>"><?= e($c['name']) ?></option><?php endforeach; ?></select></div>
                <div class="col-md-4"><label class="form-label small fw-semibold">Supplier</label><select name="supplier_id" class="form-select"><option value="">None</option><?php foreach ($suppliers as $s): ?><option value="<?= (int) $s['id'] ?>"><?= e($s['name']) ?></option><?php endforeach; ?></select></div>
                <div class="col-md-4"><label class="form-label small fw-semibold">Type</label><select name="product_type" class="form-select"><option value="both">Both (Retail &amp; Consumable)</option><option value="retail">Retail Only</option><option value="consumable">Consumable Only</option></select></div>
                <div class="col-md-3"><label class="form-label small fw-semibold">Purchase Price *</label><input type="number" step="0.01" name="purchase_price" class="form-control" required></div>
                <div class="col-md-3"><label class="form-label small fw-semibold">Selling Price *</label><input type="number" step="0.01" name="selling_price" class="form-control" required></div>
                <div class="col-md-2"><label class="form-label small fw-semibold">Opening Qty *</label><input type="number" step="0.01" name="available_quantity" value="10" class="form-control" required></div>
                <div class="col-md-2"><label class="form-label small fw-semibold">Min Alert *</label><input type="number" step="0.01" name="min_stock_threshold" value="3" class="form-control" required></div>
                <div class="col-md-2"><label class="form-label small fw-semibold">Unit</label><input type="text" name="measurement_unit" value="pcs" class="form-control"></div>
                <div class="col-md-4"><label class="form-label small fw-semibold">Batch #</label><input type="text" name="batch_number" class="form-control"></div>
                <div class="col-md-4"><label class="form-label small fw-semibold">Expiry Date</label><input type="date" name="expiry_date" class="form-control"></div>
                <div class="col-md-4"><label class="form-label small fw-semibold">Photo</label><input type="file" name="image" accept="image/*" class="form-control"></div>
            </div>
            <div class="modal-footer"><button type="submit" class="btn btn-primary">Save Product</button></div>
        </form>
    </div>
</div>

<div class="modal fade" id="adjustModal" tabindex="-1">
    <div class="modal-dialog">
        <form method="post" action="<?= e(base_url('/admin/inventory/adjust')) ?>" class="modal-content">
            <?= csrf_field() ?>
            <div class="modal-header"><h5 class="modal-title fw-bold">Stock Adjustment</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="mb-3"><label class="form-label small fw-semibold">Product</label><select name="product_id" class="form-select" required><?php foreach ($products as $p): ?><option value="<?= (int) $p['id'] ?>"><?= e($p['name']) ?> (Avail: <?= (float) $p['available_quantity'] ?> <?= e($p['measurement_unit']) ?>)</option><?php endforeach; ?></select></div>
                <div class="row g-2 mb-3">
                    <div class="col-6"><label class="form-label small fw-semibold">Direction</label><select name="direction" class="form-select"><option value="in">Stock In (+)</option><option value="out">Stock Out (-)</option></select></div>
                    <div class="col-6"><label class="form-label small fw-semibold">Quantity</label><input type="number" step="0.01" min="0.01" name="quantity" class="form-control" required></div>
                </div>
                <div class="mb-2"><label class="form-label small fw-semibold">Audit Reason *</label><input type="text" name="notes" class="form-control" placeholder="e.g. Damaged seal, physical count correction" required></div>
            </div>
            <div class="modal-footer"><button type="submit" class="btn btn-primary">Record Adjustment</button></div>
        </form>
    </div>
</div>

<div class="modal fade" id="purchaseModal" tabindex="-1">
    <div class="modal-dialog">
        <form method="post" action="<?= e(base_url('/admin/inventory/purchases')) ?>" class="modal-content">
            <?= csrf_field() ?>
            <div class="modal-header"><h5 class="modal-title fw-bold">Record Stock Purchase</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body row g-2">
                <div class="col-12"><label class="form-label small fw-semibold">Supplier *</label><select name="supplier_id" class="form-select" required><?php foreach ($suppliers as $s): ?><option value="<?= (int) $s['id'] ?>"><?= e($s['name']) ?></option><?php endforeach; ?></select></div>
                <div class="col-12"><label class="form-label small fw-semibold">Product *</label><select name="product_id" class="form-select" required><?php foreach ($products as $p): ?><option value="<?= (int) $p['id'] ?>"><?= e($p['name']) ?></option><?php endforeach; ?></select></div>
                <div class="col-6"><label class="form-label small fw-semibold">Quantity *</label><input type="number" step="0.01" min="0.01" name="quantity" class="form-control" required></div>
                <div class="col-6"><label class="form-label small fw-semibold">Unit Cost *</label><input type="number" step="0.01" min="0" name="unit_cost" class="form-control" required></div>
                <div class="col-6"><label class="form-label small fw-semibold">Batch #</label><input type="text" name="batch_number" class="form-control"></div>
                <div class="col-6"><label class="form-label small fw-semibold">Expiry Date</label><input type="date" name="expiry_date" class="form-control"></div>
            </div>
            <div class="modal-footer"><button type="submit" class="btn btn-primary">Save Purchase</button></div>
        </form>
    </div>
</div>

<div class="modal fade" id="newSupplierModal" tabindex="-1">
    <div class="modal-dialog modal-sm">
        <form method="post" action="<?= e(base_url('/admin/inventory/suppliers')) ?>" class="modal-content">
            <?= csrf_field() ?>
            <div class="modal-header"><h5 class="modal-title fw-bold">Add Supplier</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="mb-2"><label class="form-label small fw-semibold">Company Name *</label><input type="text" name="name" class="form-control" required></div>
                <div class="mb-2"><label class="form-label small fw-semibold">Contact Person</label><input type="text" name="contact_person" class="form-control"></div>
                <div class="mb-2"><label class="form-label small fw-semibold">Phone *</label><input type="tel" name="phone" class="form-control" required></div>
                <div><label class="form-label small fw-semibold">GSTIN</label><input type="text" name="gstin" class="form-control"></div>
            </div>
            <div class="modal-footer"><button type="submit" class="btn btn-primary btn-sm">Save Supplier</button></div>
        </form>
    </div>
</div>
