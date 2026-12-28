<?php

namespace App\Http\Controllers;

use App\Models\Business;
use App\Models\Product;
use App\Models\ProductCategory;
use Illuminate\Http\Request;

class PublicStorefrontController extends Controller
{
    public function show(Request $request, string $business)
    {
        $business = Business::query()
            ->where('slug', $business)
            ->where('is_active', true)
            ->where('approval_status', 'approved')
            ->where('storefront_enabled', true)
            ->firstOrFail();

        $productsQuery = Product::query()
            ->where('business_id', $business->id)
            ->where('is_active', true)
            ->where('is_public', true)
            ->whereHas('variations', function ($query) use ($business) {
                $query->where('business_id', $business->id)
                    ->where('is_active', true)
                    ->where('is_public', true);
            })
            ->with([
                'category' => function ($category) use ($business) {
                    $category->where('business_id', $business->id);
                },
                'variations' => function ($query) use ($business) {
                    $query->where('business_id', $business->id)
                        ->where('is_active', true)
                        ->where('is_public', true)
                        ->withSum([
                            'inventories as public_stock_total' => function ($inventory) use ($business) {
                                $inventory->where('business_id', $business->id)
                                    ->whereHas('branch', function ($branch) use ($business) {
                                        $branch->where('business_id', $business->id)
                                            ->where('is_active', true);
                                    });
                            },
                        ], 'quantity')
                        ->orderBy('name');
                },
            ])
            ->orderBy('name');

        if ($request->filled('search')) {
            $search = trim($request->string('search')->toString());

            $productsQuery->where(function ($query) use ($search, $business) {
                $query->where('name', 'like', "%{$search}%")
                    ->orWhere('brand', 'like', "%{$search}%")
                    ->orWhereHas('variations', function ($variation) use ($search, $business) {
                        $variation->where('business_id', $business->id)
                            ->where('is_active', true)
                            ->where('is_public', true)
                            ->where('name', 'like', "%{$search}%");
                    });
            });
        }

        if ($request->filled('category')) {
            $productsQuery->where('category_id', $request->query('category'));
        }

        $products = $productsQuery->paginate(24)->withQueryString();

        $categories = ProductCategory::query()
            ->where('business_id', $business->id)
            ->where('is_active', true)
            ->whereHas('products', function ($query) use ($business) {
                $query->where('business_id', $business->id)
                    ->where('is_active', true)
                    ->where('is_public', true)
                    ->whereHas('variations', function ($variation) use ($business) {
                        $variation->where('business_id', $business->id)
                            ->where('is_active', true)
                            ->where('is_public', true);
                    });
            })
            ->orderBy('name')
            ->get();

        return view('storefront.show', compact(
            'business',
            'products',
            'categories'
        ));
    }


    public function product(string $business, int $product)
    {
        $business = Business::query()
            ->where('slug', $business)
            ->where('is_active', true)
            ->where('approval_status', 'approved')
            ->where('storefront_enabled', true)
            ->firstOrFail();

        $product = Product::query()
            ->where('business_id', $business->id)
            ->where('id', $product)
            ->where('is_active', true)
            ->where('is_public', true)
            ->whereHas('variations', function ($query) use ($business) {
                $query->where('business_id', $business->id)
                    ->where('is_active', true)
                    ->where('is_public', true);
            })
            ->with([
                'category' => function ($query) use ($business) {
                    $query->where('business_id', $business->id);
                },
                'variations' => function ($query) use ($business) {
                    $query->where('business_id', $business->id)
                        ->where('is_active', true)
                        ->where('is_public', true)
                        ->withSum([
                            'inventories as public_stock_total' => function ($inventory) use ($business) {
                                $inventory->where('business_id', $business->id)
                                    ->whereHas('branch', function ($branch) use ($business) {
                                        $branch->where('business_id', $business->id)
                                            ->where('is_active', true);
                                    });
                            },
                        ], 'quantity')
                        ->orderBy('name');
                },
            ])
            ->firstOrFail();

        return view('storefront.product', compact('business', 'product'));
    }

}
