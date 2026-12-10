<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $cred = $request->validate(['email' => 'required|email', 'password' => 'required']);

        $ok = Auth::attempt($cred + ['status' => 'active'], $request->boolean('remember'));

        DB::table('login_histories')->insert([
            'user_id'    => Auth::id(),
            'email'      => $cred['email'],
            'ip_address' => $request->ip(),
            'successful' => $ok,
            'logged_at'  => now(),
        ]);

        if (! $ok) {
            return back()->withInput($request->only('email'))->withErrors(['email' => 'Invalid credentials or inactive account.']);
        }

        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
