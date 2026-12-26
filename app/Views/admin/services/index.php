<?php $sym = $brand['currency_symbol'] ?? '₹'; ?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h1 class="h4 fw-bold mb-1">Service Catalogue &amp; Pricing</h1>
        <p class="text-muted small mb-0">Manage treatments, packages, eligible stylists and consumable mappings.</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <button class="btn btn-sm btn-light border" data-bs-toggle="modal" data-bs-target="#newCatModal">+ Category</button>
        <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#newPkgModal">+ Combo Package</button>
        <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#newServiceModal">+ Add Service</button>
    </div>
</div>

<!-- Filter Bar -->
<div class="card-saas p-3 mb-4">
    <form method="get" class="row g-2 align-items-center">
        <div class="col-md-4">
            <input type="search" name="q" value="<?= e($q) ?>" class="form-control form-control-sm" placeholder="Search service name...">
        </div>
        <div class="col-md-3">
            <select name="category_id" class="form-select form-select-sm">
                <option value="0">All Categories</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?= (int) $cat['id'] ?>" <?= $catId === (int) $cat['id'] ? 'selected' : '' ?>><?= e($cat['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3">
            <div class="form-check">
                <input class="form-check-input" type="checkbox" name="archived" value="1" id="showArchChk" <?= $showArchived ? 'checked' : '' ?>>
                <label class="form-check-label small" for="showArchChk">Include archived services</label>
            </div>
        </div>
        <div class="col-md-2">
            <button type="submit" class="btn btn-sm btn-primary w-100">Apply</button>
        </div>
    </form>
</div>

<!-- Visual Service Grid -->
<div class="row g-3 mb-4">
    <?php foreach ($services as $srv):
        $img = service_image_url($srv['image_path'], $srv['category_slug'] ?? '', $srv['gender_target'] ?? 'unisex');
    ?>
    <div class="col-sm-6 col-lg-4 col-xl-3">
        <div class="service-card <?= !(int) $srv['is_active'] ? 'opacity-75' : '' ?>">
            <div class="position-relative overflow-hidden" style="aspect-ratio:16/10;background:#F1F5F9;">
                <img src="<?= e($img) ?>" class="w-100 h-100 object-fit-cover service-img-zoom" alt="<?= e($srv['image_alt'] ?: $srv['name']) ?>" loading="lazy">
                <span class="badge bg-white text-dark position-absolute top-0 end-0 m-2 shadow-xs" style="font-size:0.68rem;"><?= e(ucfirst($srv['gender_target'])) ?></span>
            </div>
            <div class="p-3 d-flex flex-column flex-grow-1">
                <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                    <span class="badge bg-brand-soft text-brand-primary" style="font-size:0.7rem;"><?= e($srv['category_name']) ?></span>
                    <span class="text-muted small"><?= (int) $srv['duration_minutes'] ?> min</span>
                </div>
                <h2 class="h6 fw-bold mb-1"><?= e($srv['name']) ?></h2>
                <p class="text-muted small flex-grow-1 mb-2"><?= e(mb_strimwidth((string) ($srv['description'] ?? ''), 0, 72, '...')) ?></p>
                <div class="d-flex align-items-baseline gap-2 mb-2">
                    <?php if (!empty($srv['discounted_price']) && (float) $srv['discounted_price'] < (float) $srv['base_price']): ?>
                        <span class="fw-bold fs-6 text-brand-primary"><?= e(format_money($srv['discounted_price'], $sym)) ?></span>
                        <span class="text-muted text-decoration-line-through small"><?= e(format_money($srv['base_price'], $sym)) ?></span>
                    <?php else: ?>
                        <span class="fw-bold fs-6 text-dark"><?= e(format_money($srv['base_price'], $sym)) ?></span>
                    <?php endif; ?>
                    <span class="text-muted ms-auto" style="font-size:0.72rem;"><?= (int) $srv['staff_count'] ?> stylists</span>
                </div>
                <div class="d-flex gap-2 pt-2 border-top">
                    <button type="button" class="btn btn-sm btn-light border flex-grow-1"
                            onclick='openEditService(<?= json_encode($srv, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'>Edit</button>
                    <form method="post" action="<?= e(base_url('/admin/services/' . $srv['id'] . '/toggle-archive')) ?>">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn btn-sm <?= (int) $srv['is_active'] ? 'btn-outline-danger' : 'btn-outline-success' ?>">
                            <?= (int) $srv['is_active'] ? 'Archive' : 'Activate' ?>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<!-- Service Packages -->
