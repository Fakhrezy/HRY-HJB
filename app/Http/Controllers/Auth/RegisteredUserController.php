<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Phone;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules;
use Illuminate\View\View;

/** Registrasi pelanggan eceran (FR-40). Akun opsional; role default customer dan langsung aktif. */
class RegisteredUserController extends Controller
{
    public function create(): View
    {
        return view('auth.register', ['reseller' => false]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = User::create(self::validated($request));

        event(new Registered($user));

        Auth::login($user);

        return redirect()->route('home')->with('status', 'Akun berhasil dibuat. Selamat berbelanja!');
    }

    /** Validasi bersama pelanggan & reseller; nomor HP dikembalikan dalam format 62xxx. */
    public static function validated(Request $request, array $extraRules = []): array
    {
        $request->merge(['email' => strtolower(trim((string) $request->email)), 'phone' => Phone::clean($request->phone)]);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:'.User::class],
            'phone' => ['required', Phone::RULE],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ] + $extraRules);

        return ['phone' => Phone::normalize($data['phone'])] + $data;
    }
}
