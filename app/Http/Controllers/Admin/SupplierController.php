<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreSupplierRequest;
use App\Http\Requests\Admin\UpdateSupplierRequest;
use App\Models\Supplier;
use App\Services\Admin\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SupplierController extends Controller
{
    public function index(Request $request): View
    {
        $suppliers = Supplier::query()
            ->withCount('purchases')
            ->when($request->string('q')->trim()->isNotEmpty(), function ($query) use ($request): void {
                $term = '%'.$request->string('q')->trim()->toString().'%';
                $query->where(function ($inner) use ($term): void {
                    $inner->where('name', 'like', $term)
                        ->orWhere('code', 'like', $term)
                        ->orWhere('email', 'like', $term)
                        ->orWhere('phone', 'like', $term);
                });
            })
            ->when($request->filled('status'), function ($query) use ($request): void {
                $query->where('is_active', $request->string('status') === 'active');
            })
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.suppliers.index', compact('suppliers'));
    }

    public function create(): View
    {
        return view('admin.suppliers.create', ['supplier' => null]);
    }

    public function store(StoreSupplierRequest $request, ActivityLogger $logger): RedirectResponse
    {
        $supplier = Supplier::query()->create($request->validated());

        $logger->log('created', 'suppliers', $supplier, [
            'name' => $supplier->name,
            'code' => $supplier->code,
        ], $request->user('admin'));

        return redirect()
            ->route('admin.suppliers.show', $supplier)
            ->with('status', 'Supplier created.');
    }

    public function show(Supplier $supplier): View
    {
        $supplier->load([
            'purchases' => fn ($q) => $q->latest('id')->limit(25),
            'payments' => fn ($q) => $q->latest('id')->limit(25),
        ]);

        return view('admin.suppliers.show', compact('supplier'));
    }

    public function edit(Supplier $supplier): View
    {
        return view('admin.suppliers.edit', compact('supplier'));
    }

    public function update(UpdateSupplierRequest $request, Supplier $supplier, ActivityLogger $logger): RedirectResponse
    {
        $supplier->update($request->validated());

        $logger->log('updated', 'suppliers', $supplier, [
            'name' => $supplier->name,
        ], $request->user('admin'));

        return redirect()
            ->route('admin.suppliers.show', $supplier)
            ->with('status', 'Supplier updated.');
    }

    public function destroy(Supplier $supplier, ActivityLogger $logger, Request $request): RedirectResponse
    {
        if ($supplier->purchases()->exists()) {
            return back()->withErrors([
                'supplier' => 'Cannot delete a supplier with purchase history. Deactivate instead.',
            ]);
        }

        $logger->log('deleted', 'suppliers', $supplier, [
            'name' => $supplier->name,
        ], $request->user('admin'));

        $supplier->delete();

        return redirect()
            ->route('admin.suppliers.index')
            ->with('status', 'Supplier deleted.');
    }
}
