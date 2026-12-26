<?php $sym = $brand['currency_symbol'] ?? '₹'; ?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
    <div>
        <h1 class="h4 fw-bold mb-1">Appointment Calendar</h1>
        <p class="text-muted small mb-0">Daily, weekly and monthly scheduling with conflict prevention.</p>
    </div>
    <div class="d-flex flex-wrap gap-2 align-items-center">
        <select id="calStaffFilter" class="form-select form-select-sm" style="width:auto;">
            <option value="0">All Stylists</option>
            <?php foreach ($staffList as $st): ?>
                <option value="<?= (int) $st['id'] ?>"><?= e($st['full_name']) ?></option>
            <?php endforeach; ?>
        </select>
        <select id="calServiceFilter" class="form-select form-select-sm" style="width:auto;">
            <option value="0">All Services</option>
            <?php foreach ($services as $srv): ?>
                <option value="<?= (int) $srv['id'] ?>"><?= e($srv['name']) ?></option>
            <?php endforeach; ?>
        </select>
        <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#newApptModal">+ New Appointment</button>
    </div>
</div>

<!-- Status Legend -->
<div class="d-flex flex-wrap gap-2 mb-3 small">
    <span class="badge" style="background:#F59E0B;">Booked</span>
    <span class="badge" style="background:#6D28D9;">Confirmed</span>
    <span class="badge" style="background:#0EA5E9;">Checked In</span>
    <span class="badge" style="background:#FB923C;">Waiting</span>
    <span class="badge" style="background:#EC4899;">In Service</span>
    <span class="badge" style="background:#16A34A;">Completed</span>
    <span class="badge" style="background:#94A3B8;">Cancelled</span>
    <span class="badge" style="background:#DC2626;">No-Show</span>
</div>

<div class="card-saas p-3">
    <div id="salonCalendar"></div>
</div>

