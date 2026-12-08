<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateProfileRequest;
use App\Services\Admin\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(): View
    {
        return view('admin.profile.edit', [
            'admin' => auth('admin')->user(),
        ]);
    }

    public function update(UpdateProfileRequest $request, ActivityLogger $logger): RedirectResponse
    {
        $admin = $request->user('admin');
        $data = $request->safe()->only(['name', 'email']);

        if ($request->filled('password')) {
            $data['password'] = $request->validated('password');
        }

        $admin->fill($data)->save();

        $logger->log('updated', 'profile', $admin, [
            'fields' => array_keys($data),
        ]);

        return redirect()
            ->route('admin.profile.edit')
            ->with('status', 'Profile saved.');
    }
}
