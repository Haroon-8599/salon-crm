<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

class CommissionService
{
    private Database $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    public function recordForInvoiceItem(int $salonId, int $invoiceId, array $item): void
    {
        $staffId = (int) ($item['staff_id'] ?? 0);
        if ($staffId <= 0) {
            return;
        }

        $itemType = $item['item_type'];
        if (!in_array($itemType, ['service', 'product'], true)) {
            return;
        }

        $serviceId = !empty($item['service_id']) ? (int) $item['service_id'] : null;
        $productId = !empty($item['product_id']) ? (int) $item['product_id'] : null;

        // 1. Specific staff + item rule
        $rule = $this->db->fetch(
            "SELECT * FROM commission_rules
             WHERE salon_id = ? AND is_active = 1 AND item_type = ?
               AND (staff_id = ? OR staff_id IS NULL)
               AND ((? IS NOT NULL AND service_id = ?) OR (? IS NOT NULL AND product_id = ?) OR (service_id IS NULL AND product_id IS NULL))
             ORDER BY (staff_id IS NOT NULL) DESC, (service_id IS NOT NULL OR product_id IS NOT NULL) DESC
             LIMIT 1",
            [$salonId, $itemType, $staffId, $serviceId, $serviceId, $productId, $productId]
        );

        $ruleType = 'percentage';
        $ruleRate = 0.0;
        $applyAfterDiscount = true;

        if ($rule) {
            $ruleType = $rule['rule_type'];
            $ruleRate = (float) $rule['rule_value'];
            $applyAfterDiscount = (bool) $rule['apply_after_discount'];
        } elseif ($itemType === 'service' && $serviceId) {
            $srv = $this->db->fetch("SELECT commission_type, commission_value FROM services WHERE id = ? AND salon_id = ?", [$serviceId, $salonId]);
            if ($srv && $srv['commission_type'] !== 'default') {
                $ruleType = $srv['commission_type'];
                $ruleRate = (float) $srv['commission_value'];
            }
        }

        if ($ruleRate <= 0) {
            $staff = $this->db->fetch("SELECT default_commission_type, default_commission_rate FROM staff WHERE id = ? AND salon_id = ?", [$staffId, $salonId]);
            if ($staff) {
                $ruleType = $staff['default_commission_type'];
                $ruleRate = $itemType === 'product'
                    ? min(10.0, (float) $staff['default_commission_rate'])
                    : (float) $staff['default_commission_rate'];
            }
        }

        if ($ruleRate <= 0) {
            return;
        }

        $grossLine = (float) $item['unit_price'] * (float) $item['quantity'];
        $baseAmount = $applyAfterDiscount ? max(0.0, $grossLine - (float) ($item['discount_amount'] ?? 0)) : $grossLine;

        $commission = $ruleType === 'fixed'
            ? round($ruleRate * (float) $item['quantity'], 2)
            : round(($baseAmount * $ruleRate) / 100, 2);

        $this->db->execute(
            "INSERT IGNORE INTO commission_transactions (salon_id, staff_id, invoice_id, invoice_item_id, rule_type, rule_rate, base_amount, commission_amount, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending')",
            [$salonId, $staffId, $invoiceId, (int) $item['id'], $ruleType, $ruleRate, $baseAmount, $commission]
        );
    }

    public function reverseForInvoice(int $salonId, int $invoiceId): void
    {
        $this->db->execute(
            "UPDATE commission_transactions SET status = 'reversed'
             WHERE salon_id = ? AND invoice_id = ? AND status IN ('pending','approved')",
            [$salonId, $invoiceId]
        );
    }
}
