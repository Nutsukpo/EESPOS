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

class RevenueController extends Controller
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

    private function accessibleBranchIds(Request $request, Business $business): array
    {
        return $this->accessibleBranches($request, $business)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();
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

        abort_unless(
            in_array((int) $branchId, $this->accessibleBranchIds($request, $business), true),
            403,
            'You do not have access to this branch.'
        );
    }

    private function filteredSales(
        Request $request,
        Business $business,
        array $branchIds,
        string $branchFilter
    ) {
        $query = Sale::query()
            ->where('business_id', $business->id);

        $this->applyBranchFilter($query, 'branch_id', $branchFilter, $branchIds);
        $this->applyDateFilter($query, 'sold_at', $request);

        return $query;
    }

    private function filteredOtherIncome(
        Request $request,
        Business $business,
        array $branchIds,
        string $branchFilter
    ) {
        $query = OtherIncome::query()
            ->where('business_id', $business->id);

        $this->applyBranchFilter($query, 'branch_id', $branchFilter, $branchIds);
        $this->applyDateFilter($query, 'income_date', $request);

        return $query;
    }

    public function index(Request $request, string $business)
    {
        abort_unless($request->user()?->can('revenue.view'), 403);

        $business = $this->currentBusiness($request);
        $branches = $this->accessibleBranches($request, $business)->get();
        $branchIds = $branches->pluck('id')->map(fn ($id) => (int) $id)->all();

        $branchFilter = (string) $request->input('branch_id', 'all');

        if ($branchFilter !== 'all' && $branchFilter !== '') {
            $this->validateBranch($request, $business, $branchFilter);
        }

        $completedSales = (clone $this->filteredSales(
            $request, $business, $branchIds, $branchFilter
        ))->where('status', 'completed');

        $salesSummary = (clone $completedSales)
            ->selectRaw('
                COUNT(*) as sales_count,
                COALESCE(SUM(subtotal), 0) as gross_sales,
                COALESCE(SUM(discount_amount), 0) as discounts,
                COALESCE(SUM(tax_amount), 0) as tax_collected,
                COALESCE(SUM(total_amount), 0) as sales_total
            ')
            ->first();

        $costOfGoodsSold = DB::table('sale_items')
            ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->where('sales.business_id', $business->id)
            ->where('sales.status', 'completed')
            ->when($branchFilter === 'all', function ($query) use ($branchIds) {
                $query->where(function ($subQuery) use ($branchIds) {
                    $subQuery->whereNull('sales.branch_id');

                    if (!empty($branchIds)) {
                        $subQuery->orWhereIn('sales.branch_id', $branchIds);
                    }
                });
            })
            ->when($branchFilter === '', fn ($query) => $query->whereNull('sales.branch_id'))
            ->when(
                $branchFilter !== 'all' && $branchFilter !== '',
                fn ($query) => $query->where('sales.branch_id', (int) $branchFilter)
            )
            ->when($request->filled('date_from'), fn ($query) =>
                $query->whereDate('sales.sold_at', '>=', $request->input('date_from'))
            )
            ->when($request->filled('date_to'), fn ($query) =>
                $query->whereDate('sales.sold_at', '<=', $request->input('date_to'))
            )
            ->selectRaw('COALESCE(SUM(sale_items.quantity * sale_items.cost_price), 0) as total')
            ->value('total');

        $collectionsQuery = SalePayment::query()
            ->join('sales', 'sales.id', '=', 'sale_payments.sale_id')
            ->where('sales.business_id', $business->id)
            ->where('sales.status', 'completed')
            ->where('sale_payments.status', 'completed');

        $this->applyBranchFilter($collectionsQuery, 'sales.branch_id', $branchFilter, $branchIds);
        $this->applyDateFilter($collectionsQuery, 'sale_payments.paid_at', $request);

        $collections = (clone $collectionsQuery)
            ->sum('sale_payments.amount');

        $paymentBreakdown = (clone $collectionsQuery)
            ->select('sale_payments.payment_method')
            ->selectRaw('SUM(sale_payments.amount) as total')
            ->groupBy('sale_payments.payment_method')
            ->orderBy('sale_payments.payment_method')
            ->get();

        $otherIncomeQuery = $this->filteredOtherIncome(
            $request, $business, $branchIds, $branchFilter
        );

        $otherIncomeSummary = (clone $otherIncomeQuery)
            ->where('status', 'approved')
            ->sum('amount');

        $pendingIncomeTotal = (clone $otherIncomeQuery)
            ->where('status', 'pending')
            ->sum('amount');

        $rejectedIncomeTotal = (clone $otherIncomeQuery)
            ->where('status', 'rejected')
            ->sum('amount');

        $expenseQuery = Expense::query()
            ->where('business_id', $business->id)
            ->where('status', 'approved');

        $this->applyBranchFilter($expenseQuery, 'branch_id', $branchFilter, $branchIds);
        $this->applyDateFilter($expenseQuery, 'expense_date', $request);

        $approvedExpenses = (clone $expenseQuery)->sum('amount');

        $refundedSales = (clone $this->filteredSales(
            $request, $business, $branchIds, $branchFilter
        ))
            ->whereIn('status', ['refunded', 'partially_refunded'])
            ->count();

        $recentIncome = (clone $otherIncomeQuery)
            ->with(['branch', 'creator', 'approver'])
            ->latest('income_date')
            ->paginate(15)
            ->withQueryString();

        $grossSales = (float) ($salesSummary->gross_sales ?? 0);
        $discounts = (float) ($salesSummary->discounts ?? 0);
        $netSales = $grossSales - $discounts;
        $cogs = (float) $costOfGoodsSold;
        $grossProfit = $netSales - $cogs;
        $otherIncome = (float) $otherIncomeSummary;
        $expenses = (float) $approvedExpenses;
        $netOperatingProfit = $grossProfit + $otherIncome - $expenses;

        return view('businesses.revenue.index', compact(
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
            'otherIncome',
            'pendingIncomeTotal',
            'rejectedIncomeTotal',
            'approvedExpenses',
            'netOperatingProfit',
            'refundedSales',
            'recentIncome'
        ));
    }

    public function create(Request $request, string $business)
    {
        abort_unless($request->user()?->can('revenue.create'), 403);

        $business = $this->currentBusiness($request);
        $branches = $this->accessibleBranches($request, $business)->get();

        $categories = [
            'Delivery Fees',
            'Service Charges',
            'Commission',
            'Rental Income',
            'Other',
        ];

        return view('businesses.revenue.create', compact(
            'business', 'branches', 'categories'
        ));
    }

    public function store(Request $request, string $business)
    {
        abort_unless($request->user()?->can('revenue.create'), 403);

        $business = $this->currentBusiness($request);

        $validated = $request->validate([
            'branch_id' => ['nullable', 'integer'],
            'title' => ['required', 'string', 'max:255'],
            'category' => ['required', 'in:Delivery Fees,Service Charges,Commission,Rental Income,Other'],
            'amount' => ['required', 'numeric', 'gt:0', 'max:99999999999'],
            'income_date' => ['required', 'date'],
            'payment_method' => ['nullable', 'string', 'max:100'],
            'received_from' => ['nullable', 'string', 'max:255'],
            'reference' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
        ]);

        $this->validateBranch($request, $business, $validated['branch_id'] ?? null);

        $income = OtherIncome::create([
            ...$validated,
            'business_id' => $business->id,
            'branch_id' => $validated['branch_id'] ?? null,
            'created_by' => $request->user()->id,
            'status' => 'pending',
        ]);

        return redirect()->route('business.revenue.show', [
            'business' => $business->slug,
            'income' => $income->id,
        ])->with('success', 'Other income submitted and is awaiting approval.');
    }

    public function show(Request $request, string $business, string $income)
    {
        abort_unless($request->user()?->can('revenue.view'), 403);

        $business = $this->currentBusiness($request);

        $income = OtherIncome::query()
            ->where('business_id', $business->id)
            ->where(function ($query) use ($request, $business) {
                $branchIds = $this->accessibleBranchIds($request, $business);

                $query->whereNull('branch_id');

                if (!empty($branchIds)) {
                    $query->orWhereIn('branch_id', $branchIds);
                }
            })
            ->with(['branch', 'creator', 'approver'])
            ->findOrFail($income);

        return view('businesses.revenue.show', compact('business', 'income'));
    }

    public function edit(Request $request, string $business, string $income)
    {
        abort_unless($request->user()?->can('revenue.edit'), 403);

        $business = $this->currentBusiness($request);
        $branchIds = $this->accessibleBranchIds($request, $business);

        $income = OtherIncome::query()
            ->where('business_id', $business->id)
            ->where(function ($query) use ($branchIds) {
                $query->whereNull('branch_id')->orWhereIn('branch_id', $branchIds);
            })
            ->findOrFail($income);

        $branches = $this->accessibleBranches($request, $business)->get();
        $categories = [
            'Delivery Fees',
            'Service Charges',
            'Commission',
            'Rental Income',
            'Other',
        ];

        return view('businesses.revenue.edit', compact(
            'business', 'income', 'branches', 'categories'
        ));
    }

    public function update(Request $request, string $business, string $income)
    {
        abort_unless($request->user()?->can('revenue.edit'), 403);

        $business = $this->currentBusiness($request);
        $branchIds = $this->accessibleBranchIds($request, $business);

        $income = OtherIncome::query()
            ->where('business_id', $business->id)
            ->where(function ($query) use ($branchIds) {
                $query->whereNull('branch_id')->orWhereIn('branch_id', $branchIds);
            })
            ->findOrFail($income);

        $validated = $request->validate([
            'branch_id' => ['nullable', 'integer'],
            'title' => ['required', 'string', 'max:255'],
            'category' => ['required', 'in:Delivery Fees,Service Charges,Commission,Rental Income,Other'],
            'amount' => ['required', 'numeric', 'gt:0', 'max:99999999999'],
            'income_date' => ['required', 'date'],
            'payment_method' => ['nullable', 'string', 'max:100'],
            'received_from' => ['nullable', 'string', 'max:255'],
            'reference' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
        ]);

        $this->validateBranch($request, $business, $validated['branch_id'] ?? null);

        $income->update([
            ...$validated,
            'branch_id' => $validated['branch_id'] ?? null,
            'status' => 'pending',
            'approved_by' => null,
            'approved_at' => null,
            'rejection_reason' => null,
        ]);

        return redirect()->route('business.revenue.show', [
            'business' => $business->slug,
            'income' => $income->id,
        ])->with('success', 'Other income updated and returned to pending approval.');
    }

    public function approve(Request $request, string $business, string $income)
    {
        abort_unless($request->user()?->can('revenue.approve'), 403);

        $business = $this->currentBusiness($request);
        $branchIds = $this->accessibleBranchIds($request, $business);

        $income = OtherIncome::query()
            ->where('business_id', $business->id)
            ->where(function ($query) use ($branchIds) {
                $query->whereNull('branch_id')->orWhereIn('branch_id', $branchIds);
            })
            ->findOrFail($income);

        abort_unless($income->status === 'pending', 422,
            'Only pending income entries can be approved.');

        $income->update([
            'status' => 'approved',
            'approved_by' => $request->user()->id,
            'approved_at' => now(),
            'rejection_reason' => null,
        ]);

        return back()->with('success', 'Other income approved successfully.');
    }

    public function reject(Request $request, string $business, string $income)
    {
        abort_unless($request->user()?->can('revenue.approve'), 403);

        $business = $this->currentBusiness($request);
        $branchIds = $this->accessibleBranchIds($request, $business);

        $income = OtherIncome::query()
            ->where('business_id', $business->id)
            ->where(function ($query) use ($branchIds) {
                $query->whereNull('branch_id')->orWhereIn('branch_id', $branchIds);
            })
            ->findOrFail($income);

        abort_unless($income->status === 'pending', 422,
            'Only pending income entries can be rejected.');

        $validated = $request->validate([
            'rejection_reason' => ['required', 'string', 'max:2000'],
        ]);

        $income->update([
            'status' => 'rejected',
            'approved_by' => null,
            'approved_at' => null,
            'rejection_reason' => $validated['rejection_reason'],
        ]);

        return back()->with('success', 'Other income rejected.');
    }

    public function destroy(Request $request, string $business, string $income)
    {
        abort_unless($request->user()?->can('revenue.delete'), 403);

        $business = $this->currentBusiness($request);
        $branchIds = $this->accessibleBranchIds($request, $business);

        $income = OtherIncome::query()
            ->where('business_id', $business->id)
            ->where(function ($query) use ($branchIds) {
                $query->whereNull('branch_id')->orWhereIn('branch_id', $branchIds);
            })
            ->findOrFail($income);

        abort_unless($income->status !== 'approved', 422,
            'Approved income entries cannot be archived because they are part of the financial record.');

        $income->delete();

        return redirect()->route('business.revenue.index', [
            'business' => $business->slug,
        ])->with('success', 'Other income archived successfully.');
    }
}
