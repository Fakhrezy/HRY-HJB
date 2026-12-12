<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Notifications\ResellerRegistered;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Registrasi reseller (FR-27): status pending sampai disetujui admin, tidak langsung login. */
class ResellerRegistrationController extends Controller
{
    public function create(): View
    {
        return view('auth.register', ['reseller' => true]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = RegisteredUserController::validated($request, [
            'address' => ['required', 'string', 'max:1000'],
            'terms' => ['accepted'],
        ]);
        unset($data['terms']);

        $user = (new User($data))->forceFill(['role' => 'reseller', 'reseller_status' => 'pending']);
        $user->save();

        $user->notify(new ResellerRegistered($user));
        admin_notifiable()->notify(new ResellerRegistered($user, toAdmin: true));
        event(new Registered($user));

        return redirect()->route('reseller.register')->with('registered', true);
    }
}
