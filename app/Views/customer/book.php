<?php $sym = $brand['currency_symbol'] ?? '₹'; ?>
<div class="container py-4 py-lg-5" style="max-width:1180px;">
    <div class="text-center mb-4">
        <span class="badge bg-brand-soft text-brand-primary px-3 py-2 rounded-pill mb-2">Online Appointment Reservation</span>
        <h1 class="h3 fw-bold mb-1">Book Your Salon Experience</h1>
        <p class="text-muted small mb-0">Select treatments, choose your specialist, and lock in a real-time slot.</p>
    </div>

    <!-- Animated Stepper & Progress Bar -->
    <div class="mb-4 mx-auto" style="max-width:780px;">
        <div class="booking-steps justify-content-center mb-2" id="bookingStepper">
            <button type="button" class="booking-step-pill active border-0" data-step="1" onclick="jumpBookStep(1)">1. Services</button>
            <button type="button" class="booking-step-pill border-0" data-step="2" onclick="jumpBookStep(2)">2. Stylist</button>
            <button type="button" class="booking-step-pill border-0" data-step="3" onclick="jumpBookStep(3)">3. Date &amp; Time</button>
            <button type="button" class="booking-step-pill border-0" data-step="4" onclick="jumpBookStep(4)">4. Details</button>
            <button type="button" class="booking-step-pill border-0" data-step="5" onclick="jumpBookStep(5)">5. Confirm</button>
        </div>
        <div class="progress" style="height:5px;border-radius:999px;background:#E2E8F0;">
            <div id="bookingProgressBar" class="progress-bar" role="progressbar" style="width:20%;background:var(--brand-primary);transition:width .35s ease;"></div>
        </div>
    </div>

    <div class="row g-4 align-items-start">
        <!-- Main Wizard Area -->
        <div class="col-lg-8">
            <div class="card-saas p-3 p-md-4" id="bookingWizardCard">
                <!-- Step 1: Visual Service Selection -->
                <div class="book-pane" data-pane="1">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                        <h2 class="h5 fw-bold mb-0">Select One or Multiple Services</h2>
                        <span class="small text-muted" id="filteredServiceCount"><?= count($services) ?> services available</span>
                    </div>

                    <!-- Search + Audience + Category Filters -->
                    <div class="row g-2 mb-3">
                        <div class="col-md-5">
                            <input type="search" id="bookSrvSearch" class="form-control form-control-sm" placeholder="Search haircut, spa, facial, manicure...">
                        </div>
                        <div class="col-md-4">
                            <select id="bookCatFilter" class="form-select form-select-sm">
                                <option value="all">All Categories</option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?= (int) $cat['id'] ?>"><?= e($cat['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <select id="bookAudienceFilter" class="form-select form-select-sm">
                                <option value="all">All Guests</option>
                                <option value="women">Women</option>
                                <option value="men">Men</option>
                                <option value="kids">Kids</option>
                                <option value="unisex">Unisex</option>
                            </select>
                        </div>
                    </div>

                    <div class="row g-3" id="bookServicesGrid">
                        <?php foreach ($services as $srv):
                            $p = (!empty($srv['discounted_price']) && (float) $srv['discounted_price'] > 0) ? (float) $srv['discounted_price'] : (float) $srv['base_price'];
                            $isSelected = in_array((int) $srv['id'], $preselected, true);
                            $img = media_url($srv['image_path'], 'images/services/default-service.webp');
                            $alt = $srv['image_alt'] ?: $srv['name'];
                        ?>
                        <div class="col-sm-6 book-service-col"
                             data-id="<?= (int) $srv['id'] ?>"
                             data-cat="<?= (int) $srv['category_id'] ?>"
                             data-audience="<?= e($srv['gender_target']) ?>"
                             data-name="<?= e(strtolower($srv['name'] . ' ' . $srv['category_name'])) ?>">
                            <div class="book-service-card <?= $isSelected ? 'selected' : '' ?>"
                                 data-service-id="<?= (int) $srv['id'] ?>"
                                 data-service-name="<?= e($srv['name']) ?>"
                                 data-service-price="<?= $p ?>"
                                 data-service-dur="<?= (int) $srv['duration_minutes'] ?>"
                                 data-service-cat="<?= e($srv['category_name']) ?>">
                                <div class="position-relative overflow-hidden" style="aspect-ratio:16/10;background:#F1F5F9;">
                                    <img src="<?= e($img) ?>" alt="<?= e($alt) ?>" class="w-100 h-100 object-fit-cover book-card-img" loading="lazy">
                                    <span class="badge bg-white text-dark position-absolute top-0 start-0 m-2 shadow-xs" style="font-size:0.7rem;">
                                        <?= e(ucfirst($srv['gender_target'])) ?>
                                    </span>
                                    <span class="book-check-badge position-absolute top-0 end-0 m-2" aria-hidden="true">&#10003;</span>
                                </div>
                                <div class="p-3 d-flex flex-column flex-grow-1">
                                    <div class="d-flex justify-content-between align-items-center small text-muted mb-1">
                                        <span class="text-brand-primary fw-semibold"><?= e($srv['category_name']) ?></span>
                                        <span><?= (int) $srv['duration_minutes'] ?> mins</span>
                                    </div>
                                    <h3 class="h6 fw-bold mb-1"><?= e($srv['name']) ?></h3>
                                    <p class="text-muted small flex-grow-1 mb-3"><?= e(mb_strimwidth((string) ($srv['description'] ?? ''), 0, 70, '...')) ?></p>
                                    <div class="d-flex justify-content-between align-items-center pt-2 border-top">
                                        <div>
                                            <span class="fw-bold text-dark"><?= e(format_money($p, $sym)) ?></span>
                                            <?php if (!empty($srv['discounted_price']) && (float) $srv['discounted_price'] < (float) $srv['base_price']): ?>
                                                <span class="text-muted text-decoration-line-through small ms-1"><?= e(format_money($srv['base_price'], $sym)) ?></span>
                                            <?php endif; ?>
                                        </div>
                                        <button type="button" class="btn btn-sm book-select-btn <?= $isSelected ? 'btn-primary' : 'btn-outline-primary' ?>">
                                            <?= $isSelected ? 'Selected &#10003;' : 'Select Service' ?>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Step 2: Select Compatible Stylist -->
                <div class="book-pane d-none" data-pane="2">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <div>
                            <h2 class="h5 fw-bold mb-0">Choose Your Preferred Stylist</h2>
                            <div class="small text-muted" id="stylistCompatNote">Showing stylists qualified for your selected services.</div>
                        </div>
                    </div>
                    <div class="row g-3" id="stylistPickerGrid">
                        <div class="col-md-4">
                            <label class="stylist-pick-card card-saas p-3 text-center d-block cursor-pointer h-100 selected" data-staff-card="">
                                <input type="radio" name="book_staff" value="" data-name="Any Available Stylist" class="d-none" checked>
                                <div class="rounded-circle bg-brand-soft text-brand-primary d-flex align-items-center justify-content-center mx-auto mb-2" style="width:58px;height:58px;font-weight:700;">ANY</div>
                                <div class="fw-bold small">Any Available Stylist</div>
                                <div class="small text-muted mt-1">Earliest available appointment slot</div>
                            </label>
                        </div>
                        <?php foreach ($stylists as $st): ?>
                        <div class="col-md-4 stylist-col" data-staff-id="<?= (int) $st['id'] ?>">
                            <label class="stylist-pick-card card-saas p-3 text-center d-block cursor-pointer h-100" data-staff-card="<?= (int) $st['id'] ?>">
                                <input type="radio" name="book_staff" value="<?= (int) $st['id'] ?>" data-name="<?= e($st['full_name']) ?>" class="d-none">
                                <img src="<?= e(media_url($st['photo_path'], 'images/staff/default-staff.webp')) ?>" width="58" height="58" class="rounded-circle object-fit-cover d-block mx-auto mb-2 border" alt="<?= e($st['full_name']) ?>">
                                <div class="fw-bold small"><?= e($st['full_name']) ?></div>
                                <div class="text-brand-primary" style="font-size:0.75rem;"><?= e($st['designation']) ?></div>
                                <div class="text-muted mt-1" style="font-size:0.72rem;">&#9733; <?= number_format((float) $st['public_rating'], 1) ?> &bull; <?= e($st['specializations'] ?? '') ?></div>
                            </label>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <div class="d-flex justify-content-between mt-4 pt-3 border-top">
                        <button type="button" class="btn btn-light border" onclick="goBookStep(1)">&larr; Back to Services</button>
                        <button type="button" class="btn btn-primary px-4" onclick="goBookStep(3)">Next: Date &amp; Time &rarr;</button>
                    </div>
                </div>

                <!-- Step 3: Select Date & Time Slot -->
                <div class="book-pane d-none" data-pane="3">
                    <h2 class="h5 fw-bold mb-3">Select Date and Available Time Slot</h2>
                    <div id="slotInvalidAlert" class="alert alert-warning small d-none mb-3">
                        Your previously selected time slot is unavailable for the updated services or stylist. Please choose a new slot.
                    </div>
                    <div class="row g-3 mb-3 align-items-end">
                        <div class="col-md-5">
                            <label class="form-label small fw-semibold">Appointment Date *</label>
                            <input type="date" id="bookDate" min="<?= date('Y-m-d') ?>" value="<?= date('Y-m-d', strtotime('+1 day')) ?>" class="form-control">
                        </div>
                        <div class="col-md-7">
                            <div class="small text-muted p-2 rounded-2 bg-light border" id="slotDurationInfo">Checking availability...</div>
                        </div>
                    </div>
                    <div id="dynamicSlotsGrid" class="row g-2"></div>
                    <div class="d-flex justify-content-between mt-4 pt-3 border-top">
                        <button type="button" class="btn btn-light border" onclick="goBookStep(2)">&larr; Back to Stylist</button>
                        <button type="button" class="btn btn-primary px-4" id="step3NextBtn" onclick="goBookStep(4)">Next: Your Info &rarr;</button>
                    </div>
                </div>

                <!-- Step 4: Customer Info -->
                <div class="book-pane d-none" data-pane="4">
                    <h2 class="h5 fw-bold mb-3">Your Contact Information</h2>
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Full Name *</label>
                            <input type="text" id="bookName" value="<?= e($customer['full_name'] ?? '') ?>" class="form-control" placeholder="Your full name" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Mobile Number *</label>
                            <input type="tel" id="bookPhone" value="<?= e($customer['phone'] ?? '') ?>" class="form-control" placeholder="10-digit mobile" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Email Address</label>
                            <input type="email" id="bookEmail" value="<?= e($customer['email'] ?? '') ?>" class="form-control" placeholder="you@example.com">
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold">Special Requests / Notes</label>
                            <textarea id="bookNotes" rows="2" class="form-control" placeholder="Allergies, hair preferences or special occasion notes..."></textarea>
                        </div>
                    </div>
                    <div class="d-flex justify-content-between mt-4 pt-3 border-top">
                        <button type="button" class="btn btn-light border" onclick="goBookStep(3)">&larr; Back to Date &amp; Time</button>
                        <button type="button" class="btn btn-primary px-4" onclick="goBookStep(5)">Next: Review &amp; Confirm &rarr;</button>
                    </div>
                </div>

                <!-- Step 5: Review & Confirm -->
                <div class="book-pane d-none" data-pane="5">
                    <h2 class="h5 fw-bold mb-3">Review &amp; Confirm Appointment</h2>
                    <div class="bg-light rounded-3 p-3 p-md-4 mb-3 small border" id="bookingReviewBox"></div>
                    <div id="conflictAlternativesBox" class="alert alert-warning small d-none mb-3"></div>
                    <div class="alert alert-info small mb-3">
                        <strong>Cancellation &amp; Rescheduling Policy:</strong> <?= e($brand['cancellation_policy_text'] ?? 'Free cancellation or rescheduling up to 4 hours before your appointment.') ?>
                    </div>
                    <div class="d-flex justify-content-between mt-4 pt-3 border-top">
                        <button type="button" class="btn btn-light border" onclick="goBookStep(4)">&larr; Back to Details</button>
                        <button type="button" id="confirmBookBtn" class="btn btn-success px-5 fw-bold" onclick="submitOnlineBooking()">Confirm Appointment</button>
                    </div>
                </div>

                <!-- Step 6: Animated Confirmation Screen -->
                <div class="book-pane d-none text-center py-4" data-pane="6" id="bookingConfirmedPane">
                    <div class="confirm-check-circle mx-auto mb-3">&#10003;</div>
                    <h2 class="h4 fw-bold mb-2">Appointment Confirmed!</h2>
                    <p class="text-muted small mb-2">Your unique booking reference number is:</p>
                    <div class="badge bg-brand-soft text-brand-primary fs-4 px-4 py-2 mb-3" id="confirmedRefCode">APT-XXXXXX</div>
                    <p class="small text-muted mb-4" id="confirmedMeta"></p>
                    <div class="d-flex flex-wrap justify-content-center gap-2">
                        <a href="<?= e(base_url('/customer/account')) ?>" class="btn btn-primary">View My Bookings</a>
                        <button type="button" class="btn btn-outline-primary" onclick="resetForAnotherBooking()">Book Another Visit</button>
                        <a href="<?= e(base_url('/')) ?>" class="btn btn-light border">Back to Salon Home</a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Sticky Desktop Booking Summary -->
        <div class="col-lg-4 d-none d-lg-block">
            <div class="card-saas p-4 position-sticky" style="top:88px;" id="desktopBookingSummary">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h2 class="h6 fw-bold mb-0">Booking Summary</h2>
                    <span class="badge bg-brand-soft text-brand-primary" id="summaryCountBadge">0 selected</span>
                </div>
                <div id="summarySelectedList" class="mb-3" style="max-height:260px;overflow-y:auto;">
                    <div class="text-muted small py-3 text-center">Click any service card to add it to your visit.</div>
                </div>
                <hr class="my-2">
                <div class="d-flex justify-content-between small mb-1">
                    <span class="text-muted">Stylist</span>
                    <strong id="summaryStylistName">Any Available</strong>
                </div>
                <div class="d-flex justify-content-between small mb-1">
                    <span class="text-muted">Date &amp; Time</span>
                    <strong id="summaryDateTime">Not selected</strong>
                </div>
                <div class="d-flex justify-content-between small mb-1">
                    <span class="text-muted">Estimated Duration</span>
                    <strong id="summaryDuration">0 mins</strong>
                </div>
                <div class="d-flex justify-content-between align-items-center mt-3 pt-2 border-top mb-3">
                    <span class="fw-bold">Estimated Total</span>
                    <span class="h5 fw-bold text-brand-primary mb-0" id="summaryTotalPrice"><?= e($sym) ?>0.00</span>
                </div>
                <button type="button" id="desktopContinueBtn" class="btn btn-primary w-100 py-2 fw-semibold" onclick="advanceFromSummary()" disabled>
                    Continue to Stylist &rarr;
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Mobile Sticky Booking Summary Bar -->
<div class="d-lg-none fixed-bottom bg-white border-top shadow-lg px-3 py-2" id="mobileBookingBar" style="z-index:1035;">
    <div class="d-flex align-items-center justify-content-between gap-2">
        <div>
            <div class="small fw-bold" id="mobileSummaryTitle">0 services selected</div>
            <div class="text-muted" style="font-size:0.75rem;" id="mobileSummaryMeta">0 mins &bull; <?= e($sym) ?>0.00</div>
        </div>
        <button type="button" id="mobileContinueBtn" class="btn btn-primary btn-sm px-3 fw-semibold" onclick="advanceFromSummary()" disabled>
            Continue &rarr;
        </button>
    </div>
