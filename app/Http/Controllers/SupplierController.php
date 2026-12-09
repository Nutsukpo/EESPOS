<?php

namespace App\Http\Controllers;

use App\Models\Business;
use App\Models\Supplier;
use Illuminate\Http\Request;

class SupplierController extends Controller
{
    private function currentBusiness(Request $request): Business
    {
        $business = $request->attributes->get('current_business');
        abort_unless($business instanceof Business, 403);

        return $business;
    }

    private function supplierQuery(Business $business)
    {
        return Supplier::where('business_id', $business->id);
    }

    public function index(Request $request)
    {
        abort_unless(auth()->user()?->can('suppliers.view'), 403);

        $business = $this->currentBusiness($request);
        $search = trim($request->input('search', ''));
        $status = $request->input('status', 'all');

        $query = $this->supplierQuery($business);

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('contact_person', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('tax_number', 'like', "%{$search}%");
            });
        }

        if ($status === 'active') {
            $query->where('is_active', true);
        } elseif ($status === 'inactive') {
            $query->where('is_active', false);
        }

        $suppliers = $query->latest()->paginate(15)->withQueryString();

        $statistics = [
            'total' => $this->supplierQuery($business)->count(),
            'active' => $this->supplierQuery($business)->where('is_active', true)->count(),
            'inactive' => $this->supplierQuery($business)->where('is_active', false)->count(),
        ];

        return view('businesses.suppliers.index', compact(
            'business', 'suppliers', 'statistics', 'search', 'status'
        ));
    }

    public function create(Request $request)
    {
        abort_unless(auth()->user()?->can('suppliers.create'), 403);

        $business = $this->currentBusiness($request);

        return view('businesses.suppliers.create', compact('business'));
    }

    public function store(Request $request)
    {
        abort_unless(auth()->user()?->can('suppliers.create'), 403);

        $business = $this->currentBusiness($request);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'contact_person' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'tax_number' => ['nullable', 'string', 'max:255'],
            'address' => ['nullable', 'string'],
            'payment_terms' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string'],
            'is_active' => ['required', 'boolean'],
        ]);

        $supplier = $business->suppliers()->create($validated);

        return redirect()->route('business.suppliers.show', [
            'business' => $business->slug,
            'supplier' => $supplier->id,
        ])->with('success', 'Supplier created successfully.');
    }

    public function show(Request $request, string $business, string $supplier)
    {
        abort_unless(auth()->user()?->can('suppliers.view'), 403);

        $currentBusiness = $this->currentBusiness($request);
        $supplier = $this->supplierQuery($currentBusiness)->findOrFail($supplier);

        return view('businesses.suppliers.show', [
            'business' => $currentBusiness,
            'supplier' => $supplier,
        ]);
    }

    public function edit(Request $request, string $business, string $supplier)
    {
        abort_unless(auth()->user()?->can('suppliers.edit'), 403);

        $currentBusiness = $this->currentBusiness($request);
        $supplier = $this->supplierQuery($currentBusiness)->findOrFail($supplier);

        return view('businesses.suppliers.edit', [
            'business' => $currentBusiness,
            'supplier' => $supplier,
        ]);
    }

    public function update(Request $request, string $business, string $supplier)
    {
        abort_unless(auth()->user()?->can('suppliers.edit'), 403);

        $currentBusiness = $this->currentBusiness($request);
        $supplier = $this->supplierQuery($currentBusiness)->findOrFail($supplier);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'contact_person' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'tax_number' => ['nullable', 'string', 'max:255'],
            'address' => ['nullable', 'string'],
            'payment_terms' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string'],
            'is_active' => ['required', 'boolean'],
        ]);

        $supplier->update($validated);

        return redirect()->route('business.suppliers.show', [
            'business' => $currentBusiness->slug,
            'supplier' => $supplier->id,
        ])->with('success', 'Supplier updated successfully.');
    }

    public function destroy(Request $request, string $business, string $supplier)
    {
        abort_unless(auth()->user()?->can('suppliers.delete'), 403);

        $currentBusiness = $this->currentBusiness($request);
        $supplier = $this->supplierQuery($currentBusiness)->findOrFail($supplier);
        $supplier->delete();

        return redirect()->route('business.suppliers.index', [
            'business' => $currentBusiness->slug,
        ])->with('success', 'Supplier archived successfully.');
    }
}
