<?php
declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Controller;
use App\Core\Request;
use App\Services\AvailabilityService;

class AvailabilityController extends Controller
{
    public function slots(Request $request): void
    {
        $salonId = $this->salonId();
        $date = (string) $request->query('date', date('Y-m-d'));
        $staffId = $request->query('staff_id') ? (int) $request->query('staff_id') : null;
        $serviceIdsRaw = (string) $request->query('service_ids', '');
        $serviceIds = array_values(array_filter(array_map('intval', explode(',', $serviceIdsRaw))));

        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            $this->json(['success' => false, 'message' => 'Invalid date.'], 422);
            return;
        }

        $duration = 30;
        if (!empty($serviceIds)) {
            $ph = implode(',', array_fill(0, count($serviceIds), '?'));
            $duration = (int) $this->db()->fetchColumn(
                "SELECT COALESCE(SUM(duration_minutes), 30) FROM services WHERE salon_id = ? AND id IN ({$ph})",
                array_merge([$salonId], $serviceIds)
            );
        }

        $avail = new AvailabilityService();
        $eligibleStaff = $avail->getEligibleStaffForServices($salonId, $serviceIds);
        $slots = $avail->getAvailableSlots($salonId, $date, max(15, $duration), $staffId, $serviceIds);

        $this->json([
            'success'        => true,
            'date'           => $date,
            'duration'       => $duration,
            'eligible_staff' => $eligibleStaff,
            'slots'          => $slots,
        ]);
    }
}