<div class="card-saas p-3">
    <h2 class="h6 fw-bold mb-3">Promotional Packages &amp; Combos</h2>
    <div class="table-responsive">
        <table class="table table-saas">
            <thead><tr><th>Package</th><th>Included Services</th><th>Duration</th><th>Regular</th><th>Package Price</th></tr></thead>
            <tbody>
            <?php if (empty($packages)): ?>
                <tr><td colspan="5" class="text-center text-muted py-3">No promotional packages created yet.</td></tr>
            <?php else: foreach ($packages as $pkg): ?>
                <tr>
                    <td class="fw-semibold"><?= e($pkg['name']) ?></td>
                    <td class="small text-muted"><?= e($pkg['included_services']) ?></td>
                    <td class="small"><?= (int) $pkg['total_duration_minutes'] ?> mins</td>
                    <td class="text-muted text-decoration-line-through small"><?= e(format_money($pkg['regular_total'], $sym)) ?></td>
                    <td class="fw-bold text-brand-primary"><?= e(format_money($pkg['package_price'], $sym)) ?></td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Add Service Modal -->
<div class="modal fade" id="newServiceModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <form method="post" action="<?= e(base_url('/admin/services')) ?>" enctype="multipart/form-data" class="modal-content">
            <?= csrf_field() ?>
            <div class="modal-header"><h5 class="modal-title fw-bold">Add New Service</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body row g-3">
                <div class="col-md-6"><label class="form-label small fw-semibold">Service Name *</label><input type="text" name="name" class="form-control" required></div>
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Category *</label>
                    <select name="category_id" class="form-select" required>
                        <?php foreach ($categories as $c): ?><option value="<?= (int) $c['id'] ?>"><?= e($c['name']) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3"><label class="form-label small fw-semibold">Base Price *</label><input type="number" step="0.01" name="base_price" class="form-control" required></div>
                <div class="col-md-3"><label class="form-label small fw-semibold">Discounted Price</label><input type="number" step="0.01" name="discounted_price" class="form-control"></div>
                <div class="col-md-3"><label class="form-label small fw-semibold">Duration (mins) *</label><input type="number" name="duration_minutes" value="45" class="form-control" required></div>
                <div class="col-md-3"><label class="form-label small fw-semibold">Tax %</label><input type="number" step="0.01" name="tax_rate" value="18.00" class="form-control"></div>
                <div class="col-md-6"><label class="form-label small fw-semibold">Service Photo</label><input type="file" name="image" accept="image/*" class="form-control"></div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold">Target Audience</label>
                    <select name="gender_target" class="form-select"><option value="unisex">Unisex</option><option value="women">Women</option><option value="men">Men</option><option value="kids">Kids</option></select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold">Commission</label>
                    <select name="commission_type" class="form-select"><option value="default">Staff Default</option><option value="percentage">% Override</option><option value="fixed">Fixed Override</option></select>
                </div>
                <div class="col-12"><label class="form-label small fw-semibold">Description</label><textarea name="description" rows="2" class="form-control"></textarea></div>
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Eligible Stylists</label>
                    <select name="staff_ids[]" class="form-select" multiple size="4">
                        <?php foreach ($staffList as $st): ?><option value="<?= (int) $st['id'] ?>" selected><?= e($st['full_name']) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Estimated Consumable Product (Optional)</label>
                    <select name="consumable_product_id" class="form-select mb-2">
                        <option value="0">None</option>
                        <?php foreach ($consumableProducts as $cp): ?><option value="<?= (int) $cp['id'] ?>"><?= e($cp['name']) ?> (<?= e($cp['measurement_unit']) ?>)</option><?php endforeach; ?>
                    </select>
                    <input type="number" step="0.01" name="consumable_qty" class="form-control" placeholder="Est. qty used per service">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary">Save Service</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Service Modal -->
<div class="modal fade" id="editServiceModal" tabindex="-1">
    <div class="modal-dialog">
        <form method="post" id="editServiceForm" enctype="multipart/form-data" class="modal-content">
            <?= csrf_field() ?>
            <div class="modal-header"><h5 class="modal-title fw-bold">Edit Service</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body row g-3">
                <div class="col-12"><label class="form-label small fw-semibold">Service Name</label><input type="text" name="name" id="esName" class="form-control" required></div>
                <div class="col-6">
                    <label class="form-label small fw-semibold">Category</label>
                    <select name="category_id" id="esCat" class="form-select">
                        <?php foreach ($categories as $c): ?><option value="<?= (int) $c['id'] ?>"><?= e($c['name']) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div class="col-6"><label class="form-label small fw-semibold">Duration (mins)</label><input type="number" name="duration_minutes" id="esDur" class="form-control" required></div>
                <div class="col-4"><label class="form-label small fw-semibold">Base Price</label><input type="number" step="0.01" name="base_price" id="esPrice" class="form-control" required></div>
                <div class="col-4"><label class="form-label small fw-semibold">Discounted</label><input type="number" step="0.01" name="discounted_price" id="esDisc" class="form-control"></div>
                <div class="col-4"><label class="form-label small fw-semibold">Tax %</label><input type="number" step="0.01" name="tax_rate" id="esTax" class="form-control"></div>
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Replace Image</label>
                    <input type="file" name="image" accept="image/*" class="form-control" onchange="previewEditServiceImg(this)">
                    <input type="text" name="image_alt" id="esAlt" class="form-control form-control-sm mt-2" placeholder="Image alt text">
                </div>
                <div class="col-md-6 text-center">
                    <img id="esImgPreview" src="" alt="Preview" class="rounded-3 border object-fit-cover" style="width:100%;height:110px;">
                </div>
                <div class="col-6">
                    <label class="form-label small fw-semibold">Target Audience</label>
                    <select name="gender_target" id="esGender" class="form-select"><option value="unisex">Unisex</option><option value="women">Women</option><option value="men">Men</option><option value="kids">Kids</option></select>
                </div>
                <div class="col-6 d-flex align-items-end">
                    <div class="form-check"><input class="form-check-input" type="checkbox" name="is_popular" value="1" id="esPopular"><label class="form-check-label small" for="esPopular">Featured / Popular</label></div>
                </div>
                <div class="col-12"><label class="form-label small fw-semibold">Description</label><textarea name="description" id="esDesc" rows="2" class="form-control"></textarea></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary">Update Service</button>
            </div>
        </form>
    </div>