</div>

<?php
$symJson = json_encode($sym);
$idemJson = json_encode($idempotencyKey);
$scriptsExtra = <<<HTML
<script>
const BOOK_SYM = {$symJson};
let BOOK_IDEM = {$idemJson};
let currentBookStep = 1;
let selectedServices = new Map();
let selectedSlotTime = '';
let selectedSlotLabel = '';
let compatibleStaffIds = null;

function initPreselectedServices() {
    document.querySelectorAll('.book-service-card').forEach(card => {
        if (card.classList.contains('selected')) {
            const id = parseInt(card.dataset.serviceId, 10);
            selectedServices.set(id, {
                id: id,
                name: card.dataset.serviceName,
                price: parseFloat(card.dataset.servicePrice),
                dur: parseInt(card.dataset.serviceDur, 10),
                cat: card.dataset.serviceCat
            });
        }
    });
    renderBookingSummary();
}

function toggleServiceSelection(card) {
    const id = parseInt(card.dataset.serviceId, 10);
    const btn = card.querySelector('.book-select-btn');
    if (selectedServices.has(id)) {
        selectedServices.delete(id);
        card.classList.remove('selected');
        if (btn) {
            btn.classList.remove('btn-primary');
            btn.classList.add('btn-outline-primary');
            btn.innerHTML = 'Select Service';
        }
    } else {
        selectedServices.set(id, {
            id: id,
            name: card.dataset.serviceName,
            price: parseFloat(card.dataset.servicePrice),
            dur: parseInt(card.dataset.serviceDur, 10),
            cat: card.dataset.serviceCat
        });
        card.classList.add('selected');
        if (btn) {
            btn.classList.remove('btn-outline-primary');
            btn.classList.add('btn-primary');
            btn.innerHTML = 'Selected &#10003;';
        }
    }
    compatibleStaffIds = null;
    renderBookingSummary();
}

