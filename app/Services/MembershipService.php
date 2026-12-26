<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

class MembershipService
{
    private Database $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    public function getActiveCustomerMembership(int $salonId, int $customerId): ?array
    {
        // Auto-expire past-due memberships for accuracy
        $this->db->execute(
            "UPDATE customer_memberships SET status = 'expired'
             WHERE salon_id = ? AND customer_id = ? AND status = 'active' AND end_date < CURDATE()",
            [$salonId, $customerId]
        );

        return $this->db->fetch(
            "SELECT cm.*, mp.name AS plan_name, mp.service_discount_percent, mp.product_discount_percent, mp.max_usage_limit
             FROM customer_memberships cm
             INNER JOIN membership_plans mp ON mp.id = cm.plan_id
             WHERE cm.salon_id = ? AND cm.customer_id = ? AND cm.status = 'active' AND cm.end_date >= CURDATE()
             ORDER BY mp.service_discount_percent DESC, cm.end_date DESC LIMIT 1",
            [$salonId, $customerId]
        );
    }

    public function recordUsage(int $salonId, int $membershipId, int $invoiceId, float $discountGiven, int $sessionsUsed = 0): void
    {
        if ($discountGiven <= 0 && $sessionsUsed <= 0) {
            return;
        }

        $cm = $this->db->fetch(
            "SELECT cm.*, mp.max_usage_limit FROM customer_memberships cm
             INNER JOIN membership_plans mp ON mp.id = cm.plan_id
             WHERE cm.id = ? AND cm.salon_id = ? FOR UPDATE",
            [$membershipId, $salonId]
        );

        if (!$cm || $cm['status'] !== 'active' || $cm['end_date'] < date('Y-m-d')) {
            throw new \RuntimeException('Membership is inactive or expired.');
        }

        if ($cm['max_usage_limit'] !== null && (int) $cm['usage_count'] >= (int) $cm['max_usage_limit']) {
            throw new \RuntimeException('Membership maximum usage limit has been reached.');
        }

        if ($sessionsUsed > 0 && (int) $cm['remaining_sessions'] < $sessionsUsed) {
            throw new \RuntimeException('Insufficient complimentary sessions remaining on membership.');
        }

        $newRemaining = max(0, (int) $cm['remaining_sessions'] - $sessionsUsed);
        $newUsage = (int) $cm['usage_count'] + 1;

        $this->db->execute(
            "UPDATE customer_memberships SET remaining_sessions = ?, usage_count = ? WHERE id = ?",
            [$newRemaining, $newUsage, $membershipId]
        );

        $this->db->execute(
            "INSERT INTO membership_usage (salon_id, customer_membership_id, invoice_id, sessions_used, discount_given)
             VALUES (?, ?, ?, ?, ?)",
            [$salonId, $membershipId, $invoiceId, $sessionsUsed, $discountGiven]
        );
    }

    public function recordLoyalty(
        int $salonId,
        int $customerId,
        string $type,
        int $pointsDelta,
        string $refType,
        int $refId,
        string $description
    ): void {
        if ($pointsDelta === 0) {
            return;
        }

        $cust = $this->db->fetch(
            "SELECT loyalty_points FROM customers WHERE id = ? AND salon_id = ? FOR UPDATE",
            [$customerId, $salonId]
        );
        if (!$cust) {
            return;
        }

        $current = (int) $cust['loyalty_points'];
        $next = $current + $pointsDelta;
        if ($next < 0) {
            throw new \RuntimeException('Insufficient loyalty points balance.');
        }

        // Prevent duplicate earn/redeem for the same reference
        $dup = $this->db->fetchColumn(
            "SELECT id FROM loyalty_transactions
             WHERE salon_id = ? AND customer_id = ? AND transaction_type = ? AND reference_type = ? AND reference_id = ?",
            [$salonId, $customerId, $type, $refType, $refId]
        );
        if ($dup) {
            return;
        }

        $this->db->execute("UPDATE customers SET loyalty_points = ? WHERE id = ?", [$next, $customerId]);
        $this->db->execute(
            "INSERT INTO loyalty_transactions (salon_id, customer_id, transaction_type, points, balance_after, reference_type, reference_id, description)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)",
            [$salonId, $customerId, $type, $pointsDelta, $next, $refType, $refId, $description]
        );
    }
}