<!-- New Appointment Modal -->
<div class="modal fade" id="newApptModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <form method="post" action="<?= e(base_url('/receptionist/appointments')) ?>" class="modal-content">
            <?= csrf_field() ?>
            <input type="hidden" name="idempotency_key" value="<?= e(bin2hex(random_bytes(12))) ?>">
            <div class="modal-header"><h5 class="modal-title fw-bold">Book Appointment</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body row g-3">
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Customer *</label>
                    <select name="customer_id" class="form-select" required>
                        <option value="">Select customer...</option>
                        <?php foreach ($customers as $c): ?>
                            <option value="<?= (int) $c['id'] ?>"><?= e($c['full_name']) ?> (<?= e($c['phone']) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Preferred Stylist</label>
                    <select name="staff_id" id="newApptStaff" class="form-select">
                        <option value="">Any Available Stylist</option>
                        <?php foreach ($staffList as $st): ?>
                            <option value="<?= (int) $st['id'] ?>"><?= e($st['full_name']) ?> (<?= e($st['designation']) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12">
                    <label class="form-label small fw-semibold">Services *</label>
                    <select name="service_ids[]" id="newApptServices" class="form-select" multiple size="5" required>
                        <?php foreach ($services as $srv):
                            $p = (!empty($srv['discounted_price']) && (float) $srv['discounted_price'] > 0) ? $srv['discounted_price'] : $srv['base_price'];
                        ?>
                            <option value="<?= (int) $srv['id'] ?>"><?= e($srv['name']) ?> — <?= e(format_money($p, $sym)) ?> (<?= (int) $srv['duration_minutes'] ?>m)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Date *</label>
                    <input type="date" name="appointment_date" id="newApptDate" value="<?= e($initialDate) ?>" class="form-control" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Start Time *</label>
                    <input type="time" name="start_time" id="newApptTime" value="11:00" class="form-control" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Source</label>
                    <select name="booking_source" class="form-select">
                        <option value="reception">Reception Desk</option>
                        <option value="phone">Phone Call</option>
                        <option value="walk_in">Walk-in</option>
                    </select>
                </div>
                <div class="col-12">
                    <label class="form-label small fw-semibold">Notes</label>
                    <input type="text" name="notes" class="form-control" placeholder="Special instructions...">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary">Confirm Appointment</button>
            </div>
        </form>
    </div>
</div>

<!-- Appointment Detail / Action Drawer Modal -->
<div class="modal fade" id="apptDetailModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <h5 class="modal-title fw-bold mb-0" id="adCustomer">Appointment</h5>
                    <div class="small text-muted" id="adRef"></div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-2 small"><strong>Phone:</strong> <span id="adPhone"></span></div>
                <div class="mb-2 small"><strong>Stylist:</strong> <span id="adStaff"></span></div>
                <div class="mb-2 small"><strong>Services:</strong> <span id="adServices"></span></div>
                <div class="mb-2 small"><strong>Time:</strong> <span id="adTime"></span></div>
                <div class="mb-3 small"><strong>Status:</strong> <span class="badge bg-primary" id="adStatus"></span></div>

                <label class="form-label small fw-semibold">Update Appointment Status</label>
                <div class="d-flex flex-wrap gap-1 mb-3">
                    <?php foreach (['confirmed','checked_in','waiting','in_service','completed','cancelled','no_show'] as $st): ?>
                        <button type="button" class="btn btn-xs btn-outline-secondary btn-sm py-1 px-2" onclick="changeApptStatus('<?= $st ?>')"><?= ucwords(str_replace('_', ' ', $st)) ?></button>
                    <?php endforeach; ?>
                </div>

                <hr>
                <div class="row g-2 align-items-end">
                    <div class="col-5">
                        <label class="form-label small fw-semibold">Reschedule Date</label>
                        <input type="date" id="adReschDate" class="form-control form-control-sm">
                    </div>
                    <div class="col-4">
                        <label class="form-label small fw-semibold">New Time</label>
                        <input type="time" id="adReschTime" class="form-control form-control-sm">
                    </div>
                    <div class="col-3">
                        <button type="button" class="btn btn-sm btn-outline-primary w-100" onclick="rescheduleAppt()">Move</button>
                    </div>
                </div>
            </div>
            <div class="modal-footer justify-content-between">
                <a id="adPosBtn" href="#" class="btn btn-sm btn-success">Generate POS Bill</a>
                <button type="button" class="btn btn-sm btn-light border" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<?php
$initDateJson = json_encode($initialDate);
$scriptsExtra = <<<HTML
<script>
let activeApptId = null;
let calendarObj = null;

document.addEventListener('DOMContentLoaded', () => {
    const calEl = document.getElementById('salonCalendar');
    calendarObj = new FullCalendar.Calendar(calEl, {
        initialView: window.innerWidth < 768 ? 'timeGridDay' : 'timeGridWeek',
        initialDate: {$initDateJson},
        headerToolbar: {
            left: 'prev,next today',
            center: 'title',
            right: 'dayGridMonth,timeGridWeek,timeGridDay'
        },
        slotMinTime: '08:00:00',
        slotMaxTime: '22:00:00',
        allDaySlot: false,
        height: 'auto',
        events: async (info, successCb, failureCb) => {
            try {
                const staffId = document.getElementById('calStaffFilter').value;
                const srvId = document.getElementById('calServiceFilter').value;
                const url = 'receptionist/calendar/events?start=' + encodeURIComponent(info.startStr) + '&end=' + encodeURIComponent(info.endStr) + '&staff_id=' + staffId + '&service_id=' + srvId;
                const res = await SalonCRM.request(url);
                successCb(res.events || []);
            } catch (e) {
                failureCb(e);
            }
        },
        dateClick: (info) => {
            const dt = info.dateStr.substring(0, 10);
            const tm = info.dateStr.length > 10 ? info.dateStr.substring(11, 16) : '11:00';
            document.getElementById('newApptDate').value = dt;
            document.getElementById('newApptTime').value = tm;
            new bootstrap.Modal(document.getElementById('newApptModal')).show();
        },
        eventClick: (info) => {
            const ev = info.event;
            const p = ev.extendedProps;
            activeApptId = ev.id;
            document.getElementById('adCustomer').textContent = p.customer_name;
            document.getElementById('adRef').textContent = p.booking_ref + ' • Source: ' + p.booking_source;
            document.getElementById('adPhone').textContent = p.customer_phone;
            document.getElementById('adStaff').textContent = p.staff_name;
            document.getElementById('adServices').textContent = p.services;
            document.getElementById('adTime').textContent = ev.start.toLocaleString([], {dateStyle:'medium', timeStyle:'short'});
            document.getElementById('adStatus').textContent = p.status.replace('_', ' ').toUpperCase();
            document.getElementById('adReschDate').value = ev.startStr.substring(0, 10);
            document.getElementById('adReschTime').value = ev.startStr.substring(11, 16);
            document.getElementById('adPosBtn').href = SalonCRM.url('receptionist/pos?appointment_id=' + ev.id);
            new bootstrap.Modal(document.getElementById('apptDetailModal')).show();
        }
    });
    calendarObj.render();

    document.getElementById('calStaffFilter').addEventListener('change', () => calendarObj.refetchEvents());
    document.getElementById('calServiceFilter').addEventListener('change', () => calendarObj.refetchEvents());
});

async function changeApptStatus(status) {
    if (!activeApptId) return;
    try {
        await SalonCRM.request('receptionist/appointments/' + activeApptId + '/status', {
            method: 'POST',
            body: { status }
        });
        SalonCRM.toast('Appointment marked as ' + status.replace('_', ' '));
        bootstrap.Modal.getInstance(document.getElementById('apptDetailModal')).hide();
        calendarObj.refetchEvents();
    } catch (e) {
        SalonCRM.toast(e.message, 'error');
    }
}

async function rescheduleAppt() {
    if (!activeApptId) return;
    const d = document.getElementById('adReschDate').value;
    const t = document.getElementById('adReschTime').value;
    try {
        await SalonCRM.request('receptionist/appointments/' + activeApptId + '/reschedule', {
            method: 'POST',
            body: { appointment_date: d, start_time: t }
        });
        SalonCRM.toast('Appointment rescheduled');
        bootstrap.Modal.getInstance(document.getElementById('apptDetailModal')).hide();
        calendarObj.refetchEvents();
    } catch (e) {
        SalonCRM.toast(e.message, 'error');
    }
}
</script>
HTML;
?>
