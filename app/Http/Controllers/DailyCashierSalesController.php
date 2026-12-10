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

        // Only the actual business owner can view this report.
        abort_unless(
            (int) $business->owner_id === (int) $user->id,
            403,
            'Only the business owner can view the daily cashier sales report.'
        );

        $validated = $request->validate([
            'date' => ['nullable', 'date_format:Y-m-d'],
            'branch_id' => ['nullable', 'integer'],
            'cashier_id' => ['nullable', 'integer'],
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
                $branches->contains(
                    fn ($branch) => (int) $branch->id === (int) $branchId
                ),
                403,
                'The selected branch does not belong to this business.'
            );
        }

        $baseQuery = Sale::query()
            ->where('sales.business_id', $business->id)
            ->whereDate('sales.sold_at', $reportDate)
            ->where('sales.status', 'completed')
            ->when(
                $branchId,
                fn ($query) => $query->where('sales.branch_id', $branchId)
            );

        // Cashier options are based on all completed sales in this
        // business, regardless of the selected report date or branch.
        $cashiers = Sale::query()
            ->where('sales.business_id', $business->id)
            ->where('sales.status', 'completed')
            ->whereNotNull('sales.cashier_id')
            ->join('users', 'users.id', '=', 'sales.cashier_id')
            ->select('users.id', 'users.name')
            ->distinct()
            ->orderBy('users.name')
            ->get();

        $cashierId = $validated['cashier_id'] ?? null;

        if ($cashierId !== null) {
            abort_unless(
                $cashiers->contains(
                    fn ($cashier) => (int) $cashier->id === (int) $cashierId
                ),
                403,
                'The selected cashier has no matching sales for this report.'
            );
        }

        $reportQuery = (clone $baseQuery)
            ->when(
                $cashierId,
                fn ($query) => $query->where('sales.cashier_id', $cashierId)
            );

        $summary = (clone $reportQuery)
            ->selectRaw('
                COUNT(*) as sales_count,
                COALESCE(SUM(total_amount), 0) as sales_total,
                COALESCE(SUM(discount_amount), 0) as discounts_total
            ')
            ->first();

        $cashierTotals = (clone $reportQuery)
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

        $itemsSold = (clone $reportQuery)
            ->join('sale_items', 'sale_items.sale_id', '=', 'sales.id')
            ->select('sales.cashier_id')
            ->selectRaw('COALESCE(SUM(sale_items.quantity), 0) as quantity_sold')
            ->groupBy('sales.cashier_id')
            ->pluck('quantity_sold', 'cashier_id');

        $cashierTotals->each(function ($cashier) use ($itemsSold) {
            $cashier->items_sold = (float) ($itemsSold[$cashier->cashier_id] ?? 0);
        });

        // Every sold item is returned as an individual sale line.
        // The grand total is calculated across ALL matching lines,
        // not just the current page of the sales list.
        $soldItems = (clone $reportQuery)
            ->join('sale_items', 'sale_items.sale_id', '=', 'sales.id')
            ->join('users', 'users.id', '=', 'sales.cashier_id')
            ->select([
                'sale_items.id',
                'sale_items.product_name',
                'sale_items.variation_name',
                'sale_items.sku',
                'sale_items.quantity',
                'sale_items.unit_price',
                'sale_items.discount_amount',
                'sale_items.tax_amount',
                'sale_items.line_total',
                'sales.sold_at',
                'sales.receipt_number',
                'users.name as cashier_name',
            ])
            ->orderBy('sales.sold_at')
            ->orderBy('sale_items.id')
            ->get();

        // Calculate totals in SQL using the original decimal columns.
        $itemsSummaryRow = (clone $reportQuery)
            ->join('sale_items', 'sale_items.sale_id', '=', 'sales.id')
            ->selectRaw('COALESCE(SUM(sale_items.quantity), 0) as quantity')
            ->selectRaw('COALESCE(SUM(sale_items.line_total), 0) as total')
            ->toBase()
            ->first();

        $itemsSummary = [
            'quantity' => $itemsSummaryRow->quantity ?? '0.0000',
            'total' => $itemsSummaryRow->total ?? '0.0000',
        ];

        $sales = (clone $reportQuery)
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
            'cashiers' => $cashiers,
            'cashierId' => $cashierId,
            'reportDate' => $reportDate,
            'summary' => $summary,
            'cashierTotals' => $cashierTotals,
            'soldItems' => $soldItems,
            'itemsSummary' => $itemsSummary,
            'sales' => $sales,
        ]);
    }
}
