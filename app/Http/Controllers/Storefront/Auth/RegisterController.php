<?php

namespace App\Http\Controllers\Storefront\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Storefront\RegisterRequest;
use App\Models\User;
use App\Services\Commerce\CartManager;
use App\Services\Storefront\WishlistStore;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class RegisterController extends Controller
{
    public function create(): View
    {
        return view('storefront.auth.register');
    }

    public function store(RegisterRequest $request): RedirectResponse
    {
        $user = User::query()->create([
            'name' => $request->string('name'),
            'email' => $request->string('email'),
            'phone' => $request->input('phone'),
            'password' => $request->string('password'),
            'status' => 'active',
        ]);

        event(new Registered($user));
        Auth::guard('web')->login($user);

        $guestCartToken = $request->session()->get(CartManager::SESSION_TOKEN_KEY);
        app(CartManager::class)->mergeGuestCartIntoUser($user, is_string($guestCartToken) ? $guestCartToken : null);
        app(WishlistStore::class)->mergeGuestIntoUser($user);

        return redirect()->route('verification.notice');
    }
}
