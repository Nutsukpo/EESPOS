<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\Sale;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DailyCashierSalesController extends Controller
{
    public function index(Request $request): View
    {
        $business = $request->attributes->get('current_business');
        $user = $request->user();

        abort_unless($business, 403);

        // This report is strictly for the actual business owner.
        abort_unless(
            (int) $business->owner_id === (int) $user->id,
            403,
            'Only the business owner can view the daily cashier sales report.'
        );

        $validated = $request->validate([
            'date' => ['nullable', 'date_format:Y-m-d'],
            'branch_id' => ['nullable', 'integer'],
        ]);

        $reportDate = $validated['date'] ?? now()->toDateString();

        $branches = Branch::query()
            ->where('business_id', $business->id)
            ->where('is_active', true)
            ->orderByDesc('is_main')
            ->orderBy('name')
            ->get();

        $branchId = $validated['branch_id'] ?? null;

        if ($branchId !== null) {
            abort_unless(
                $branches->contains(fn ($branch) => (int) $branch->id === (int) $branchId),
                403,
                'The selected branch does not belong to this business.'
            );
        }

        $baseQuery = Sale::query()
            ->where('sales.business_id', $business->id)
            ->whereDate('sales.sold_at', $reportDate)
            ->where('sales.status', 'completed')
            ->when($branchId, fn ($query) => $query->where('sales.branch_id', $branchId));

        $summary = (clone $baseQuery)
            ->selectRaw('
                COUNT(*) as sales_count,
                COALESCE(SUM(total_amount), 0) as sales_total,
                COALESCE(SUM(discount_amount), 0) as discounts_total
            ')
            ->first();

        $cashierTotals = (clone $baseQuery)
            ->join('users', 'users.id', '=', 'sales.cashier_id')
            ->select('sales.cashier_id', 'users.name as cashier_name')
            ->selectRaw('
                COUNT(sales.id) as sales_count,
                COALESCE(SUM(sales.total_amount), 0) as sales_total,
                COALESCE(SUM(sales.discount_amount), 0) as discounts_total
            ')
            ->groupBy('sales.cashier_id', 'users.name')
            ->orderByDesc('sales_total')
            ->get();

        $itemsSold = (clone $baseQuery)
            ->join('sale_items', 'sale_items.sale_id', '=', 'sales.id')
            ->select('sales.cashier_id')
            ->selectRaw('COALESCE(SUM(sale_items.quantity), 0) as quantity_sold')
            ->groupBy('sales.cashier_id')
            ->pluck('quantity_sold', 'cashier_id');

        $cashierTotals->each(function ($cashier) use ($itemsSold) {
            $cashier->items_sold = (float) ($itemsSold[$cashier->cashier_id] ?? 0);
        });

        $sales = (clone $baseQuery)
            ->with([
                'cashier:id,name',
                'branch:id,name',
                'customer:id,name',
            ])
            ->withSum('items as items_sold', 'quantity')
            ->latest('sold_at')
            ->paginate(25)
            ->withQueryString();

        return view('businesses.sales.daily-cashiers', [
            'business' => $business,
            'branches' => $branches,
            'branchId' => $branchId,
            'reportDate' => $reportDate,
            'summary' => $summary,
            'cashierTotals' => $cashierTotals,
            'sales' => $sales,
        ]);
    }
}
