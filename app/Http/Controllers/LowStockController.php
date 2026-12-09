<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\BranchInventory;
use App\Models\Business;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LowStockController extends Controller
{
    public function index(Request $request, Business $business): View
    {
        abort_unless($request->user()->can('inventory.view'), 403);

        $business = $request->attributes->get('current_business');
        abort_unless($business instanceof Business, 403);

        $user = $request->user();
        $isOwner = (int) $business->owner_id === (int) $user->id;

        $branches = Branch::query()
            ->where('business_id', $business->id)
            ->where('is_active', true)
            ->when(!$isOwner, function ($query) use ($user, $business) {
                $query->whereHas('users', function ($users) use ($user, $business) {
                    $users->where('users.id', $user->id)
                        ->where('branches.business_id', $business->id);
                });
            })
            ->orderByDesc('is_main')
            ->orderBy('name')
            ->get();

        $selectedBranch = $branches->firstWhere(
            'id',
            (int) $request->query('branch_id')
        ) ?? $branches->first();

        $search = trim((string) $request->query('search', ''));
        $status = $request->query('status', 'all');

        if (!in_array($status, ['all', 'low', 'out'], true)) {
            $status = 'all';
        }

        $baseQuery = BranchInventory::query()
            ->where('business_id', $business->id)
            ->whereIn('branch_id', $branches->pluck('id'))
            ->whereHas('productVariation', function ($variations) use ($business) {
                $variations->where('business_id', $business->id)
                    ->where('is_active', true)
                    ->whereHas('product', function ($products) use ($business) {
                        $products->where('business_id', $business->id)
                            ->where('is_active', true);
                    });
            });

        if ($selectedBranch) {
            $baseQuery->where('branch_id', $selectedBranch->id);
        }

        $lowStockCount = (clone $baseQuery)
            ->where('quantity', '>', 0)
            ->whereRaw('quantity <= GREATEST(minimum_stock, reorder_level)')
            ->count();

        $outOfStockCount = (clone $baseQuery)
            ->where('quantity', '<=', 0)
            ->count();

        $unitsToReorder = (clone $baseQuery)
            ->selectRaw('COALESCE(SUM(GREATEST(minimum_stock, reorder_level) - quantity), 0) as shortage')
            ->whereRaw('quantity <= GREATEST(minimum_stock, reorder_level)')
            ->value('shortage');

        $inventoriesQuery = (clone $baseQuery)
            ->with([
                'branch:id,name',
                'productVariation:id,product_id,name,sku',
                'productVariation.product:id,name,category_id',
                'productVariation.product.category:id,name',
            ]);

        if ($status === 'low') {
            $inventoriesQuery
                ->where('quantity', '>', 0)
                ->whereRaw('quantity <= GREATEST(minimum_stock, reorder_level)');
        } elseif ($status === 'out') {
            $inventoriesQuery->where('quantity', '<=', 0);
        } else {
            $inventoriesQuery->whereRaw('quantity <= GREATEST(minimum_stock, reorder_level)');
        }

        if ($search !== '') {
            $inventoriesQuery->whereHas('productVariation', function ($variations) use ($search) {
                $variations->where('name', 'like', "%{$search}%")
                    ->orWhere('sku', 'like', "%{$search}%")
                    ->orWhereHas('product', function ($products) use ($search) {
                        $products->where('name', 'like', "%{$search}%");
                    });
            });
        }

        $inventories = $inventoriesQuery
            ->orderByRaw('quantity <= 0 DESC')
            ->orderByRaw('(GREATEST(minimum_stock, reorder_level) - quantity) DESC')
            ->paginate(20)
            ->withQueryString();

        return view('businesses.stock.low-stock', compact(
            'business',
            'branches',
            'selectedBranch',
            'inventories',
            'lowStockCount',
            'outOfStockCount',
            'unitsToReorder',
            'search',
            'status'
        ));
    }
}