function removeSelectedService(id) {
    const card = document.querySelector('.book-service-card[data-service-id="' + id + '"]');
    if (card) {
        toggleServiceSelection(card);
    } else {
        selectedServices.delete(id);
        renderBookingSummary();
    }
}

function renderBookingSummary() {
    const items = Array.from(selectedServices.values());
    const count = items.length;
    const total = items.reduce((a, b) => a + b.price, 0);
    const dur = items.reduce((a, b) => a + b.dur, 0);

    document.getElementById('summaryCountBadge').textContent = count + ' selected';
    document.getElementById('summaryDuration').textContent = dur + ' mins';
    document.getElementById('summaryTotalPrice').textContent = BOOK_SYM + total.toFixed(2);

    const listEl = document.getElementById('summarySelectedList');
    if (!count) {
        listEl.innerHTML = '<div class="text-muted small py-3 text-center">Click any service card to add it to your visit.</div>';
    } else {
        listEl.innerHTML = items.map(it => `
            <div class="d-flex justify-content-between align-items-center py-2 border-bottom small">
                <div class="pe-2">
                    <div class="fw-semibold">\${SalonCRM.escapeHtml(it.name)}</div>
                    <div class="text-muted" style="font-size:0.72rem;">\${it.dur} mins &bull; \${BOOK_SYM}\${it.price.toFixed(2)}</div>
                </div>
                <button type="button" class="btn btn-xs btn-light border text-danger py-0 px-2" aria-label="Remove \${SalonCRM.escapeHtml(it.name)}" onclick="removeSelectedService(\${it.id})">&times;</button>
            </div>
        `).join('');
    }

    const staffRadio = document.querySelector('input[name="book_staff"]:checked');
    document.getElementById('summaryStylistName').textContent = staffRadio ? (staffRadio.dataset.name || 'Any Available') : 'Any Available';
    const dtVal = document.getElementById('bookDate') ? document.getElementById('bookDate').value : '';
    document.getElementById('summaryDateTime').textContent = selectedSlotLabel ? (dtVal + ' · ' + selectedSlotLabel) : (dtVal || 'Not selected');

    const deskBtn = document.getElementById('desktopContinueBtn');
    const mobBtn = document.getElementById('mobileContinueBtn');
    if (deskBtn) {
        deskBtn.disabled = count === 0;
        if (currentBookStep === 1) deskBtn.textContent = 'Continue to Stylist →';
        else if (currentBookStep === 2) deskBtn.textContent = 'Continue to Date & Time →';
        else if (currentBookStep === 3) deskBtn.textContent = 'Continue to Details →';
        else if (currentBookStep === 4) deskBtn.textContent = 'Review Booking →';
        else deskBtn.textContent = 'Confirm Appointment';
    }
    if (mobBtn) {
        mobBtn.disabled = count === 0;
        mobBtn.textContent = currentBookStep < 5 ? 'Continue →' : 'Confirm';
    }
    document.getElementById('mobileSummaryTitle').textContent = count + (count === 1 ? ' service selected' : ' services selected');
    document.getElementById('mobileSummaryMeta').textContent = dur + ' mins • ' + BOOK_SYM + total.toFixed(2);
}

