<?php
$sym = $brand['currency_symbol'] ?? '₹';
$pricesIncludeTax = !empty($brand['prices_include_tax']);
$allowPartial = !empty($brand['allow_partial_payment']);
$minRedeemPts = (int) ($brand['loyalty_min_redeem_points'] ?? 50);
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h1 class="h4 fw-bold mb-1">POS Billing &amp; Checkout</h1>
        <p class="text-muted small mb-0">
            Bill services, retail products, membership perks &amp; split payments.
            <span class="badge bg-light text-dark border ms-1"><?= $pricesIncludeTax ? 'Tax-Inclusive Pricing' : 'Tax-Exclusive Pricing' ?></span>
        </p>
    </div>
    <a href="<?= e(base_url('/receptionist/invoices')) ?>" class="btn btn-sm btn-outline-primary">Invoices &amp; Cash Drawer</a>
</div>

<?php if (!empty($unbilledCompleted)): ?>
<div class="card-saas p-3 mb-3">
    <div class="small fw-bold text-muted text-uppercase mb-2">Appointments Ready for Billing</div>
    <div class="d-flex flex-wrap gap-2">
        <?php foreach ($unbilledCompleted as $ua): ?>
            <a href="<?= e(base_url('/receptionist/pos?appointment_id=' . $ua['id'])) ?>" class="btn btn-sm <?= ($preloadedAppointment && (int) $preloadedAppointment['id'] === (int) $ua['id']) ? 'btn-primary' : 'btn-light border' ?>">
                <?= e($ua['booking_ref']) ?> &bull; <?= e($ua['customer_name']) ?> (<?= e(format_money($ua['estimated_total'], $sym)) ?>)
            </a>
        <?php endforeach; ?>
    </div>
</div>
<?php endif; ?>

