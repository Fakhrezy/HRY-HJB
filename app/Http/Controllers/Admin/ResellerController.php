<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ResellerLevel;
use App\Models\User;
use App\Notifications\ResellerApproved;
use App\Notifications\ResellerRejected;
use Illuminate\Http\Request;

/** FR-34: tab pending/disetujui/ditolak; setujui (pilih level), tolak, ubah level. */
class ResellerController extends Controller
{
    public function index(Request $request)
    {
        $status = in_array($request->query('status'), ['approved', 'rejected'], true) ? $request->query('status') : 'pending';
        $resellers = User::where('role', 'reseller')->where('reseller_status', $status)->with('resellerLevel')
            ->when($request->query('q'), fn ($q, $s) => $q->where(fn ($w) => $w->where('name', 'like', "%{$s}%")->orWhere('email', 'like', "%{$s}%")->orWhere('phone', 'like', "%{$s}%")))
            ->latest()->paginate(20);
        $counts = User::where('role', 'reseller')->selectRaw('reseller_status, count(*) as total')->groupBy('reseller_status')->pluck('total', 'reseller_status');

        return view('admin.resellers.index', compact('resellers', 'status', 'counts') + ['levels' => ResellerLevel::orderBy('sort')->get()]);
    }

    /** Setujui pendaftar, atau ubah level reseller yang sudah disetujui. */
    public function approve(Request $request, User $reseller)
    {
        abort_unless($reseller->role === 'reseller', 404);
        $data = $request->validate(['reseller_level_id' => ['required', 'exists:reseller_levels,id']], ['reseller_level_id.required' => 'Pilih level reseller.']);
        $wasApproved = $reseller->reseller_status === 'approved';

        $reseller->forceFill([
            'reseller_status' => 'approved',
            'reseller_level_id' => $data['reseller_level_id'],
            'approved_at' => $reseller->approved_at ?? now(),
        ])->save();

        if ($wasApproved) {
            return back()->with('status', "Level {$reseller->name} diubah menjadi {$reseller->resellerLevel->name}.");
        }
        $reseller->notify(new ResellerApproved($reseller));

        return back()->with('status', "{$reseller->name} disetujui sebagai reseller {$reseller->resellerLevel->name}.");
    }

    public function reject(Request $request, User $reseller)
    {
        abort_unless($reseller->role === 'reseller' && $reseller->reseller_status !== 'rejected', 404);
        $data = $request->validate(['reason' => ['nullable', 'string', 'max:255']]);

        $reseller->forceFill(['reseller_status' => 'rejected'])->save();
        $reseller->notify(new ResellerRejected($reseller, $data['reason'] ?? null));

        return back()->with('status', "Pendaftaran {$reseller->name} ditolak.");
    }
}
