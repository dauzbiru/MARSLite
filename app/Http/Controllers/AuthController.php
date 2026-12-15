<?php

namespace App\Http\Controllers;

use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function showLogin()
    {
        if (Auth::check()) {
            return redirect()->route('monitoring.select-gerai');
        }

        return view('auth.login');
    }

    public function login(LoginRequest $request)
    {
        $username = mb_strtolower(trim((string) $request->username));
        $user = User::whereRaw('LOWER(username) = ?', [$username])->first();

        if (! $user || ! Hash::check($request->password, $user->password)) {
            return back()->withErrors(['username' => 'Username atau password salah.'])->withInput($request->only('username'));
        }

        if (! $user->isActive()) {
            return back()->withErrors(['username' => 'Akun ini telah dinonaktifkan.'])->withInput($request->only('username'));
        }

        if (! $user->canAccessMarsLite()) {
            return back()->withErrors(['username' => 'Akses ditolak: hanya Super Admin, Admin, dan Guest yang dapat menggunakan MARSLite.'])->withInput($request->only('username'));
        }

        if (Hash::needsRehash($user->password)) {
            $user->update(['password' => Hash::make($request->password)]);
        }

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('monitoring.select-gerai');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