function advanceFromSummary() {
    if (currentBookStep < 5) {
        goBookStep(currentBookStep + 1);
    } else if (currentBookStep === 5) {
        submitOnlineBooking();
    }
}

function filterBookingServices() {
    const q = (document.getElementById('bookSrvSearch').value || '').trim().toLowerCase();
    const cat = document.getElementById('bookCatFilter').value;
    const aud = document.getElementById('bookAudienceFilter').value;
    let shown = 0;

    document.querySelectorAll('.book-service-col').forEach(col => {
        const matchQ = !q || col.dataset.name.includes(q);
        const matchCat = cat === 'all' || col.dataset.cat === cat;
        const matchAud = aud === 'all' || col.dataset.audience === aud || (aud !== 'kids' && col.dataset.audience === 'unisex');
        const ok = matchQ && matchCat && matchAud;
        col.classList.toggle('d-none', !ok);
        if (ok) shown++;
    });
    document.getElementById('filteredServiceCount').textContent = shown + ' services available';
}

function jumpBookStep(step) {
    if (step <= currentBookStep) {
        goBookStep(step);
    }
}

async function refreshCompatibleStylists() {
    const ids = Array.from(selectedServices.keys()).join(',');
    const date = document.getElementById('bookDate').value;
    try {
        const res = await SalonCRM.request('api/availability/slots?date=' + encodeURIComponent(date) + '&service_ids=' + encodeURIComponent(ids));
        compatibleStaffIds = new Set((res.eligible_staff || []).map(s => parseInt(s.id, 10)));
        let compatCount = 0;
        document.querySelectorAll('.stylist-col').forEach(col => {
            const sid = parseInt(col.dataset.staffId, 10);
            const ok = compatibleStaffIds.has(sid);
            col.classList.toggle('d-none', !ok);
            if (ok) compatCount++;
            else {
                const rad = col.querySelector('input[type="radio"]');
                if (rad && rad.checked) {
                    const anyRad = document.querySelector('input[name="book_staff"][value=""]');
                    if (anyRad) { anyRad.checked = true; highlightStylistCard(anyRad); }
                }
            }
        });
        document.getElementById('stylistCompatNote').textContent = compatCount + ' specialist(s) qualified for your selected treatments.';
    } catch (e) {}
}

