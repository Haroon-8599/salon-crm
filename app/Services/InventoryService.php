<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

class InventoryService
{
    private Database $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /**
     * Atomically adjust product stock and record an immutable inventory_movements row.
     * Prevents negative inventory under concurrency using SELECT ... FOR UPDATE.
     */
    public function adjustStock(
        int $salonId,
        int $productId,
        float $quantityChange,
        string $movementType,
        ?string $referenceType = null,
        ?int $referenceId = null,
        ?string $notes = null,
        ?int $userId = null,
        ?float $unitCostOverride = null
    ): int {
        return $this->db->transaction(function (Database $db) use (
            $salonId, $productId, $quantityChange, $movementType,
            $referenceType, $referenceId, $notes, $userId, $unitCostOverride
        ) {
            $product = $db->fetch(
                "SELECT id, name, available_quantity, purchase_price FROM products WHERE id = ? AND salon_id = ? FOR UPDATE",
                [$productId, $salonId]
            );
            if (!$product) {
                throw new \RuntimeException("Product #{$productId} not found for this salon.");
            }

            $before = (float) $product['available_quantity'];
            $after = round($before + $quantityChange, 3);
            if ($after < 0) {
                throw new \RuntimeException("Insufficient stock for {$product['name']}. Available: {$before}, requested deduction: " . abs($quantityChange));
            }

            $db->execute("UPDATE products SET available_quantity = ? WHERE id = ? AND salon_id = ?", [$after, $productId, $salonId]);

            // FIFO deduction from active batches if outgoing
            $batchId = null;
            if ($quantityChange < 0) {
                $remainingToDeduct = abs($quantityChange);
                $batches = $db->fetchAll(
                    "SELECT id, quantity_remaining FROM inventory_batches
                     WHERE salon_id = ? AND product_id = ? AND quantity_remaining > 0
                     ORDER BY COALESCE(expiry_date, '2099-12-31') ASC, received_at ASC FOR UPDATE",
                    [$salonId, $productId]
                );
                foreach ($batches as $b) {
                    if ($remainingToDeduct <= 0) {
                        break;
                    }
                    $avail = (float) $b['quantity_remaining'];
                    $take = min($avail, $remainingToDeduct);
                    $db->execute("UPDATE inventory_batches SET quantity_remaining = ? WHERE id = ?", [$avail - $take, (int) $b['id']]);
                    if ($batchId === null) {
                        $batchId = (int) $b['id'];
                    }
                    $remainingToDeduct -= $take;
                }
            }

            $unitCost = $unitCostOverride ?? (float) $product['purchase_price'];
            $db->execute(
                "INSERT INTO inventory_movements (salon_id, product_id, batch_id, movement_type, quantity_change, quantity_before, quantity_after, unit_cost, reference_type, reference_id, notes, created_by)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
                [
                    $salonId,
                    $productId,
                    $batchId,
                    $movementType,
                    $quantityChange,
                    $before,
                    $after,
                    $unitCost,
                    $referenceType,
                    $referenceId,
                    $notes,
                    $userId,
                ]
            );

            return $db->lastInsertId();
        });
    }
}
