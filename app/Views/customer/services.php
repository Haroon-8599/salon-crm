<?php $sym = $brand['currency_symbol'] ?? '₹'; ?>
<div class="container py-5">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <span class="badge bg-brand-soft text-brand-primary px-3 py-1 rounded-pill mb-2">Curated Treatment Menu</span>
            <h1 class="h3 fw-bold mb-1">Service Catalogue</h1>
            <p class="text-muted small mb-0">Select one or multiple treatments and proceed directly to time-slot booking.</p>
        </div>
        <a href="<?= e(base_url('/book')) ?>" class="btn btn-primary px-4">Open Booking Wizard &rarr;</a>
    </div>

    <div class="card-saas p-3 mb-4">
        <form method="get" class="row g-2 align-items-center">
            <div class="col-md-4"><input type="search" name="q" value="<?= e($q) ?>" class="form-control form-control-sm" placeholder="Search haircut, spa, facial..."></div>
            <div class="col-md-3">
                <select name="category" class="form-select form-select-sm">
                    <option value="0">All Categories</option>
                    <?php foreach ($categories as $c): ?>
                        <option value="<?= (int) $c['id'] ?>" <?= $catId === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <select name="gender" class="form-select form-select-sm">
                    <option value="">All Guests</option>
                    <option value="women" <?= $gender === 'women' ? 'selected' : '' ?>>Women</option>
                    <option value="men" <?= $gender === 'men' ? 'selected' : '' ?>>Men</option>
                    <option value="kids" <?= $gender === 'kids' ? 'selected' : '' ?>>Kids</option>
                </select>
            </div>
            <div class="col-md-2"><input type="number" name="max_price" value="<?= $maxPrice > 0 ? (float) $maxPrice : '' ?>" class="form-control form-control-sm" placeholder="Max Price"></div>
            <div class="col-md-1"><button type="submit" class="btn btn-sm btn-primary w-100">Filter</button></div>
        </form>
    </div>

    <div class="row g-3" id="catalogueGrid">
        <?php if (empty($services)): ?>
            <div class="col-12 text-center py-5 text-muted">No services matched your filter criteria.</div>
        <?php else: foreach ($services as $srv):
            $price = (!empty($srv['discounted_price']) && (float) $srv['discounted_price'] > 0) ? (float) $srv['discounted_price'] : (float) $srv['base_price'];
            $alt = $srv['image_alt'] ?: $srv['name'];
        ?>
            <div class="col-sm-6 col-lg-3">
                <div class="service-card cat-service-card" data-id="<?= (int) $srv['id'] ?>" data-price="<?= $price ?>" data-dur="<?= (int) $srv['duration_minutes'] ?>">
                    <div class="position-relative overflow-hidden" style="aspect-ratio:16/10;background:#F1F5F9;">
                        <img src="<?= e(media_url($srv['image_path'], 'images/services/default-service.webp')) ?>" class="w-100 h-100 object-fit-cover service-img-zoom" alt="<?= e($alt) ?>" loading="lazy">
                        <span class="badge bg-white text-dark position-absolute top-0 start-0 m-2 shadow-xs" style="font-size:0.68rem;">
                            <?= e(ucfirst($srv['gender_target'])) ?>
                        </span>
                    </div>
                    <div class="p-3 d-flex flex-column flex-grow-1">
                        <div class="d-flex justify-content-between small mb-1">
                            <span class="text-brand-primary fw-semibold"><?= e($srv['category_name']) ?></span>
                            <span class="text-muted"><?= (int) $srv['duration_minutes'] ?> mins</span>
                        </div>
                        <h2 class="h6 fw-bold mb-1"><?= e($srv['name']) ?></h2>
                        <p class="text-muted small flex-grow-1"><?= e(mb_strimwidth((string) ($srv['description'] ?? ''), 0, 75, '...')) ?></p>
                        <div class="d-flex justify-content-between align-items-center pt-2 border-top gap-2">
                            <div>
                                <span class="fw-bold fs-6"><?= e(format_money($price, $sym)) ?></span>
                                <?php if (!empty($srv['discounted_price']) && (float) $srv['discounted_price'] < (float) $srv['base_price']): ?>
                                    <span class="text-muted text-decoration-line-through small ms-1"><?= e(format_money($srv['base_price'], $sym)) ?></span>
                                <?php endif; ?>
                            </div>
                            <div class="d-flex gap-1">
                                <button type="button" class="btn btn-sm btn-outline-primary cat-toggle-btn">Select</button>
                                <a href="<?= e(base_url('/book?services=' . $srv['id'])) ?>" class="btn btn-sm btn-primary">Book</a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; endif; ?>
    </div>
