<?php

namespace App\Http\Controllers\Admin\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\LoginRequest;
use App\Services\Admin\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function create(): View
    {
        return view('admin.auth.login');
    }

    public function store(LoginRequest $request, ActivityLogger $logger): RedirectResponse
    {
        $credentials = $request->only('email', 'password');

        if (! Auth::guard('admin')->attempt($credentials, $request->boolean('remember'))) {
            return back()->withErrors([
                'email' => 'These credentials do not match our records.',
            ])->onlyInput('email');
        }

        $admin = Auth::guard('admin')->user();

        if ($admin && ! $admin->isActive()) {
            Auth::guard('admin')->logout();

            return back()->withErrors([
                'email' => 'This admin account is inactive.',
            ])->onlyInput('email');
        }

        $admin?->forceFill(['last_login_at' => now()])->save();
        $request->session()->regenerate();

        if ($admin) {
            $logger->log('login', 'auth', $admin, [], $admin, $request);
        }

        return redirect()->intended(route('admin.dashboard'));
    }

    public function destroy(Request $request, ActivityLogger $logger): RedirectResponse
    {
        $admin = Auth::guard('admin')->user();

        if ($admin) {
            $logger->log('logout', 'auth', $admin, [], $admin, $request);
        }

        Auth::guard('admin')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login');
    }
}
