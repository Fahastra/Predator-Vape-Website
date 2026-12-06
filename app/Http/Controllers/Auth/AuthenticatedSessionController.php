<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class AuthenticatedSessionController extends Controller
{
    public function create(): Response
    {
        return Inertia::render('Auth/Login');
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();
        $request->session()->regenerate();

        $user = $request->user();
        if ($user) {
            $user->disableLogging();
            $user->forceFill(['last_login_at' => now()])->save();
            $user->enableLogging();

            activity('auth')
                ->causedBy($user)
                ->performedOn($user)
                ->event('login')
                ->log("Pengguna {$user->name} berhasil login");

            if ($user->can('dashboard.view')) {
                return redirect()->intended(route('dashboard'));
            }
        }

        return redirect()->intended(route('catalog.index'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user) {
            activity('auth')
                ->causedBy($user)
                ->performedOn($user)
                ->event('logout')
                ->log("Pengguna {$user->name} logout");
        }

        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('catalog.index');
    }
}