</div>

<!-- Category & Package Modals -->
<div class="modal fade" id="newCatModal" tabindex="-1">
    <div class="modal-dialog modal-sm">
        <form method="post" action="<?= e(base_url('/admin/services/categories')) ?>" class="modal-content">
            <?= csrf_field() ?>
            <div class="modal-header"><h5 class="modal-title fw-bold">Add Category</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="mb-2"><label class="form-label small fw-semibold">Name *</label><input type="text" name="name" class="form-control" required></div>
                <div><label class="form-label small fw-semibold">Description</label><input type="text" name="description" class="form-control"></div>
            </div>
            <div class="modal-footer"><button type="submit" class="btn btn-primary btn-sm">Save Category</button></div>
        </form>
    </div>
</div>

<div class="modal fade" id="newPkgModal" tabindex="-1">
    <div class="modal-dialog">
        <form method="post" action="<?= e(base_url('/admin/services/packages')) ?>" class="modal-content">
            <?= csrf_field() ?>
            <div class="modal-header"><h5 class="modal-title fw-bold">Create Service Package</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="mb-3"><label class="form-label small fw-semibold">Package Name *</label><input type="text" name="name" class="form-control" required></div>
                <div class="mb-3"><label class="form-label small fw-semibold">Package Price *</label><input type="number" step="0.01" name="package_price" class="form-control" required></div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Select Included Services *</label>
                    <select name="service_ids[]" class="form-select" multiple size="5" required>
                        <?php foreach ($services as $s): ?><option value="<?= (int) $s['id'] ?>"><?= e($s['name']) ?> (<?= e(format_money($s['base_price'], $sym)) ?>)</option><?php endforeach; ?>
                    </select>
                </div>
                <div><label class="form-label small fw-semibold">Description</label><textarea name="description" rows="2" class="form-control"></textarea></div>
            </div>
            <div class="modal-footer"><button type="submit" class="btn btn-primary btn-sm">Create Package</button></div>
        </form>
    </div>
</div>

<?php
$scriptsExtra = <<<'HTML'
<script>
function openEditService(srv) {
    document.getElementById('editServiceForm').action = SalonCRM.url('admin/services/' + srv.id + '/update');
    document.getElementById('esName').value = srv.name || '';
    document.getElementById('esCat').value = srv.category_id || '';
    document.getElementById('esDur').value = srv.duration_minutes || 30;
    document.getElementById('esPrice').value = srv.base_price || 0;
    document.getElementById('esDisc').value = srv.discounted_price || '';
    document.getElementById('esTax').value = srv.tax_rate || 18;
    document.getElementById('esDesc').value = srv.description || '';
    document.getElementById('esAlt').value = srv.image_alt || srv.name || '';
    document.getElementById('esGender').value = srv.gender_target || 'unisex';
    document.getElementById('esPopular').checked = parseInt(srv.is_popular || 0, 10) === 1;
    const prev = document.getElementById('esImgPreview');
    if (prev) {
        const p = srv.image_path || 'assets/images/services/default-service.webp';
        prev.src = p.startsWith('uploads/') ? SalonCRM.url('media/' + p.substring(8)) : SalonCRM.url(p);
    }
    new bootstrap.Modal(document.getElementById('editServiceModal')).show();
}
function previewEditServiceImg(inp) {
    if (inp.files && inp.files[0]) {
        const r = new FileReader();
        r.onload = (e) => { document.getElementById('esImgPreview').src = e.target.result; };
        r.readAsDataURL(inp.files[0]);
    }
}
</script>
HTML;
?>