<div class="row g-3">
    <!-- Left Catalog & Bill Builder -->
    <div class="col-lg-8">
        <div class="card-saas p-3 mb-3">
            <div class="row g-2 align-items-end">
                <div class="col-md-5">
                    <label class="form-label small fw-semibold">Search Customer (Name / Mobile)</label>
                    <div class="position-relative">
                        <input type="search" id="posCustomerSearch" class="form-control form-control-sm" placeholder="Type name or phone..." autocomplete="off">
                        <div id="posCustSuggest" class="global-search-results"></div>
                    </div>
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Selected Customer *</label>
                    <select id="posCustomer" class="form-select form-select-sm" onchange="onPosCustomerChange()">
                        <option value="">Select customer...</option>
                        <?php foreach ($customers as $c): ?>
                            <option value="<?= (int) $c['id'] ?>" data-points="<?= (int) $c['loyalty_points'] ?>" <?= ($selectedCustomer && (int) $selectedCustomer['id'] === (int) $c['id']) ? 'selected' : '' ?>>
                                <?= e($c['full_name']) ?> (<?= e($c['phone']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <a href="<?= e(base_url('/receptionist/customers')) ?>" class="btn btn-sm btn-outline-secondary w-100">+ Quick Register</a>
                </div>
                <div class="col-12">
                    <div id="posCustomerInfo" class="small p-2 rounded-2 bg-light border">
                        <?php if ($selectedCustomer): ?>
                            Loyalty Points: <strong><?= (int) $selectedCustomer['loyalty_points'] ?></strong> (min <?= $minRedeemPts ?> to redeem)
                            <?php if ($activeMembership): ?>
                                &bull; <span class="badge bg-pink-subtle text-pink"><?= e($activeMembership['plan_name']) ?> (<?= (float) $activeMembership['service_discount_percent'] ?>% svc / <?= (float) $activeMembership['product_discount_percent'] ?>% prod off)</span>
                            <?php endif; ?>
                        <?php else: ?>
                            Search or select a customer to view membership benefits &amp; loyalty balance.
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <div class="card-saas p-3 mb-3">
            <div class="row g-2 align-items-end">
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Add Service</label>
                    <select id="posServicePicker" class="form-select form-select-sm">
                        <option value="">Choose service...</option>
                        <?php foreach ($services as $s):
                            $p = (!empty($s['discounted_price']) && (float) $s['discounted_price'] > 0) ? $s['discounted_price'] : $s['base_price'];
                        ?>
                            <option value="<?= (int) $s['id'] ?>" data-name="<?= e($s['name']) ?>" data-price="<?= (float) $p ?>" data-tax="<?= (float) $s['tax_rate'] ?>">
                                <?= e($s['name']) ?> — <?= e(format_money($p, $sym)) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <button type="button" class="btn btn-sm btn-primary w-100" onclick="addPosItem('service')">+ Service</button>
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Add Retail Product</label>
                    <select id="posProductPicker" class="form-select form-select-sm">
                        <option value="">Choose product...</option>
                        <?php foreach ($products as $pr): ?>
                            <option value="<?= (int) $pr['id'] ?>" data-name="<?= e($pr['name']) ?>" data-price="<?= (float) $pr['selling_price'] ?>" data-tax="<?= (float) $pr['tax_rate'] ?>" data-stock="<?= (float) $pr['available_quantity'] ?>">
                                <?= e($pr['name']) ?> — <?= e(format_money($pr['selling_price'], $sym)) ?> (Stock: <?= (float) $pr['available_quantity'] ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <button type="button" class="btn btn-sm btn-outline-primary w-100" onclick="addPosItem('product')">+ Product</button>
                </div>
            </div>
        </div>

        <div class="card-saas overflow-hidden">
            <div class="table-responsive">
                <table class="table table-saas" id="posCartTable">
                    <thead><tr><th>Item</th><th>Stylist *</th><th style="width:80px;">Qty</th><th>Rate</th><th>Tax %</th><th>Gross</th><th></th></tr></thead>
                    <tbody id="posCartBody"></tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Right Totals & Split Payment -->
    <div class="col-lg-4">
        <div class="card-saas p-3">
            <h2 class="h6 fw-bold mb-3">Invoice Summary &amp; Payment</h2>
            <div class="d-flex justify-content-between small mb-1 text-muted"><span>Service Subtotal</span><span id="sumServiceSub"><?= e($sym) ?>0.00</span></div>
            <div class="d-flex justify-content-between small mb-2 text-muted"><span>Product Subtotal</span><span id="sumProductSub"><?= e($sym) ?>0.00</span></div>
            <div class="d-flex justify-content-between small mb-2"><span>Gross Subtotal</span><strong id="sumSubtotal"><?= e($sym) ?>0.00</strong></div>

            <div class="d-flex justify-content-between small mb-2 text-pink" id="memDiscRow">
                <label class="form-check-label"><input type="checkbox" id="applyMembershipChk" class="form-check-input me-1" checked onchange="recalcPos()"> Membership Benefit</label>
                <span id="sumMemDisc">-<?= e($sym) ?>0.00</span>
            </div>
            <div class="row g-2 align-items-center mb-2">
                <div class="col-5 small">Discount</div>
                <div class="col-3">
                    <select id="posDiscMode" class="form-select form-select-sm" onchange="recalcPos()">
                        <option value="flat"><?= e($sym) ?></option>
                        <option value="pct">%</option>
                    </select>
                </div>
                <div class="col-4"><input type="number" step="0.01" min="0" id="posManualDisc" value="0" class="form-control form-control-sm text-end" oninput="recalcPos()"></div>
            </div>
            <div class="row g-2 align-items-center mb-2">
                <div class="col-6 small">Redeem Loyalty Pts</div>
                <div class="col-6"><input type="number" min="0" id="posRedeemPts" value="0" class="form-control form-control-sm text-end" oninput="recalcPos()"></div>
            </div>
            <div class="d-flex justify-content-between small mb-2"><span><?= e($brand['tax_label'] ?? 'GST') ?> <?= $pricesIncludeTax ? '(Included)' : '' ?></span><span id="sumTax"><?= e($sym) ?>0.00</span></div>
            <div class="row g-2 align-items-center mb-2">
                <div class="col-6 small">Stylist Tip (<?= e($sym) ?>)</div>
                <div class="col-6"><input type="number" step="0.01" min="0" id="posTip" value="0" class="form-control form-control-sm text-end" oninput="recalcPos()"></div>
            </div>
            <hr>
            <div class="d-flex justify-content-between align-items-center mb-3">
                <span class="fw-bold">Net Payable</span>
                <span class="h4 fw-bold text-brand-primary mb-0" id="sumTotal"><?= e($sym) ?>0.00</span>
            </div>

            <div class="mb-2 d-flex justify-content-between align-items-center">
                <span class="small fw-bold">Payment Split</span>
                <button type="button" class="btn btn-xs btn-light border btn-sm py-0 px-2" onclick="addPaymentRow()">+ Split</button>
            </div>
            <div id="posPaymentsWrap" class="d-flex flex-column gap-2 mb-2">
                <div class="input-group input-group-sm pos-pay-row">
                    <select class="form-select pay-method" style="max-width:125px;">
                        <option value="upi">UPI</option>
                        <option value="cash">Cash</option>
                        <option value="credit_card">Credit Card</option>
                        <option value="debit_card">Debit Card</option>
                    </select>
                    <input type="number" step="0.01" min="0" class="form-control pay-amount" placeholder="Amount" oninput="updatePaymentStatusBar()">
                    <input type="text" class="form-control pay-ref" placeholder="Ref #">
                </div>
            </div>
            <div class="d-flex justify-content-between small mb-3 px-2 py-1 rounded bg-light border">
                <span>Entered: <strong id="payEnteredTotal"><?= e($sym) ?>0.00</strong></span>
                <span>Balance: <strong id="payBalanceDue"><?= e($sym) ?>0.00</strong></span>
            </div>

            <div class="mb-3">
                <input type="text" id="posCustomerGstin" class="form-control form-control-sm mb-2" placeholder="Customer GSTIN (optional)">
                <input type="text" id="posNotes" class="form-control form-control-sm" placeholder="Invoice notes (optional)">
            </div>

            <button type="button" id="posSubmitBtn" class="btn btn-primary w-100 py-2 fw-bold" onclick="submitPosInvoice()">
                Complete Checkout &amp; Generate Invoice
            </button>
        </div>
    </div>
</div>

<?php
$staffJson = json_encode($staff);
$preloadedJson = json_encode(array_map(static function ($item) use ($staff) {
    $fallbackStaff = !empty($item['staff_id']) ? (int) $item['staff_id'] : (!empty($staff) ? (int) $staff[0]['id'] : 0);
    return [
        'item_type'  => 'service',
        'item_id'    => (int) $item['service_id'],
        'item_name'  => $item['service_name'],
        'staff_id'   => $fallbackStaff,
        'quantity'   => 1,
        'unit_price' => (float) $item['unit_price'],
        'tax_rate'   => (float) $item['tax_rate'],
    ];
}, $preloadedItems));
$memSvcPct = $activeMembership ? (float) $activeMembership['service_discount_percent'] : 0;
$memProdPct = $activeMembership ? (float) $activeMembership['product_discount_percent'] : 0;
$apptIdVal = $preloadedAppointment ? (int) $preloadedAppointment['id'] : 0;
$queueIdVal = (int) $queueId;
$idemVal = json_encode($idempotencyKey);
$symJson = json_encode($sym);
$ptVal = (float) ($brand['loyalty_point_value'] ?? 1.0);
$custPtsInit = $selectedCustomer ? (int) $selectedCustomer['loyalty_points'] : 0;
$taxIncJson = $pricesIncludeTax ? 'true' : 'false';
$allowPartJson = $allowPartial ? 'true' : 'false';

$scriptsExtra = <<<HTML
<script>
const POS_STAFF = {$staffJson};
const POS_SYM = {$symJson};
const POS_APPT_ID = {$apptIdVal};
const POS_QUEUE_ID = {$queueIdVal};
const POS_IDEM_KEY = {$idemVal};
const POS_PT_VALUE = {$ptVal};
const POS_MIN_REDEEM = {$minRedeemPts};
const POS_TAX_INCLUSIVE = {$taxIncJson};
const POS_ALLOW_PARTIAL = {$allowPartJson};
let custAvailPoints = {$custPtsInit};
let memServicePct = {$memSvcPct};
let memProductPct = {$memProdPct};
let posItems = {$preloadedJson};
let computedNetTotal = 0;
let computedManualDisc = 0;

function renderPosCart() {
    const tbody = document.getElementById('posCartBody');
    if (!posItems.length) {
        tbody.innerHTML = '<tr><td colspan="7" class="text-center py-4 text-muted">Add services or retail products to start billing.</td></tr>';
        recalcPos();
        return;
    }
    tbody.innerHTML = posItems.map((it, idx) => {
        const staffOpts = ['<option value="">None</option>'].concat(
            POS_STAFF.map(s => `<option value="\${s.id}" \${parseInt(it.staff_id)===parseInt(s.id)?'selected':''}>\${SalonCRM.escapeHtml(s.full_name)}</option>`)
        ).join('');
        const gross = (it.quantity * it.unit_price).toFixed(2);
        return `<tr>
            <td><div class="fw-semibold small">\${SalonCRM.escapeHtml(it.item_name)}</div><span class="badge bg-light text-secondary border" style="font-size:0.68rem;">\${it.item_type}</span></td>
            <td><select class="form-select form-select-sm" onchange="posItems[\${idx}].staff_id=this.value">\${staffOpts}</select></td>
            <td><input type="number" step="1" min="1" \${it.max_stock ? 'max="'+it.max_stock+'"' : ''} value="\${it.quantity}" class="form-control form-control-sm" onchange="posItems[\${idx}].quantity=Math.max(1,parseFloat(this.value)||1);renderPosCart();"></td>
            <td class="small fw-medium">\${POS_SYM}\${it.unit_price.toFixed(2)}</td>
            <td class="small">\${it.tax_rate}%</td>
            <td class="fw-semibold small">\${POS_SYM}\${gross}</td>
            <td><button type="button" class="btn btn-sm btn-outline-danger py-0 px-2" onclick="posItems.splice(\${idx},1);renderPosCart();">&times;</button></td>
        </tr>`;
    }).join('');
    recalcPos();
}

function addPosItem(type) {
    const sel = document.getElementById(type === 'service' ? 'posServicePicker' : 'posProductPicker');
    const opt = sel.options[sel.selectedIndex];
    if (!opt || !opt.value) return;
    const itemId = parseInt(opt.value, 10);
    const maxStock = opt.dataset.stock ? parseFloat(opt.dataset.stock) : null;

    const existing = posItems.find(i => i.item_type === type && i.item_id === itemId);
    if (existing) {
        if (maxStock !== null && existing.quantity + 1 > maxStock) {
            SalonCRM.toast('Cannot exceed available stock (' + maxStock + ')', 'warning');
            return;
        }
        existing.quantity += 1;
    } else {
        posItems.push({
            item_type: type,
            item_id: itemId,
            item_name: opt.dataset.name,
            staff_id: POS_STAFF.length ? POS_STAFF[0].id : '',
            quantity: 1,
            unit_price: parseFloat(opt.dataset.price || 0),
            tax_rate: parseFloat(opt.dataset.tax || 18),
            max_stock: maxStock
        });
    }
    sel.selectedIndex = 0;
    renderPosCart();
}

function recalcPos() {
    let sub = 0, srvSub = 0, prodSub = 0, memDisc = 0, tax = 0;
    const applyMem = document.getElementById('applyMembershipChk').checked;

    posItems.forEach(it => {
        const g = Math.round(it.quantity * it.unit_price * 100) / 100;
        sub += g;
        if (it.item_type === 'service') srvSub += g; else prodSub += g;
        if (applyMem) {
            const pct = it.item_type === 'service' ? memServicePct : memProductPct;
            memDisc += Math.round(g * (pct / 100) * 100) / 100;
        }
    });

    memDisc = Math.min(sub, memDisc);
    let remCap = Math.max(0, sub - memDisc);

    const pts = Math.max(0, parseInt(document.getElementById('posRedeemPts').value || 0, 10));
    const loyDisc = Math.min(remCap, pts * POS_PT_VALUE);
    remCap = Math.max(0, remCap - loyDisc);

    const rawDisc = Math.max(0, parseFloat(document.getElementById('posManualDisc').value || 0));
    const discMode = document.getElementById('posDiscMode').value;
    computedManualDisc = discMode === 'pct'
        ? Math.min(remCap, Math.round(sub * (Math.min(100, rawDisc) / 100) * 100) / 100)
        : Math.min(remCap, rawDisc);

    const extraDisc = computedManualDisc + loyDisc;
    const availBase = Math.max(0, sub - memDisc);
    let netSum = 0;

    posItems.forEach(it => {
        const g = Math.round(it.quantity * it.unit_price * 100) / 100;
        const pct = applyMem ? (it.item_type === 'service' ? memServicePct : memProductPct) : 0;
        const mD = Math.round(g * (pct / 100) * 100) / 100;
        const afterM = Math.max(0, g - mD);
        const prop = availBase > 0 ? (afterM / availBase) : 0;
        const afterD = Math.max(0, afterM - (extraDisc * prop));
        netSum += afterD;
        if (POS_TAX_INCLUSIVE && it.tax_rate > 0) {
            const ex = afterD / (1 + (it.tax_rate / 100));
            tax += (afterD - ex);
        } else {
            tax += afterD * (it.tax_rate / 100);
        }
    });

    const tip = Math.max(0, parseFloat(document.getElementById('posTip').value || 0));
    computedNetTotal = POS_TAX_INCLUSIVE ? Math.max(0, netSum + tip) : Math.max(0, netSum + tax + tip);

    document.getElementById('sumServiceSub').textContent = POS_SYM + srvSub.toFixed(2);
    document.getElementById('sumProductSub').textContent = POS_SYM + prodSub.toFixed(2);
    document.getElementById('sumSubtotal').textContent = POS_SYM + sub.toFixed(2);
    document.getElementById('sumMemDisc').textContent = '-' + POS_SYM + memDisc.toFixed(2);
    document.getElementById('sumTax').textContent = POS_SYM + tax.toFixed(2);
    document.getElementById('sumTotal').textContent = POS_SYM + computedNetTotal.toFixed(2);

    const firstAmt = document.querySelector('.pos-pay-row .pay-amount');
    if (firstAmt && document.querySelectorAll('.pos-pay-row').length === 1) {
        firstAmt.value = computedNetTotal.toFixed(2);
    }
    updatePaymentStatusBar();
}

function updatePaymentStatusBar() {
    let entered = 0;
    document.querySelectorAll('.pos-pay-row .pay-amount').forEach(inp => {
        entered += Math.max(0, parseFloat(inp.value || 0));
    });
    const bal = Math.max(0, computedNetTotal - entered);
    document.getElementById('payEnteredTotal').textContent = POS_SYM + entered.toFixed(2);
    document.getElementById('payBalanceDue').textContent = POS_SYM + bal.toFixed(2);
}

function addPaymentRow() {
    const wrap = document.getElementById('posPaymentsWrap');
    const div = document.createElement('div');
    div.className = 'input-group input-group-sm pos-pay-row';
    div.innerHTML = `<select class="form-select pay-method" style="max-width:125px;"><option value="cash">Cash</option><option value="upi">UPI</option><option value="credit_card">Credit Card</option><option value="debit_card">Debit Card</option></select><input type="number" step="0.01" min="0" class="form-control pay-amount" placeholder="Amount" oninput="updatePaymentStatusBar()"><input type="text" class="form-control pay-ref" placeholder="Ref #">`;
    wrap.appendChild(div);
}

async function onPosCustomerChange() {
    const sel = document.getElementById('posCustomer');
    const cid = parseInt(sel.value || 0, 10);
    const info = document.getElementById('posCustomerInfo');
    if (!cid) {
        memServicePct = 0; memProductPct = 0; custAvailPoints = 0;
        info.textContent = 'Search or select a customer to view membership benefits & loyalty balance.';
        recalcPos();
        return;
    }
    try {
        const res = await SalonCRM.request('receptionist/customers/lookup?id=' + cid);
        const match = (res.customers || [])[0];
        if (match) {
            custAvailPoints = parseInt(match.loyalty_points || 0, 10);
            let html = 'Loyalty Points: <strong>' + custAvailPoints + '</strong> (min ' + POS_MIN_REDEEM + ' to redeem)';
            if (match.membership) {
                memServicePct = parseFloat(match.membership.service_discount_percent || 0);
                memProductPct = parseFloat(match.membership.product_discount_percent || 0);
                html += ' &bull; <span class="badge bg-pink-subtle text-pink">' + SalonCRM.escapeHtml(match.membership.plan_name) + ' (' + memServicePct + '% svc / ' + memProductPct + '% prod off)</span>';
            } else {
                memServicePct = 0; memProductPct = 0;
            }
            info.innerHTML = html;
        }
        recalcPos();
    } catch (e) {}
}

function initPosCustomerSearch() {
    const inp = document.getElementById('posCustomerSearch');
    const box = document.getElementById('posCustSuggest');
    if (!inp || !box) return;
    let timer = null;

    inp.addEventListener('input', () => {
        clearTimeout(timer);
        const q = inp.value.trim();
        if (q.length < 2) { box.classList.remove('show'); return; }
        timer = setTimeout(async () => {
            try {
                const res = await SalonCRM.request('receptionist/customers/lookup?q=' + encodeURIComponent(q));
                const list = res.customers || [];
                if (!list.length) {
                    box.innerHTML = '<div class="p-2 small text-muted">No matching customers found.</div>';
                } else {
                    box.innerHTML = list.map(c => `<a href="#" class="d-block px-3 py-2 border-bottom text-decoration-none text-dark small" onclick="pickPosCustomer(\${c.id}, '\${SalonCRM.escapeHtml(c.full_name)}', '\${SalonCRM.escapeHtml(c.phone)}');return false;"><strong>\${SalonCRM.escapeHtml(c.full_name)}</strong> <span class="text-muted">(\${SalonCRM.escapeHtml(c.phone)})</span></a>`).join('');
                }
                box.classList.add('show');
            } catch (e) {}
        }, 220);
    });
}

function pickPosCustomer(id, name, phone) {
    const sel = document.getElementById('posCustomer');
    if (!Array.from(sel.options).some(o => parseInt(o.value, 10) === id)) {
        const opt = new Option(name + ' (' + phone + ')', id, true, true);
        sel.add(opt);
    } else {
        sel.value = id;
    }
    document.getElementById('posCustSuggest').classList.remove('show');
    document.getElementById('posCustomerSearch').value = name;
    onPosCustomerChange();
}

async function submitPosInvoice() {
    const custId = parseInt(document.getElementById('posCustomer').value || 0, 10);
    if (!custId) { SalonCRM.toast('Please select a customer', 'warning'); return; }
    if (!posItems.length) { SalonCRM.toast('Please add at least one service or product', 'warning'); return; }

    const pts = parseInt(document.getElementById('posRedeemPts').value || 0, 10);
    if (pts > 0 && (pts < POS_MIN_REDEEM || pts > custAvailPoints)) {
        SalonCRM.toast('Loyalty points must be between ' + POS_MIN_REDEEM + ' and ' + custAvailPoints, 'warning');
        return;
    }

    const payments = [];
    let paidSum = 0;
    document.querySelectorAll('.pos-pay-row').forEach(r => {
        const amt = parseFloat(r.querySelector('.pay-amount').value || 0);
        if (amt > 0) {
            paidSum += amt;
            payments.push({
                payment_method: r.querySelector('.pay-method').value,
                amount: amt,
                reference_number: r.querySelector('.pay-ref').value || null
            });
        }
    });

    if (!POS_ALLOW_PARTIAL && paidSum + 0.01 < computedNetTotal) {
        SalonCRM.toast('Partial payments are disabled. Payment must cover full payable total.', 'warning');
        return;
    }

    const btn = document.getElementById('posSubmitBtn');
    btn.disabled = true;
    btn.textContent = 'Generating Invoice...';
    try {
        const res = await SalonCRM.request('receptionist/pos/checkout', {
            method: 'POST',
            body: {
                customer_id: custId,
                appointment_id: POS_APPT_ID || null,
                queue_id: POS_QUEUE_ID || null,
                idempotency_key: POS_IDEM_KEY,
                items: posItems.map(i => ({ item_type: i.item_type, item_id: i.item_id, staff_id: i.staff_id || null, quantity: i.quantity })),
                apply_membership: document.getElementById('applyMembershipChk').checked ? 1 : 0,
                discount_amount: computedManualDisc,
                redeem_points: pts,
                tip_amount: Math.max(0, parseFloat(document.getElementById('posTip').value || 0)),
                customer_gstin: document.getElementById('posCustomerGstin').value || null,
                notes: document.getElementById('posNotes').value || null,
                payments: payments
            }
        });
        SalonCRM.toast(res.message);
        window.location.href = res.redirect;
    } catch (e) {
        SalonCRM.toast(e.message, 'error');
        btn.disabled = false;
        btn.textContent = 'Complete Checkout & Generate Invoice';
    }
}

document.addEventListener('DOMContentLoaded', () => {
    renderPosCart();
    initPosCustomerSearch();
});
</script>
HTML;
?>
