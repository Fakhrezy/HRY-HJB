<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Support\Phone;
use Illuminate\Http\Request;

/** FR-37: teks announcement bar, nomor WA admin, ambang stok menipis. */
class SettingController extends Controller
{
    public function edit()
    {
        return view('admin.settings');
    }

    public function update(Request $request)
    {
        $request->merge(['admin_whatsapp' => Phone::clean($request->input('admin_whatsapp'))]);
        $data = $request->validate([
            'announcement' => ['nullable', 'string', 'max:150'],
            'admin_whatsapp' => ['nullable', Phone::RULE],
            'low_stock_threshold' => ['required', 'integer', 'min:1', 'max:1000'],
        ], ['admin_whatsapp.regex' => 'Nomor WA tidak valid. Contoh: 081234567890.']);
        $data['admin_whatsapp'] = $data['admin_whatsapp'] ? Phone::normalize($data['admin_whatsapp']) : null;

        foreach ($data as $key => $value) {
            Setting::updateOrCreate(['key' => $key], ['value' => $value]);
        }

        return back()->with('status', 'Pengaturan disimpan.');
    }
}