function highlightStylistCard(radio) {
    document.querySelectorAll('.stylist-pick-card').forEach(c => c.classList.remove('selected', 'border-primary'));
    const card = radio.closest('.stylist-pick-card');
    if (card) card.classList.add('selected', 'border-primary');
    renderBookingSummary();
}

async function goBookStep(step) {
    if (step > 1 && selectedServices.size === 0) {
        SalonCRM.toast('Please select at least one service first.', 'warning');
        return;
    }
    if (step === 4 && !selectedSlotTime) {
        SalonCRM.toast('Please pick an available time slot.', 'warning');
        return;
    }
    if (step === 5) {
        if (!document.getElementById('bookName').value.trim() || !document.getElementById('bookPhone').value.trim()) {
            SalonCRM.toast('Please enter your name and mobile number.', 'warning');
            return;
        }
        renderReviewBox();
    }

    currentBookStep = step;
    document.querySelectorAll('.book-pane').forEach(p => p.classList.add('d-none'));
    const targetPane = document.querySelector('.book-pane[data-pane="' + step + '"]');
    if (targetPane) targetPane.classList.remove('d-none');

    document.querySelectorAll('.booking-step-pill').forEach(pill => {
        const s = parseInt(pill.dataset.step, 10);
        pill.classList.remove('active', 'done');
        if (s === step) pill.classList.add('active');
        else if (s < step) pill.classList.add('done');
    });
    const pct = Math.min(100, step * 20);
    document.getElementById('bookingProgressBar').style.width = pct + '%';

    if (step === 2) {
        await refreshCompatibleStylists();
    } else if (step === 3) {
        await loadDynamicSlots();
    }
    renderBookingSummary();
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

async function loadDynamicSlots() {
    const ids = Array.from(selectedServices.keys()).join(',');
    const date = document.getElementById('bookDate').value;
    const staffRadio = document.querySelector('input[name="book_staff"]:checked');
    const staffId = staffRadio ? staffRadio.value : '';
    const grid = document.getElementById('dynamicSlotsGrid');
    const invalidAlert = document.getElementById('slotInvalidAlert');
    invalidAlert.classList.add('d-none');

    const prevTime = selectedSlotTime;
    grid.innerHTML = '<div class="col-12"><div class="skeleton" style="height:44px;"></div></div>';

    try {
        const res = await SalonCRM.request('api/availability/slots?date=' + encodeURIComponent(date) + '&staff_id=' + encodeURIComponent(staffId) + '&service_ids=' + encodeURIComponent(ids));
        document.getElementById('slotDurationInfo').innerHTML = 'Estimated duration: <strong>' + res.duration + ' mins</strong> &bull; Showing real-time availability';
        const slots = res.slots || [];
        if (!slots.length) {
            selectedSlotTime = '';
            selectedSlotLabel = '';
            grid.innerHTML = '<div class="col-12 alert alert-warning small">No slots available on this date for the selected stylist. Try another date or choose "Any Available Stylist".</div>';
            renderBookingSummary();
            return;
        }

        let prevStillValid = false;
        grid.innerHTML = slots.map(sl => {
            const isSel = prevTime && sl.time === prevTime && sl.available;
            if (isSel) {
                prevStillValid = true;
                selectedSlotLabel = sl.label;
            }
            return `
            <div class="col-4 col-sm-3 col-md-2">
                <button type="button" class="slot-chip w-100 \${isSel ? 'selected' : ''}" \${sl.available ? '' : 'disabled'} onclick="pickSlot(this, '\${sl.time}', '\${SalonCRM.escapeHtml(sl.label)}')">
                    \${sl.label}
                </button>
            </div>`;
        }).join('');

        if (prevTime && !prevStillValid) {
            selectedSlotTime = '';
            selectedSlotLabel = '';
            invalidAlert.classList.remove('d-none');
        }
        renderBookingSummary();
    } catch (e) {
        grid.innerHTML = '<div class="col-12 text-danger small">' + SalonCRM.escapeHtml(e.message) + '</div>';
    }
}

function pickSlot(btn, time, label) {
    document.querySelectorAll('.slot-chip').forEach(b => b.classList.remove('selected'));
    btn.classList.add('selected');
    selectedSlotTime = time;
    selectedSlotLabel = label;
    document.getElementById('slotInvalidAlert').classList.add('d-none');
    renderBookingSummary();
}

function renderReviewBox() {
    const items = Array.from(selectedServices.values());
    const total = items.reduce((a, b) => a + b.price, 0);
    const dur = items.reduce((a, b) => a + b.dur, 0);
    const staffRadio = document.querySelector('input[name="book_staff"]:checked');
    const staffLabel = staffRadio ? (staffRadio.dataset.name || 'Any Available Stylist') : 'Any Available Stylist';
    const dt = document.getElementById('bookDate').value;

    const listHtml = items.map(i => `<div class="d-flex justify-content-between py-1"><span>\${SalonCRM.escapeHtml(i.name)} (\${i.dur}m)</span><strong>\${BOOK_SYM}\${i.price.toFixed(2)}</strong></div>`).join('');

    document.getElementById('bookingReviewBox').innerHTML = `
        <div class="fw-bold mb-2">Selected Services</div>
        \${listHtml}
        <hr class="my-2">
        <div class="mb-1"><strong>Stylist:</strong> \${SalonCRM.escapeHtml(staffLabel)}</div>
        <div class="mb-1"><strong>Date &amp; Time:</strong> \${dt} at \${SalonCRM.escapeHtml(selectedSlotLabel || selectedSlotTime.substring(0,5))} (\${dur} mins)</div>
        <div class="mb-2"><strong>Guest:</strong> \${SalonCRM.escapeHtml(document.getElementById('bookName').value)} (\${SalonCRM.escapeHtml(document.getElementById('bookPhone').value)})</div>
        <div class="fs-5 fw-bold text-brand-primary mt-2">Estimated Payable at Salon: \${BOOK_SYM}\${total.toFixed(2)}</div>
    `;
}

async function submitOnlineBooking() {
    const btn = document.getElementById('confirmBookBtn');
    const altBox = document.getElementById('conflictAlternativesBox');
    altBox.classList.add('d-none');
    btn.disabled = true;
    btn.textContent = 'Confirming...';

    const items = Array.from(selectedServices.values());
    const staffRadio = document.querySelector('input[name="book_staff"]:checked');

    try {
        const res = await SalonCRM.request('book/confirm', {
            method: 'POST',
            body: {
                service_ids: items.map(i => i.id),
                staff_id: staffRadio ? staffRadio.value : '',
                appointment_date: document.getElementById('bookDate').value,
                start_time: selectedSlotTime,
                full_name: document.getElementById('bookName').value,
                phone: document.getElementById('bookPhone').value,
                email: document.getElementById('bookEmail').value,
                notes: document.getElementById('bookNotes').value,
                idempotency_key: BOOK_IDEM
            }
        });
        document.querySelectorAll('.book-pane').forEach(p => p.classList.add('d-none'));
        document.getElementById('bookingConfirmedPane').classList.remove('d-none');
        document.getElementById('confirmedRefCode').textContent = res.booking_ref;
        document.getElementById('confirmedMeta').textContent = res.date_label + ' at ' + res.time_label + ' (' + res.status.toUpperCase() + ')';
        document.getElementById('bookingProgressBar').style.width = '100%';
        const mobBar = document.getElementById('mobileBookingBar');
        if (mobBar) mobBar.classList.add('d-none');
    } catch (e) {
        SalonCRM.toast(e.message, 'error');
        if (e.data && Array.isArray(e.data.alternatives) && e.data.alternatives.length) {
            altBox.innerHTML = '<strong>Alternative stylists available for this exact slot:</strong><div class="d-flex flex-wrap gap-2 mt-2">' +
                e.data.alternatives.map(a => `<button type="button" class="btn btn-sm btn-outline-primary" onclick="switchToAltStylist(\${a.id}, '\${SalonCRM.escapeHtml(a.name)}')">Switch to \${SalonCRM.escapeHtml(a.name)}</button>`).join('') +
                '</div>';
            altBox.classList.remove('d-none');
        }
        btn.disabled = false;
        btn.textContent = 'Confirm Appointment';
    }
}

function switchToAltStylist(staffId, name) {
    const rad = document.querySelector('input[name="book_staff"][value="' + staffId + '"]');
    if (rad) {
        rad.checked = true;
        highlightStylistCard(rad);
    }
    document.getElementById('conflictAlternativesBox').classList.add('d-none');
    renderReviewBox();
    SalonCRM.toast('Switched stylist to ' + name + '. Click Confirm Appointment.');
}

function resetForAnotherBooking() {
    BOOK_IDEM = 'bk-' + Date.now() + '-' + Math.random().toString(36).slice(2, 10);
    selectedSlotTime = '';
    selectedSlotLabel = '';
    const mobBar = document.getElementById('mobileBookingBar');
    if (mobBar) mobBar.classList.remove('d-none');
    goBookStep(1);
}

document.addEventListener('DOMContentLoaded', () => {
    initPreselectedServices();

    const grid = document.getElementById('bookServicesGrid');
    if (grid) {
        grid.addEventListener('click', (e) => {
            const card = e.target.closest('.book-service-card');
            if (!card) return;
            toggleServiceSelection(card);
        });
    }

    document.querySelectorAll('input[name="book_staff"]').forEach(rad => {
        rad.addEventListener('change', () => {
            highlightStylistCard(rad);
        });
    });

    document.getElementById('bookSrvSearch').addEventListener('input', filterBookingServices);
    document.getElementById('bookCatFilter').addEventListener('change', filterBookingServices);
    document.getElementById('bookAudienceFilter').addEventListener('change', filterBookingServices);
    document.getElementById('bookDate').addEventListener('change', loadDynamicSlots);
});
</script>
HTML;
?>
