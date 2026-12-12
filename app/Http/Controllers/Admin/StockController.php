<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\InsufficientStock;
use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\StockMovement;
use App\Support\Stock;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Stok (FR-45, FR-46): semua perubahan lewat Stock::move(), satu transaksi per form. */
class StockController extends Controller
{
    public function index(Request $request)
    {
        $threshold = (int) setting('low_stock_threshold', 5);
        $variants = ProductVariant::query()->join('products', 'products.id', '=', 'product_variants.product_id')
            ->select('product_variants.*')->with('product.brand')
            ->when($request->query('q'), fn ($q, $s) => $q->where('products.name', 'like', '%'.$s.'%'))
            ->when($request->query('brand'), fn ($q, $id) => $q->where('products.brand_id', $id))
            ->when($request->query('kategori'), fn ($q, $id) => $q->where(fn ($w) => $w->where('products.category_id', $id)
                ->orWhereIn('products.category_id', Category::where('parent_id', $id)->select('id'))))
            ->when($request->boolean('menipis'), fn ($q) => $q->where('product_variants.stock', '<', $threshold))
            ->orderBy('products.name')->orderBy('product_variants.color')->orderBy('product_variants.size')
            ->paginate(50);

        return view('admin.stock.index', compact('variants', 'threshold') + [
            'brands' => Brand::orderBy('name')->get(),
            'categories' => Category::with('children')->whereNull('parent_id')->orderBy('sort')->get(),
        ]);
    }

    public function history(Request $request)
    {
        $movements = StockMovement::with('variant.product', 'user')
            ->when($request->query('varian'), fn ($q, $id) => $q->where('product_variant_id', $id))
            ->when($request->query('alasan'), fn ($q, $r) => $q->where('reason', $r))
            ->when($request->query('dari'), fn ($q, $d) => $q->whereDate('created_at', '>=', $d))
            ->when($request->query('sampai'), fn ($q, $d) => $q->whereDate('created_at', '<=', $d))
            ->latest('id')->paginate(50);

        return view('admin.stock.history', ['movements' => $movements, 'variant' => ProductVariant::with('product')->find($request->query('varian'))]);
    }

    /** FR-48: barang keluar per kanal dalam periode. Website = sale_web dikurangi stok yang dilepas order batal/kedaluwarsa. */
    public function recap(Request $request)
    {
        $from = Carbon::parse($request->query('dari') ?: today()->startOfMonth())->startOfDay();
        $to = Carbon::parse($request->query('sampai') ?: today())->endOfDay();
        $sums = StockMovement::whereBetween('created_at', [$from, $to])
            ->whereIn('reason', ['sale_web', 'order_released', ...Stock::OUT])
            ->selectRaw('reason, sum(qty) as total')->groupBy('reason')->pluck('total', 'reason');

        $rows = ['Website (bersih)' => -(int) ($sums['sale_web'] ?? 0) - (int) ($sums['order_released'] ?? 0)];
        foreach (Stock::OUT as $reason) {
            $rows[Stock::LABELS[$reason]] = -(int) ($sums[$reason] ?? 0);
        }

        return view('admin.stock.recap', compact('rows', 'from', 'to'));
    }

    public function createMove(string $direction)
    {
        return view('admin.stock.move', ['direction' => $direction, 'reasons' => $direction === 'masuk' ? Stock::IN : Stock::OUT, 'products' => $this->products()]);
    }

    public function storeMove(Request $request, string $direction)
    {
        $data = $request->validate([
            'reason' => ['required', Rule::in($direction === 'masuk' ? Stock::IN : Stock::OUT)],
            'note' => ['nullable', 'string', 'max:255'],
            'rows' => ['required', 'array', 'min:1'],
            'rows.*.variant_id' => ['required', 'integer', 'exists:product_variants,id'],
            'rows.*.qty' => ['required', 'integer', 'min:1', 'max:100000'],
        ], ['rows.*.variant_id.required' => 'Pilih varian di setiap baris.', 'rows.*.qty.min' => 'Jumlah minimal 1.']);

        $sign = $direction === 'masuk' ? 1 : -1;
        $batch = (string) Str::uuid();
        try {
            DB::transaction(function () use ($data, $sign, $batch, $request) {
                foreach ($data['rows'] as $row) {
                    Stock::move(ProductVariant::findOrFail($row['variant_id']), $sign * (int) $row['qty'], $data['reason'], note: $data['note'] ?? null, user: $request->user(), batch: $batch);
                }
            });
        } catch (InsufficientStock $e) {
            $v = $e->variant->load('product');

            return back()->withInput()->withErrors(['rows' => "Stok {$v->product->name} {$v->color}/{$v->size} tidak cukup (tersisa {$e->available}). Tidak ada yang dicatat."]);
        }

        $count = count($data['rows']);

        return redirect()->route('admin.stock.history')->with('status', ($direction === 'masuk' ? 'Barang masuk' : 'Barang keluar')." dicatat ({$count} baris).");
    }

    public function createOpname(Request $request)
    {
        $products = Product::with(['variants' => fn ($q) => $q->orderBy('color')->orderBy('size')])
            ->when($request->query('q'), fn ($q, $s) => $q->where('name', 'like', '%'.$s.'%'))
            ->when($request->query('brand'), fn ($q, $id) => $q->where('brand_id', $id))
            ->orderBy('name')->paginate(20);

        return view('admin.stock.opname', ['products' => $products, 'brands' => Brand::orderBy('name')->get()]);
    }

    /** Hanya baris yang diisi diproses; selisih (stok fisik − sistem) dicatat sebagai 'opname'. */
    public function storeOpname(Request $request)
    {
        $data = $request->validate([
            'count' => ['required', 'array'],
            'count.*' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);
        $counts = collect($data['count'])->reject(fn ($n) => $n === null || $n === '');
        if ($counts->isEmpty()) {
            return back()->withErrors(['count' => 'Isi stok fisik minimal satu varian.']);
        }

        $batch = (string) Str::uuid();
        $changed = DB::transaction(function () use ($counts, $data, $request, $batch) {
            $changed = 0;
            foreach (ProductVariant::whereIn('id', $counts->keys())->get() as $v) {
                if ((int) $counts[$v->id] !== $v->stock) {
                    Stock::move($v, (int) $counts[$v->id] - $v->stock, 'opname', note: $data['note'] ?? null, user: $request->user(), batch: $batch);
                    $changed++;
                }
            }

            return $changed;
        });

        return back()->with('status', "Stock opname disimpan: {$changed} varian berubah, ".($counts->count() - $changed).' sesuai.');
    }

    private function products()
    {
        // ponytail: semua varian dalam satu <select>; ganti ke pencarian AJAX jika varian > ±2000.
        return Product::with(['variants' => fn ($q) => $q->orderBy('color')->orderBy('size')])->orderBy('name')->get();
    }
}
