<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\Business;
use App\Models\Expense;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ExpenseController extends Controller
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

    private function expenseQuery(Request $request, Business $business)
    {
        $branchIds = $this->accessibleBranches($request, $business)->pluck('id');

        return Expense::query()
            ->where('business_id', $business->id)
            ->where(function ($query) use ($branchIds) {
                $query->whereNull('branch_id');

                if ($branchIds->isNotEmpty()) {
                    $query->orWhereIn('branch_id', $branchIds);
                }
            });
    }

    private function validateBranch(Request $request, Business $business, $branchId): void
    {
        if ($branchId === null || $branchId === '') {
            return;
        }

        $allowed = $this->accessibleBranches($request, $business)
            ->whereKey($branchId)
            ->exists();

        abort_unless($allowed, 403, 'You do not have access to that branch.');
    }

    public function index(Request $request, string $business)
    {
        abort_unless($request->user()?->can('expenses.view'), 403);

        $business = $this->currentBusiness($request);
        $branches = $this->accessibleBranches($request, $business)->get();
        $search = trim($request->input('search', ''));
        $status = $request->input('status', 'all');
        $branchId = $request->input('branch_id', 'all');
        $dateFrom = $request->input('date_from');
        $dateTo = $request->input('date_to');

        $query = $this->expenseQuery($request, $business)
            ->with(['branch', 'creator', 'approver']);

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('category', 'like', "%{$search}%")
                    ->orWhere('paid_to', 'like', "%{$search}%")
                    ->orWhere('reference', 'like', "%{$search}%");
            });
        }

        if (in_array($status, ['pending', 'approved', 'rejected'], true)) {
            $query->where('status', $status);
        } else {
            $status = 'all';
        }

        if ($branchId !== 'all') {
            if ($branchId === '') {
                $query->whereNull('branch_id');
            } else {
                $this->validateBranch($request, $business, $branchId);
                $query->where('branch_id', $branchId);
            }
        }

        if ($dateFrom) {
            $query->whereDate('expense_date', '>=', $dateFrom);
        }

        if ($dateTo) {
            $query->whereDate('expense_date', '<=', $dateTo);
        }

        $statisticsQuery = clone $query;

        $statistics = [
            'count' => (clone $statisticsQuery)->count(),
            'pending' => (clone $statisticsQuery)->where('status', 'pending')->count(),
            'approved_total' => (clone $statisticsQuery)->where('status', 'approved')->sum('amount'),
            'rejected' => (clone $statisticsQuery)->where('status', 'rejected')->count(),
        ];

        $expenses = $query->orderByDesc('expense_date')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('businesses.expenses.index', compact(
            'business', 'branches', 'expenses', 'statistics', 'search',
            'status', 'branchId', 'dateFrom', 'dateTo'
        ));
    }

    public function create(Request $request, string $business)
    {
        abort_unless($request->user()?->can('expenses.create'), 403);

        $business = $this->currentBusiness($request);
        $branches = $this->accessibleBranches($request, $business)->get();

        return view('businesses.expenses.create', compact('business', 'branches'));
    }

    public function store(Request $request, string $business)
    {
        abort_unless($request->user()?->can('expenses.create'), 403);

        $business = $this->currentBusiness($request);

        $validated = $request->validate([
            'branch_id' => ['nullable', 'integer'],
            'title' => ['required', 'string', 'max:255'],
            'category' => ['required', 'string', 'max:100'],
            'amount' => ['required', 'numeric', 'gt:0', 'max:99999999999'],
            'expense_date' => ['required', 'date'],
            'payment_method' => ['nullable', 'string', 'max:100'],
            'paid_to' => ['nullable', 'string', 'max:255'],
            'reference' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'receipt' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ]);

        $this->validateBranch($request, $business, $validated['branch_id'] ?? null);

        $receiptPath = $request->hasFile('receipt')
            ? $request->file('receipt')->store('expenses/' . $business->id, 'public')
            : null;

        $expense = Expense::create([
            'business_id' => $business->id,
            'branch_id' => $validated['branch_id'] ?? null,
            'created_by' => $request->user()->id,
            'title' => $validated['title'],
            'category' => $validated['category'],
            'amount' => $validated['amount'],
            'expense_date' => $validated['expense_date'],
            'payment_method' => $validated['payment_method'] ?? null,
            'paid_to' => $validated['paid_to'] ?? null,
            'reference' => $validated['reference'] ?? null,
            'description' => $validated['description'] ?? null,
            'receipt_path' => $receiptPath,
            'status' => 'pending',
        ]);

        return redirect()->route('business.expenses.show', [
            'business' => $business->slug,
            'expense' => $expense->id,
        ])->with('success', 'Expense submitted and is awaiting approval.');
    }

    public function show(Request $request, string $business, string $expense)
    {
        abort_unless($request->user()?->can('expenses.view'), 403);

        $business = $this->currentBusiness($request);

        $expense = $this->expenseQuery($request, $business)
            ->with(['branch', 'creator', 'approver'])
            ->findOrFail($expense);

        return view('businesses.expenses.show', compact('business', 'expense'));
    }

    public function edit(Request $request, string $business, string $expense)
    {
        abort_unless($request->user()?->can('expenses.edit'), 403);

        $business = $this->currentBusiness($request);
        $expense = $this->expenseQuery($request, $business)->findOrFail($expense);
        $branches = $this->accessibleBranches($request, $business)->get();

        return view('businesses.expenses.edit', compact('business', 'expense', 'branches'));
    }

    public function update(Request $request, string $business, string $expense)
    {
        abort_unless($request->user()?->can('expenses.edit'), 403);

        $business = $this->currentBusiness($request);
        $expense = $this->expenseQuery($request, $business)->findOrFail($expense);

        $validated = $request->validate([
            'branch_id' => ['nullable', 'integer'],
            'title' => ['required', 'string', 'max:255'],
            'category' => ['required', 'string', 'max:100'],
            'amount' => ['required', 'numeric', 'gt:0', 'max:99999999999'],
            'expense_date' => ['required', 'date'],
            'payment_method' => ['nullable', 'string', 'max:100'],
            'paid_to' => ['nullable', 'string', 'max:255'],
            'reference' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'receipt' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ]);

        $this->validateBranch($request, $business, $validated['branch_id'] ?? null);

        $oldReceiptPath = $expense->receipt_path;

        $newReceiptPath = $request->hasFile('receipt')
            ? $request->file('receipt')->store('expenses/' . $business->id, 'public')
            : $oldReceiptPath;

        $expense->update([
            'branch_id' => $validated['branch_id'] ?? null,
            'title' => $validated['title'],
            'category' => $validated['category'],
            'amount' => $validated['amount'],
            'expense_date' => $validated['expense_date'],
            'payment_method' => $validated['payment_method'] ?? null,
            'paid_to' => $validated['paid_to'] ?? null,
            'reference' => $validated['reference'] ?? null,
            'description' => $validated['description'] ?? null,
            'receipt_path' => $newReceiptPath,
            'status' => 'pending',
            'approved_by' => null,
            'approved_at' => null,
            'rejection_reason' => null,
        ]);

        if ($request->hasFile('receipt') && $oldReceiptPath) {
            Storage::disk('public')->delete($oldReceiptPath);
        }

        return redirect()->route('business.expenses.show', [
            'business' => $business->slug,
            'expense' => $expense->id,
        ])->with('success', 'Expense updated and returned to pending approval.');
    }

    public function approve(Request $request, string $business, string $expense)
    {
        abort_unless($request->user()?->can('expenses.approve'), 403);

        $business = $this->currentBusiness($request);
        $expense = $this->expenseQuery($request, $business)->findOrFail($expense);

        abort_unless($expense->status === 'pending', 422,
            'Only pending expenses can be approved.');

        $expense->update([
            'status' => 'approved',
            'approved_by' => $request->user()->id,
            'approved_at' => now(),
            'rejection_reason' => null,
        ]);

        return back()->with('success', 'Expense approved successfully.');
    }

    public function reject(Request $request, string $business, string $expense)
    {
        abort_unless($request->user()?->can('expenses.approve'), 403);

        $business = $this->currentBusiness($request);
        $expense = $this->expenseQuery($request, $business)->findOrFail($expense);

        abort_unless($expense->status === 'pending', 422,
            'Only pending expenses can be rejected.');

        $validated = $request->validate([
            'rejection_reason' => ['required', 'string', 'max:2000'],
        ]);

        $expense->update([
            'status' => 'rejected',
            'approved_by' => null,
            'approved_at' => null,
            'rejection_reason' => $validated['rejection_reason'],
        ]);

        return back()->with('success', 'Expense rejected.');
    }

    public function destroy(Request $request, string $business, string $expense)
    {
        abort_unless($request->user()?->can('expenses.delete'), 403);

        $business = $this->currentBusiness($request);
        $expense = $this->expenseQuery($request, $business)->findOrFail($expense);

        abort_unless($expense->status !== 'approved', 422,
            'Approved expenses cannot be archived because they are part of the financial record.');

        $expense->delete();

        return redirect()->route('business.expenses.index', [
            'business' => $business->slug,
        ])->with('success', 'Expense archived successfully.');
    }
}
