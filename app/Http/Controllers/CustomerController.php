<?php

namespace App\Http\Controllers;

use App\Models\Business;
use App\Models\Customer;
use Illuminate\Http\Request;

class CustomerController extends Controller
{
    private function currentBusiness(Request $request): Business
    {
        $business = $request->attributes->get('current_business');

        abort_unless($business instanceof Business, 403);

        return $business;
    }

    private function customerQuery(Business $business)
    {
        return Customer::query()
            ->where('business_id', $business->id);
    }

    public function index(Request $request, Business $business)
    {
        abort_unless($request->user()->can('customers.view'), 403);

        $business = $this->currentBusiness($request);

        $query = $this->customerQuery($business);

        $search = trim((string) $request->query('search', ''));
        $status = $request->query('status', 'all');

        if (!in_array($status, ['all', 'active', 'inactive'], true)) {
            $status = 'all';
        }

        if ($search !== '') {
            $query->where(function ($customers) use ($search) {
                $customers->where('name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if ($status === 'active') {
            $query->where('is_active', true);
        } elseif ($status === 'inactive') {
            $query->where('is_active', false);
        }

        $customers = $query
            ->withCount('sales')
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        $statisticsQuery = $this->customerQuery($business);

        $statistics = [
            'total' => (clone $statisticsQuery)->count(),
            'active' => (clone $statisticsQuery)->where('is_active', true)->count(),
            'inactive' => (clone $statisticsQuery)->where('is_active', false)->count(),
            'with_sales' => (clone $statisticsQuery)->has('sales')->count(),
        ];

        return view('businesses.customers.index', compact(
            'business',
            'customers',
            'statistics',
            'search',
            'status'
        ));
    }

    public function create(Request $request, Business $business)
    {
        abort_unless($request->user()->can('customers.create'), 403);

        $business = $this->currentBusiness($request);

        return view('businesses.customers.create', compact('business'));
    }

    public function store(Request $request, Business $business)
    {
        abort_unless($request->user()->can('customers.create'), 403);

        $business = $this->currentBusiness($request);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string'],
            'notes' => ['nullable', 'string'],
            'is_active' => ['required', 'boolean'],
        ]);

        $customer = $this->customerQuery($business)->create(array_merge(
            $validated,
            ['business_id' => $business->id]
        ));

        return redirect()
            ->route('business.customers.show', [
                'business' => $business->slug,
                'customer' => $customer->id,
            ])
            ->with('success', 'Customer added successfully.');
    }

    public function show(Request $request, Business $business, int $customer)
    {
        abort_unless($request->user()->can('customers.view'), 403);

        $business = $this->currentBusiness($request);

        $customer = $this->customerQuery($business)
            ->withCount('sales')
            ->findOrFail($customer);

        $sales = $customer->sales()
            ->with(['branch:id,name', 'cashier:id,name'])
            ->latest()
            ->paginate(10);

        return view('businesses.customers.show', compact(
            'business',
            'customer',
            'sales'
        ));
    }

    public function edit(Request $request, Business $business, int $customer)
    {
        abort_unless($request->user()->can('customers.edit'), 403);

        $business = $this->currentBusiness($request);

        $customer = $this->customerQuery($business)->findOrFail($customer);

        return view('businesses.customers.edit', compact('business', 'customer'));
    }

    public function update(Request $request, Business $business, int $customer)
    {
        abort_unless($request->user()->can('customers.edit'), 403);

        $business = $this->currentBusiness($request);

        $customer = $this->customerQuery($business)->findOrFail($customer);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string'],
            'notes' => ['nullable', 'string'],
            'is_active' => ['required', 'boolean'],
        ]);

        $customer->update($validated);

        return redirect()
            ->route('business.customers.show', [
                'business' => $business->slug,
                'customer' => $customer->id,
            ])
            ->with('success', 'Customer updated successfully.');
    }

    public function destroy(Request $request, Business $business, int $customer)
    {
        abort_unless($request->user()->can('customers.delete'), 403);

        $business = $this->currentBusiness($request);

        $customer = $this->customerQuery($business)->findOrFail($customer);

        $customer->delete();

        return redirect()
            ->route('business.customers.index', ['business' => $business->slug])
            ->with('success', 'Customer archived successfully. Existing sales history has been preserved.');
    }
}
