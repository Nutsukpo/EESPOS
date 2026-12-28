<?php

namespace App\Http\Controllers;

use App\Models\Business;
use App\Models\Product;
use App\Models\ProductVariation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StorefrontManagementController extends Controller
{
    private function ensureOwner(Request $request, Business $business): void
    {
        abort_unless(
            (int) $business->owner_id === (int) $request->user()->id,
            403
        );
    }

    public function index(Request $request, Business $business)
    {
        $this->ensureOwner($request, $business);

        $products = Product::query()
            ->where('business_id', $business->id)
            ->with([
                'variations' => function ($query) use ($business) {
                    $query->where('business_id', $business->id)
                        ->orderBy('name');
                },
                'category',
            ])
            ->orderBy('name')
            ->get();

        $storeUrl = url('/shop/' . $business->slug);

        return view('businesses.storefront.index', compact(
            'business',
            'products',
            'storeUrl'
        ));
    }

    public function update(Request $request, Business $business)
    {
        $this->ensureOwner($request, $business);

        $baseValidated = $request->validate([
            'storefront_enabled' => ['required', 'boolean'],
            'public_selection' => ['nullable', 'string', 'max:1000000'],
        ]);

        // Accept compact JSON selections from the redesigned bulk-management page.
        // Keep the existing array inputs compatible with current tests and callers.
        if (!empty($baseValidated['public_selection'])) {
            $selection = json_decode($baseValidated['public_selection'], true);

            if (
                !is_array($selection) ||
                !is_array($selection['products'] ?? null) ||
                !is_array($selection['variations'] ?? null)
            ) {
                throw ValidationException::withMessages([
                    'public_selection' => 'The product selection is invalid. Please review your selections and try again.',
                ]);
            }

            $request->merge([
                'public_products' => $selection['products'],
                'public_variations' => $selection['variations'],
            ]);
        }

        $validated = $request->validate([
            'storefront_enabled' => ['required', 'boolean'],
            'public_products' => ['nullable', 'array'],
            'public_products.*' => ['integer', 'distinct'],
            'public_variations' => ['nullable', 'array'],
            'public_variations.*' => ['integer', 'distinct'],
        ]);

        $enableStorefront = (bool) $validated['storefront_enabled'];

        if ($enableStorefront) {
            abort_unless(
                $business->is_active &&
                $business->approval_status === 'approved',
                403,
                'Only active and approved businesses can publish a storefront.'
            );
        }

        $productIds = Product::query()
            ->where('business_id', $business->id)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $activeProductIds = Product::query()
            ->where('business_id', $business->id)
            ->where('is_active', true)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $selectedProductIds = collect($validated['public_products'] ?? [])
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();

        if (array_diff($selectedProductIds, $activeProductIds)) {
            throw ValidationException::withMessages([
                'public_products' => 'One or more selected products do not belong to this business.',
            ]);
        }

        $variationRecords = ProductVariation::query()
            ->where('business_id', $business->id)
            ->where('is_active', true)
            ->whereIn('product_id', $activeProductIds ?: [0])
            ->get(['id', 'product_id']);

        $selectedVariationIds = collect($validated['public_variations'] ?? [])
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();

        $variationIds = $variationRecords
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        if (array_diff($selectedVariationIds, $variationIds)) {
            throw ValidationException::withMessages([
                'public_variations' => 'One or more selected variations do not belong to this business.',
            ]);
        }

        DB::transaction(function () use (
            $business,
            $enableStorefront,
            $productIds,
            $selectedProductIds,
            $variationIds,
            $selectedVariationIds
        ) {
            Product::query()
                ->where('business_id', $business->id)
                ->update(['is_public' => false]);

            if ($selectedProductIds) {
                Product::query()
                    ->where('business_id', $business->id)
                    ->whereIn('id', $selectedProductIds)
                    ->update(['is_public' => true]);
            }

            ProductVariation::query()
                ->where('business_id', $business->id)
                ->whereIn('product_id', $productIds ?: [0])
                ->update(['is_public' => false]);

            if ($selectedVariationIds) {
                ProductVariation::query()
                    ->where('business_id', $business->id)
                    ->whereIn('id', $selectedVariationIds)
                    ->update(['is_public' => true]);
            }

            $business->update([
                'storefront_enabled' => $enableStorefront,
            ]);
        });

        return redirect()
            ->route('business.storefront.index', ['business' => $business->slug])
            ->with('success', 'Storefront settings saved successfully.');
    }
}
