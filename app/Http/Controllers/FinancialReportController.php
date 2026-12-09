<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\Business;
use App\Models\Expense;
use App\Models\OtherIncome;
use App\Models\Sale;
use App\Models\SalePayment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class FinancialReportController extends Controller
{
    private function currentBusiness(Request $request): Business
    {
        $business = $request->attributes->get('current_business');

        abort_unless($business instanceof Business, 403);

        return $business;
    }

    private function accessibleBranches(Request $request, Business $business)
    {
        $user = $request->user();

        $query = Branch::query()
            ->where('business_id', $business->id)
            ->where('is_active', true);

        if ((int) $business->owner_id !== (int) $user->id) {
            $query->whereHas('users', function ($users) use ($user) {
                $users->where('users.id', $user->id);
            });
        }

        return $query->orderByDesc('is_main')->orderBy('name');
    }

    private function applyBranchFilter($query, string $column, string $branchFilter, array $branchIds)
    {
        if ($branchFilter === 'all') {
            return $query->where(function ($subQuery) use ($column, $branchIds) {
                $subQuery->whereNull($column);

                if (!empty($branchIds)) {
                    $subQuery->orWhereIn($column, $branchIds);
                }
            });
        }

        if ($branchFilter === '') {
            return $query->whereNull($column);
        }

        return $query->where($column, (int) $branchFilter);
    }

    private function applyDateFilter($query, string $column, Request $request)
    {
        if ($request->filled('date_from')) {
            $query->whereDate($column, '>=', $request->input('date_from'));
        }

        if ($request->filled('date_to')) {
            $query->whereDate($column, '<=', $request->input('date_to'));
        }

        return $query;
    }

    private function validateBranch(Request $request, Business $business, $branchId): void
    {
        if ($branchId === null || $branchId === '') {
            return;
        }

        $branchIds = $this->accessibleBranches($request, $business)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        abort_unless(
            in_array((int) $branchId, $branchIds, true),
            403,
            'You do not have access to this branch.'
        );
    }

    public function index(Request $request, string $business)
    {
        abort_unless($request->user()?->can('reports.view.profit'), 403);

        $business = $this->currentBusiness($request);
        $branches = $this->accessibleBranches($request, $business)->get();
        $branchIds = $branches->pluck('id')->map(fn ($id) => (int) $id)->all();

        $branchFilter = (string) $request->input('branch_id', 'all');

        if ($branchFilter !== 'all' && $branchFilter !== '') {
            $this->validateBranch($request, $business, $branchFilter);
        }

        $salesQuery = Sale::query()
            ->where('business_id', $business->id)
            ->where('status', 'completed');

        $this->applyBranchFilter($salesQuery, 'branch_id', $branchFilter, $branchIds);
        $this->applyDateFilter($salesQuery, 'sold_at', $request);

        $salesSummary = (clone $salesQuery)
            ->selectRaw('
                COUNT(*) as sales_count,
                COALESCE(SUM(subtotal), 0) as gross_sales,
                COALESCE(SUM(discount_amount), 0) as discounts,
                COALESCE(SUM(tax_amount), 0) as tax_collected,
                COALESCE(SUM(total_amount), 0) as sales_total
            ')
            ->first();

        $cogsQuery = DB::table('sale_items')
            ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->where('sales.business_id', $business->id)
            ->where('sales.status', 'completed');

        $this->applyBranchFilter($cogsQuery, 'sales.branch_id', $branchFilter, $branchIds);
        $this->applyDateFilter($cogsQuery, 'sales.sold_at', $request);

        $costOfGoodsSold = (float) $cogsQuery
            ->selectRaw('COALESCE(SUM(sale_items.quantity * sale_items.cost_price), 0) as total')
            ->value('total');

        $collectionsQuery = SalePayment::query()
            ->join('sales', 'sales.id', '=', 'sale_payments.sale_id')
            ->where('sales.business_id', $business->id)
            ->where('sales.status', 'completed')
            ->where('sale_payments.status', 'completed');

        $this->applyBranchFilter($collectionsQuery, 'sales.branch_id', $branchFilter, $branchIds);
        $this->applyDateFilter($collectionsQuery, 'sale_payments.paid_at', $request);

        $collections = (float) (clone $collectionsQuery)->sum('sale_payments.amount');

        $paymentBreakdown = (clone $collectionsQuery)
            ->select('sale_payments.payment_method')
            ->selectRaw('SUM(sale_payments.amount) as total')
            ->groupBy('sale_payments.payment_method')
            ->orderBy('sale_payments.payment_method')
            ->get();

        $otherIncomeQuery = OtherIncome::query()
            ->where('business_id', $business->id)
            ->where('status', 'approved');

        $this->applyBranchFilter($otherIncomeQuery, 'branch_id', $branchFilter, $branchIds);
        $this->applyDateFilter($otherIncomeQuery, 'income_date', $request);

        $approvedOtherIncome = (float) (clone $otherIncomeQuery)->sum('amount');

        $otherIncomeByCategory = (clone $otherIncomeQuery)
            ->select('category')
            ->selectRaw('SUM(amount) as total')
            ->groupBy('category')
            ->orderBy('category')
            ->get();

        $expenseQuery = Expense::query()
            ->where('business_id', $business->id)
            ->where('status', 'approved');

        $this->applyBranchFilter($expenseQuery, 'branch_id', $branchFilter, $branchIds);
        $this->applyDateFilter($expenseQuery, 'expense_date', $request);

        $approvedExpenses = (float) (clone $expenseQuery)->sum('amount');

        $expensesByCategory = (clone $expenseQuery)
            ->select('category')
            ->selectRaw('SUM(amount) as total')
            ->groupBy('category')
            ->orderBy('category')
            ->get();

        $refundedSalesQuery = Sale::query()
            ->where('business_id', $business->id)
            ->whereIn('status', ['refunded', 'partially_refunded']);

        $this->applyBranchFilter($refundedSalesQuery, 'branch_id', $branchFilter, $branchIds);
        $this->applyDateFilter($refundedSalesQuery, 'sold_at', $request);

        $refundedSales = $refundedSalesQuery->count();

        $grossSales = (float) ($salesSummary->gross_sales ?? 0);
        $discounts = (float) ($salesSummary->discounts ?? 0);
        $netSales = $grossSales - $discounts;
        $grossProfit = $netSales - $costOfGoodsSold;
        $netOperatingProfit = $grossProfit + $approvedOtherIncome - $approvedExpenses;

        return view('businesses.financial-reports.index', compact(
            'business',
            'branches',
            'branchFilter',
            'salesSummary',
            'grossSales',
            'discounts',
            'netSales',
            'costOfGoodsSold',
            'grossProfit',
            'collections',
            'paymentBreakdown',
            'approvedOtherIncome',
            'otherIncomeByCategory',
            'approvedExpenses',
            'expensesByCategory',
            'netOperatingProfit',
            'refundedSales'
        ));
    }
}
