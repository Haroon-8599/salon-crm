<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

class SegmentationService
{
    private Database $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    public function classifyCustomer(int $salonId, int $customerId): string
    {
        $settings = $this->db->fetch(
            "SELECT vip_min_spend, vip_min_visits, regular_min_visits, inactive_days_threshold
             FROM salon_settings WHERE salon_id = ? LIMIT 1",
            [$salonId]
        );

        $vipSpend = (float) ($settings['vip_min_spend'] ?? 15000);
        $vipVisits = (int) ($settings['vip_min_visits'] ?? 8);
        $regVisits = (int) ($settings['regular_min_visits'] ?? 3);
        $inactiveDays = (int) ($settings['inactive_days_threshold'] ?? 90);

        $cust = $this->db->fetch(
            "SELECT total_visits, lifetime_spend, last_visit_at FROM customers WHERE id = ? AND salon_id = ?",
            [$customerId, $salonId]
        );
        if (!$cust) {
            return 'new';
        }

        $visits = (int) $cust['total_visits'];
        $spend = (float) $cust['lifetime_spend'];
        $lastVisit = $cust['last_visit_at'];

        $segment = 'new';
        if ($lastVisit !== null && strtotime($lastVisit) < strtotime("-{$inactiveDays} days")) {
            $segment = 'inactive';
        } elseif ($spend >= $vipSpend || $visits >= $vipVisits) {
            $segment = 'vip';
        } elseif ($visits >= $regVisits) {
            $segment = 'regular';
        }

        $this->db->execute(
            "UPDATE customers SET segment = ? WHERE id = ? AND salon_id = ?",
            [$segment, $customerId, $salonId]
        );

        return $segment;
    }

    public function recalculateAll(int $salonId): int
    {
        $ids = $this->db->fetchAll("SELECT id FROM customers WHERE salon_id = ? AND status = 'active'", [$salonId]);
        $count = 0;
        foreach ($ids as $row) {
            $this->classifyCustomer($salonId, (int) $row['id']);
            $count++;
        }
        return $count;
    }
}
