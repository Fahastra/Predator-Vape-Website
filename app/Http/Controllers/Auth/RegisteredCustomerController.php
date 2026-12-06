<?php

namespace App\Http\Controllers\Auth;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterCustomerRequest;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class RegisteredCustomerController extends Controller
{
    public function create(): Response
    {
        return Inertia::render('Auth/Register');
    }

    public function store(RegisterCustomerRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $user = DB::transaction(function () use ($data): User {
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'],
                'password' => $data['password'],
                'is_active' => true,
            ]);

            $user->assignRole(UserRole::Customer->value);

            $nextSeq = (int) (Customer::withTrashed()->max('id') ?? 0) + 1;

            Customer::create([
                'user_id' => $user->id,
                'code' => sprintf('CUST-%04d', $nextSeq),
                'name' => $data['name'],
                'phone' => $data['phone'],
                'email' => $data['email'],
                'address' => $data['address'] ?? null,
                'is_active' => true,
            ]);

            return $user;
        });

        Auth::login($user);

        return redirect()->route('catalog.index')
            ->with('success', 'Akun pelanggan berhasil dibuat. Selamat datang di Predator Vape Store!');
    }
}
