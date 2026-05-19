<?php

namespace App\Http\Controllers\SuperAdmin\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;

class LoginController extends Controller
{
    public function showLoginForm()
    {
        return view('superadmin.auth.login');
    }

    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        if (Auth::guard('superadmin')->attempt($request->only('email', 'password'))) {
            $superadmin = Auth::guard('superadmin')->user();
            $superadmin->update([
                'last_login_at' => now(),
                'latitude' => $request->latitude,
                'longitude' => $request->longitude,
            ]);
            return redirect()->route('admin.dashboard.index');

        }

        return back()->withErrors(['email' => 'Invalid credentials']);
    }

    public function logout(Request $request)
    {
        $superadmin = Auth::guard('superadmin')->user();
        $superadmin?->update(['last_logout_at' => now()]);

        Auth::guard('superadmin')->logout();
        Session::invalidate();
        Session::regenerateToken();

        return redirect()->route('superadmin.login');
    }
}
