<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Admin\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CustomerController extends Controller
{
    public function index(Request $request): View
    {
        $term = $request->string('q')->trim()->toString();

        $customers = User::query()
            ->withCount(['orders', 'reviews'])
            ->when($term !== '', function ($query) use ($term): void {
                $like = '%'.$term.'%';
                $query->where(function ($inner) use ($like): void {
                    $inner->where('name', 'like', $like)
                        ->orWhere('email', 'like', $like)
                        ->orWhere('phone', 'like', $like);
                });
            })
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->string('status')->toString()))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.customers.index', compact('customers'));
    }

    public function show(User $customer): View
    {
        $customer->load([
            'addresses',
            'orders' => fn ($query) => $query->latest('id')->limit(20),
            'reviews' => fn ($query) => $query->latest('id')->limit(10),
        ]);

        return view('admin.customers.show', compact('customer'));
    }

    public function update(Request $request, User $customer, ActivityLogger $logger): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', 'in:active,blocked'],
        ]);

        $customer->update(['status' => $data['status']]);
        $logger->log('updated', 'customers', $customer, ['status' => $data['status']]);

        return redirect()
            ->route('admin.customers.show', $customer)
            ->with('status', 'Customer status updated.');
    }
};
