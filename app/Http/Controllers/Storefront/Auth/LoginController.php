<?php

namespace App\Http\Controllers\Storefront\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Storefront\LoginRequest;
use App\Services\Commerce\CartManager;
use App\Services\Storefront\WishlistStore;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function create(): View
    {
        return view('storefront.auth.login');
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        $credentials = $request->only('email', 'password');

        if (! Auth::guard('web')->attempt($credentials, $request->boolean('remember'))) {
            return back()->withErrors([
                'email' => 'These credentials do not match our records.',
            ])->onlyInput('email');
        }

        $user = $request->user();

        if ($user && ! $user->isActive()) {
            Auth::guard('web')->logout();

            return back()->withErrors([
                'email' => 'Your account is inactive. Please contact support.',
            ])->onlyInput('email');
        }

        $guestCartToken = $request->session()->get(CartManager::SESSION_TOKEN_KEY);
        $request->session()->regenerate();

        if (is_string($guestCartToken) && $guestCartToken !== '') {
            $request->session()->put(CartManager::SESSION_TOKEN_KEY, $guestCartToken);
        }

        if ($user) {
            app(CartManager::class)->mergeGuestCartIntoUser($user, is_string($guestCartToken) ? $guestCartToken : null);
            app(WishlistStore::class)->mergeGuestIntoUser($user);
        }

        return redirect()->intended(route('account.dashboard'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }
}
