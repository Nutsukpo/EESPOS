<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\Business;
use App\Models\Branch;
use App\Models\BranchInventory;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\ProductVariation;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProductGalleryController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
        ]);

        $businesses = Business::query()
            ->with('owner:id,name,email')
            ->addSelect([
                'products_count' => Product::query()
                    ->selectRaw('COUNT(*)')
                    ->whereColumn('products.business_id', 'businesses.id'),
            ])
            ->when($validated['search'] ?? null, function ($query, $search) {
                $query->where(function ($businessQuery) use ($search) {
                    $businessQuery->where('name', 'like', "%{$search}%")
                        ->orWhere('slug', 'like', "%{$search}%")
                        ->orWhereHas('owner', function ($owner) use ($search) {
                            $owner->where('name', 'like', "%{$search}%")
                                ->orWhere('email', 'like', "%{$search}%");
                        });
                });
            })
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('platform.product-gallery.index', compact('businesses'));
    }

    public function show(Request $request, Business $business): View
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'category' => [
                'nullable',
                'integer',
                Rule::exists('product_categories', 'id')
                    ->where('business_id', $business->id),
            ],
            'branch_id' => [
                'nullable',
                'integer',
                Rule::exists('branches', 'id')
                    ->where('business_id', $business->id),
            ],
            'stock' => ['nullable', Rule::in(['in_stock', 'out_of_stock'])],
        ]);

        $branches = Branch::query()
            ->where('business_id', $business->id)
            ->orderByDesc('is_main')
            ->orderBy('name')
            ->get();

        $selectedBranch = $branches->firstWhere(
            'id',
            (int) ($validated['branch_id'] ?? 0)
        ) ?? $branches->firstWhere('is_main', true) ?? $branches->first();

        $query = ProductVariation::query()
            ->where('business_id', $business->id)
            ->where('is_active', true)
            ->whereHas('product', function ($product) use ($business) {
                $product->where('business_id', $business->id)
                    ->where('is_active', true);
            })
            ->with(['product.category']);

        if (!empty($validated['search'])) {
            $search = trim($validated['search']);

            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('sku', 'like', "%{$search}%")
                    ->orWhereHas('product', function ($product) use ($search) {
                        $product->where('name', 'like', "%{$search}%")
                            ->orWhere('brand', 'like', "%{$search}%");
                    });
            });
        }

        if (!empty($validated['category'])) {
            $query->whereHas('product', function ($product) use ($validated) {
                $product->where('category_id', $validated['category']);
            });
        }

        $stockFilter = $validated['stock'] ?? '';

        if ($selectedBranch && $stockFilter === 'in_stock') {
            $query->whereHas('inventories', function ($inventory) use ($business, $selectedBranch) {
                $inventory->where('business_id', $business->id)
                    ->where('branch_id', $selectedBranch->id)
                    ->where('quantity', '>', 0);
            });
        } elseif ($selectedBranch && $stockFilter === 'out_of_stock') {
            $query->whereDoesntHave('inventories', function ($inventory) use ($business, $selectedBranch) {
                $inventory->where('business_id', $business->id)
                    ->where('branch_id', $selectedBranch->id)
                    ->where('quantity', '>', 0);
            });
        }

        $variations = $query->latest()->paginate(24)->withQueryString();

        $inventories = collect();

        if ($selectedBranch && $variations->isNotEmpty()) {
            $inventories = BranchInventory::query()
                ->where('business_id', $business->id)
                ->where('branch_id', $selectedBranch->id)
                ->whereIn('product_variation_id', $variations->pluck('id'))
                ->get()
                ->keyBy('product_variation_id');
        }

        $categories = ProductCategory::query()
            ->where('business_id', $business->id)
            ->orderBy('name')
            ->get();

        $statistics = [
            'products' => Product::where('business_id', $business->id)->count(),
            'variations' => ProductVariation::where('business_id', $business->id)->count(),
            'categories' => $categories->count(),
            'branches' => $branches->count(),
        ];

        return view('platform.product-gallery.show', compact(
            'business',
            'branches',
            'selectedBranch',
            'variations',
            'inventories',
            'categories',
            'stockFilter',
            'statistics'
        ));
    }
}
