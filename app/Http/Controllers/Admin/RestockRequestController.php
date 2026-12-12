<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\RestockRequest;

/** FR-47: varian paling banyak diminta (permintaan aktif), dasar pengadaan. */
class RestockRequestController extends Controller
{
    public function __invoke()
    {
        $requests = RestockRequest::whereNull('notified_at')
            ->selectRaw('product_variant_id, count(*) as total, min(created_at) as first_at')
            ->groupBy('product_variant_id')->orderByDesc('total')->orderBy('first_at')
            ->with('variant.product')->paginate(50);

        return view('admin.restock-requests', compact('requests'));
    }
}
