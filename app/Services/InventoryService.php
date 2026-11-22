<?php

namespace App\Services;

use App\Models\Order;
use App\Models\ProductVariant;
use App\Models\RestockAlert;
use App\Models\StockMovement;
use Illuminate\Support\Facades\DB;

class InventoryService
{
    /** Set an absolute stock level and log the delta. */
    public function adjust(ProductVariant $variant, int $newStock, string $reason = 'adjustment', ?string $note = null, ?int $orderId = null): void
    {
        $newStock = max(0, $newStock);
        $delta = $newStock - $variant->stock;

        if ($delta === 0) {
            return;
        }

        DB::transaction(function () use ($variant, $newStock, $delta, $reason, $note, $orderId) {
            $variant->update(['stock' => $newStock]);

            StockMovement::create([
                'product_variant_id' => $variant->id,
                'change' => $delta,
                'reason' => $reason,
                'note' => $note,
                'user_id' => auth()->id(),
                'order_id' => $orderId,
            ]);
        });

        if ($newStock > 0) {
            $this->notifyRestockWaiters($variant);
        }
    }

    public function decrement(ProductVariant $variant, int $quantity, string $reason = 'sale', ?int $orderId = null): void
    {
        $this->adjust($variant, $variant->stock - $quantity, $reason, null, $orderId);
    }

    /** Return every item of an order to stock, exactly once. */
    public function restoreForOrder(Order $order): void
    {
        foreach ($order->items as $item) {
            if (! $item->product_variant_id) {
                continue;
            }

            $variant = ProductVariant::find($item->product_variant_id);

            if (! $variant) {
                continue;
            }

            $this->adjust(
                $variant,
                $variant->stock + $item->quantity,
                $order->status === 'returned' ? 'return' : 'cancellation',
                __('inventory.returned_for_order', ['number' => $order->number]),
                $order->id,
            );
        }
    }

    public function notifyRestockWaiters(ProductVariant $variant): void
    {
        RestockAlert::where('product_variant_id', $variant->id)
            ->whereNull('notified_at')
            ->get()
            ->each(function (RestockAlert $alert) use ($variant) {
                try {
                    \Illuminate\Support\Facades\Mail::raw(
                        __('inventory.back_in_stock_body', [
                            'product' => $variant->product->name,
                            'variant' => $variant->label,
                        ]),
                        fn ($message) => $message->to($alert->email)
                            ->subject(__('inventory.back_in_stock_subject', ['product' => $variant->product->name]))
                    );
                } catch (\Throwable $e) {
                    report($e);
                }

                $alert->update(['notified_at' => now()]);
            });
    }

    /** @return array{updated: int, skipped: array<int, string>} */
    public function importCsv(string $path): array
    {
        $handle = fopen($path, 'r');
        $updated = 0;
        $skipped = [];

        if (! $handle) {
            return ['updated' => 0, 'skipped' => [__('inventory.import_unreadable')]];
        }

        $header = fgetcsv($handle);
        $header = array_map(fn ($h) => strtolower(trim((string) $h)), $header ?: []);
        $skuIndex = array_search('sku', $header, true);
        $stockIndex = array_search('stock', $header, true);

        if ($skuIndex === false || $stockIndex === false) {
            fclose($handle);

            return ['updated' => 0, 'skipped' => [__('inventory.import_header')]];
        }

        while (($row = fgetcsv($handle)) !== false) {
            $sku = trim((string) ($row[$skuIndex] ?? ''));
            $stock = (int) ($row[$stockIndex] ?? -1);

            if ($sku === '' || $stock < 0) {
                $skipped[] = $sku ?: __('inventory.import_row', ['row' => $updated + count($skipped) + 2]);

                continue;
            }

            $variant = ProductVariant::where('sku', $sku)->first();

            if (! $variant) {
                $skipped[] = $sku;

                continue;
            }

            $this->adjust($variant, $stock, 'import', __('inventory.imported_from_csv'));
            $updated++;
        }

        fclose($handle);

        return ['updated' => $updated, 'skipped' => $skipped];
    }

    public function exportCsv(): string
    {
        $path = tempnam(sys_get_temp_dir(), 'stock').'.csv';
        $handle = fopen($path, 'w');

        fputcsv($handle, ['sku', 'product', 'variant', 'stock', 'low_stock_threshold']);

        ProductVariant::with(['product', 'color', 'size'])
            ->chunk(500, function ($variants) use ($handle) {
                foreach ($variants as $variant) {
                    fputcsv($handle, [
                        $variant->sku,
                        $variant->product?->name,
                        $variant->label,
                        $variant->stock,
                        $variant->low_stock_threshold,
                    ]);
                }
            });

        fclose($handle);

        return $path;
    }

    public function lowStock()
    {
        return ProductVariant::with(['product', 'color', 'size'])
            ->whereColumn('stock', '<=', 'low_stock_threshold')
            ->orderBy('stock')
            ->limit(20)
            ->get();
    }
}