</div>

<!-- Floating Multi-Service Selection Bar -->
<div id="catalogueSelectionBar" class="fixed-bottom bg-dark text-white px-4 py-3 shadow-lg d-none" style="z-index:1035;">
    <div class="container d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div class="small">
            <strong id="catSelCount">0</strong> treatment(s) selected &bull; <span id="catSelDur">0</span> mins &bull; Est. <strong id="catSelTotal"><?= e($sym) ?>0.00</strong>
        </div>
        <div class="d-flex gap-2">
            <button type="button" class="btn btn-sm btn-outline-light" onclick="clearCatSelection()">Clear</button>
            <a id="catBookSelectedBtn" href="<?= e(base_url('/book')) ?>" class="btn btn-sm btn-secondary-brand px-4 fw-semibold">Book Selected &rarr;</a>
        </div>
    </div>
</div>

<?php
$symJson = json_encode($sym);
$scriptsExtra = <<<HTML
<script>
const CAT_SYM = {$symJson};
const catSelected = new Map();

function toggleCatService(btn, id) {
    const card = btn.closest('.cat-service-card');
    if (catSelected.has(id)) {
        catSelected.delete(id);
        card.classList.remove('border-primary', 'shadow-sm');
        btn.classList.remove('btn-primary');
        btn.classList.add('btn-outline-primary');
        btn.textContent = 'Select';
    } else {
        catSelected.set(id, { price: parseFloat(card.dataset.price), dur: parseInt(card.dataset.dur, 10) });
        card.classList.add('border-primary', 'shadow-sm');
        btn.classList.remove('btn-outline-primary');
        btn.classList.add('btn-primary');
        btn.innerHTML = 'Selected &#10003;';
    }
    updateCatBar();
}

function clearCatSelection() {
    catSelected.clear();
    document.querySelectorAll('.cat-service-card').forEach(c => c.classList.remove('border-primary', 'shadow-sm'));
    document.querySelectorAll('.cat-toggle-btn').forEach(b => {
        b.classList.remove('btn-primary');
        b.classList.add('btn-outline-primary');
        b.textContent = 'Select';
    });
    updateCatBar();
}

function updateCatBar() {
    const bar = document.getElementById('catalogueSelectionBar');
    if (catSelected.size === 0) {
        bar.classList.add('d-none');
        return;
    }
    bar.classList.remove('d-none');
    let tot = 0, dur = 0;
    catSelected.forEach(v => { tot += v.price; dur += v.dur; });
    document.getElementById('catSelCount').textContent = catSelected.size;
    document.getElementById('catSelDur').textContent = dur;
    document.getElementById('catSelTotal').textContent = CAT_SYM + tot.toFixed(2);
    document.getElementById('catBookSelectedBtn').href = SalonCRM.url('book?services=' + Array.from(catSelected.keys()).join(','));
}

document.addEventListener('DOMContentLoaded', () => {
    const grid = document.getElementById('catalogueGrid');
    if (grid) {
        grid.addEventListener('click', (e) => {
            if (e.target.closest('a')) return;
            const card = e.target.closest('.cat-service-card');
            if (!card) return;
            const btn = card.querySelector('.cat-toggle-btn');
            if (btn) toggleCatService(btn, parseInt(card.dataset.id, 10));
        });
    }
});
</script>
HTML;
?>
