<?php

namespace App\Http\Controllers\Admin;

use App\Models\ProductVariant;
use App\Models\StockMovement;
use App\Services\InventoryService;
use Illuminate\Http\Request;

class InventoryController
{
    public function __construct(protected InventoryService $inventory) {}

    public function index(Request $request)
    {
        $query = ProductVariant::with(['product', 'color', 'size']);

        if ($term = $request->input('q')) {
            $query->where(function ($q) use ($term) {
                $q->where('sku', 'like', "%{$term}%")
                    ->orWhereHas('product', fn ($p) => $p->where('name', 'like', "%{$term}%"));
            });
        }

        if ($request->boolean('low_stock')) {
            $query->whereColumn('stock', '<=', 'low_stock_threshold');
        }

        if ($request->boolean('out_of_stock')) {
            $query->where('stock', 0);
        }

        return view('admin.inventory.index', [
            'variants' => $query->orderBy('stock')->paginate(30)->withQueryString(),
            'totals' => [
                'units' => (int) ProductVariant::sum('stock'),
                'skus' => ProductVariant::count(),
                'out' => ProductVariant::where('stock', 0)->count(),
                'low' => ProductVariant::whereColumn('stock', '<=', 'low_stock_threshold')->where('stock', '>', 0)->count(),
            ],
        ]);
    }

    public function update(Request $request, ProductVariant $variant)
    {
        $data = $request->validate([
            'stock' => ['required', 'integer', 'min:0', 'max:1000000'],
            'note' => ['nullable', 'string', 'max:150'],
        ]);

        $this->inventory->adjust($variant, $data['stock'], 'adjustment', $data['note'] ?? null);

        return back()->with('success', __('admin.stock_updated', ['sku' => $variant->sku]));
    }

    public function import(Request $request)
    {
        $request->validate(['file' => ['required', 'file', 'mimes:csv,txt', 'max:4096']]);

        $result = $this->inventory->importCsv($request->file('file')->getRealPath());

        return back()->with('success', __('admin.stock_imported', ['count' => $result['updated']]))
            ->with('import_skipped', $result['skipped']);
    }

    public function export()
    {
        $path = $this->inventory->exportCsv();

        return response()->download($path, 'stock-'.now()->format('Y-m-d').'.csv')->deleteFileAfterSend();
    }

    public function movements()
    {
        return view('admin.inventory.movements', [
            'movements' => StockMovement::with(['variant.product', 'user', 'order'])
                ->latest()
                ->paginate(40),
        ]);
    }
}
