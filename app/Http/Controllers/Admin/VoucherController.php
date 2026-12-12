<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Voucher;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** FR-36: voucher (persen/nominal, minimal belanja, periode, kuota, sasaran). */
class VoucherController extends Controller
{
    public function index()
    {
        return view('admin.vouchers.index', ['vouchers' => Voucher::latest()->paginate(20)]);
    }

    public function create()
    {
        return view('admin.vouchers.form', ['voucher' => new Voucher(['type' => 'percent', 'audience' => 'all', 'is_active' => true])]);
    }

    public function store(Request $request)
    {
        Voucher::create($this->validated($request, new Voucher));

        return redirect()->route('admin.voucher.index')->with('status', 'Voucher ditambahkan.');
    }

    public function edit(Voucher $voucher)
    {
        return view('admin.vouchers.form', compact('voucher'));
    }

    public function update(Request $request, Voucher $voucher)
    {
        $voucher->update($this->validated($request, $voucher));

        return redirect()->route('admin.voucher.index')->with('status', 'Voucher disimpan.');
    }

    public function destroy(Voucher $voucher)
    {
        if ($voucher->used_count > 0) {
            return back()->withErrors(['voucher' => "Voucher {$voucher->code} sudah pernah dipakai. Nonaktifkan saja."]);
        }
        $voucher->delete();

        return back()->with('status', 'Voucher dihapus.');
    }

    private function validated(Request $request, Voucher $voucher): array
    {
        $request->merge(['code' => strtoupper(trim((string) $request->input('code')))]);
        $data = $request->validate([
            'code' => ['required', 'alpha_dash', 'max:50', Rule::unique('vouchers')->ignore($voucher)],
            'type' => ['required', Rule::in(['percent', 'fixed'])],
            'value' => ['required', 'integer', 'min:1', $request->input('type') === 'percent' ? 'max:100' : 'max:100000000'],
            'min_subtotal' => ['nullable', 'integer', 'min:0'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'quota' => ['nullable', 'integer', 'min:1'],
            'audience' => ['required', Rule::in(['all', 'retail', 'reseller'])],
        ]);

        return ['min_subtotal' => (int) ($data['min_subtotal'] ?? 0), 'is_active' => $request->boolean('is_active')] + $data;
    }
}
