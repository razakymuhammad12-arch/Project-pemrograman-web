<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Hash;

class RegisteredUserController extends Controller
{
    public function store(RegisterRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $user = new User();

        $user->forceFill([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'user_type' => $validated['user_type'],
            'role' => 'user',
            'password' => Hash::make($validated['password']),
        ]);

        $user->save();

        return redirect('/login')->with(
            'success',
            'Pendaftaran berhasil. Silakan masuk setelah akun Anda siap digunakan.'
        );
    }
}
