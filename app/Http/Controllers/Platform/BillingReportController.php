<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\SubscriptionPayment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class BillingReportController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'currency' => ['nullable', 'string', 'size:3'],
            'status' => ['nullable', 'in:all,pending,approved,rejected,failed,cancelled,refunded'],
        ]);

        $from = $validated['from'] ?? now()->startOfMonth()->toDateString();
        $to = $validated['to'] ?? now()->toDateString();
        $currency = isset($validated['currency']) ? strtoupper($validated['currency']) : null;
        $status = $validated['status'] ?? 'all';

        $base = SubscriptionPayment::query()
            ->whereDate('created_at', '>=', $from)
            ->whereDate('created_at', '<=', $to)
            ->when($currency, fn ($q) => $q->where('currency', $currency))
            ->when($status !== 'all', fn ($q) => $q->where('status', $status));

        $payments = (clone $base)
            ->with(['business:id,name,slug', 'subscription:id,plan_name'])
            ->latest()
            ->paginate(25)
            ->withQueryString();

        // Only approved payments count as subscription revenue.
        // Keep currencies separate; never add unlike currencies together.
        $revenueByCurrency = SubscriptionPayment::query()
            ->select('currency', DB::raw('COUNT(*) as payment_count'), DB::raw('SUM(amount) as revenue'))
            ->where('status', 'approved')
            ->whereNotNull('paid_at')
            ->whereDate('paid_at', '>=', $from)
            ->whereDate('paid_at', '<=', $to)
            ->when($currency, fn ($q) => $q->where('currency', $currency))
            ->groupBy('currency')
            ->orderBy('currency')
            ->get();

        $statusCounts = (clone $base)
            ->select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        $approvedCount = (int) ($statusCounts['approved'] ?? 0);
        $pendingCount = (int) ($statusCounts['pending'] ?? 0);
        $rejectedCount = (int) ($statusCounts['rejected'] ?? 0);
        $totalPayments = (clone $base)->count();

        $currencies = SubscriptionPayment::query()
            ->select('currency')
            ->distinct()
            ->orderBy('currency')
            ->pluck('currency');

        return view('platform.billing-reports.index', compact(
            'payments',
            'revenueByCurrency',
            'statusCounts',
            'approvedCount',
            'pendingCount',
            'rejectedCount',
            'totalPayments',
            'from',
            'to',
            'currency',
            'status',
            'currencies'
        ));
    }
}
