<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ResellerLevel;
use App\Models\User;
use Illuminate\Http\Request;

/** FR-36: level reseller (nama + diskon dari harga eceran). */
class ResellerLevelController extends Controller
{
    public function index()
    {
        $levels = ResellerLevel::orderBy('sort')->get();
        $used = User::whereNotNull('reseller_level_id')->selectRaw('reseller_level_id, count(*) as total')->groupBy('reseller_level_id')->pluck('total', 'reseller_level_id');

        return view('admin.levels.index', compact('levels', 'used'));
    }

    public function create()
    {
        return view('admin.levels.form', ['level' => new ResellerLevel]);
    }

    public function store(Request $request)
    {
        ResellerLevel::create($this->validated($request));

        return redirect()->route('admin.level-reseller.index')->with('status', 'Level ditambahkan.');
    }

    public function edit(ResellerLevel $level_reseller)
    {
        return view('admin.levels.form', ['level' => $level_reseller]);
    }

    public function update(Request $request, ResellerLevel $level_reseller)
    {
        $level_reseller->update($this->validated($request));

        return redirect()->route('admin.level-reseller.index')->with('status', 'Level disimpan. Harga grosir reseller di level ini langsung ikut berubah.');
    }

    public function destroy(ResellerLevel $level_reseller)
    {
        if (User::where('reseller_level_id', $level_reseller->id)->exists()) {
            return back()->withErrors(['level' => "Level {$level_reseller->name} masih dipakai reseller. Pindahkan dulu reseller-nya."]);
        }
        $level_reseller->delete();

        return back()->with('status', 'Level dihapus.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:50'],
            'discount_percent' => ['required', 'numeric', 'min:0', 'max:90'],
            'sort' => ['nullable', 'integer', 'min:0'],
        ]) + ['sort' => 0];
    }
}
