<?php

namespace App\Services;

use App\Models\Asset;
use App\Models\AssetAllocation;
use App\Models\InventoryItem;
use App\Models\PurchaseOrder;
use App\Models\StockAdjustment;
use App\Models\StockIssue;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/** Inventory: stock maths, goods received, issue/return, low-stock alerts. */
class InventoryService
{
    /** Receive a purchase order: stock increases, PO marked received. */
    public static function receivePurchaseOrder(PurchaseOrder $order, User $user, ?string $receivedDate = null): PurchaseOrder
    {
        if ($order->status === 'received') {
            throw new InvalidArgumentException('This purchase order has already been received.');
        }

        return DB::transaction(function () use ($order, $user, $receivedDate) {
            foreach ($order->items as $line) {
                $line->item->increment('stock_qty', (float) $line->quantity);
                $line->update(['received_qty' => $line->quantity]);
            }
            $order->goodsReceivedNotes()->create([
                'received_date' => $receivedDate ?: today()->toDateString(), 'received_by' => $user->id,
            ]);
            $order->update(['status' => 'received']);

            return $order->fresh();
        });
    }

    public static function adjust(InventoryItem $item, string $type, float $quantity, string $reason, User $user): StockAdjustment
    {
        if ($quantity <= 0) {
            throw new InvalidArgumentException('Quantity must be greater than zero.');
        }
        if ($type === 'decrease' && (float) $item->stock_qty < $quantity) {
            throw new InvalidArgumentException('Cannot decrease stock below zero.');
        }

        return DB::transaction(function () use ($item, $type, $quantity, $reason, $user) {
            $item->increment('stock_qty', $type === 'increase' ? $quantity : -$quantity);

            return StockAdjustment::create([
                'inventory_item_id' => $item->id, 'type' => $type, 'quantity' => $quantity,
                'reason' => $reason, 'adjusted_by' => $user->id,
            ]);
        });
    }

    public static function issue(InventoryItem $item, string $toType, ?string $toId, ?string $toName, float $quantity): StockIssue
    {
        if ($quantity <= 0 || (float) $item->stock_qty < $quantity) {
            throw new InvalidArgumentException('Insufficient stock to issue this quantity.');
        }

        return DB::transaction(function () use ($item, $toType, $toId, $toName, $quantity) {
            $item->decrement('stock_qty', $quantity);

            return StockIssue::create([
                'inventory_item_id' => $item->id, 'issued_to_type' => $toType, 'issued_to_id' => $toId,
                'issued_to_name' => $toName, 'quantity' => $quantity, 'issue_date' => today()->toDateString(), 'status' => 'issued',
            ]);
        });
    }

    public static function returnIssue(StockIssue $issue): StockIssue
    {
        if ($issue->status === 'returned') {
            throw new InvalidArgumentException('This issue has already been returned.');
        }

        return DB::transaction(function () use ($issue) {
            $issue->item->increment('stock_qty', (float) $issue->quantity);
            $issue->update(['status' => 'returned', 'return_date' => today()->toDateString()]);

            return $issue->fresh();
        });
    }

    /** Items at or below their reorder level. */
    public static function lowStock(string $schoolId)
    {
        return InventoryItem::where('school_id', $schoolId)
            ->whereColumn('stock_qty', '<=', 'reorder_level')->orderBy('name')->get();
    }

    public static function allocateAsset(Asset $asset, string $toType, ?string $toId, ?string $toName, User $user): AssetAllocation
    {
        if ($asset->status !== 'available') {
            throw new InvalidArgumentException('This asset is not available for allocation.');
        }

        return DB::transaction(function () use ($asset, $toType, $toId, $toName) {
            $asset->update(['status' => 'allocated']);
            return AssetAllocation::create([
                'asset_id' => $asset->id, 'allocated_to_type' => $toType, 'allocated_to_id' => $toId,
                'allocated_to_name' => $toName, 'allocated_date' => today()->toDateString(), 'status' => 'allocated',
            ]);
        });
    }

    public static function returnAsset(AssetAllocation $allocation): AssetAllocation
    {
        return DB::transaction(function () use ($allocation) {
            $allocation->update(['status' => 'returned', 'returned_date' => today()->toDateString()]);
            $allocation->asset->update(['status' => 'available']);

            return $allocation->fresh();
        });
    }
}
