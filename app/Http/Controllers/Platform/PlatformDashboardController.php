<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\Business;
use App\Models\BusinessSubscription;
use App\Models\Sale;
use App\Models\SubscriptionPayment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PlatformDashboardController extends Controller
{
    public function index(): View
    {
        $totalBusinesses = Business::count();

        $activeBusinesses = Business::where('is_active', true)->count();

        $inactiveBusinesses = Business::where('is_active', false)->count();

        $totalUsers = User::count();

        $businessOwners = User::whereHas('ownedBusinesses')->count();

        $completedSales = Sale::query()
            ->where('status', 'completed')
            ->whereHas('business')
            ->count();

        // Keep sales totals separate by currency.
        $salesByCurrency = DB::table('sales')
            ->join('businesses', 'businesses.id', '=', 'sales.business_id')
            ->whereNull('businesses.deleted_at')
            ->where('sales.status', 'completed')
            ->select(
                'businesses.currency',
                DB::raw('COUNT(sales.id) as sales_count'),
                DB::raw('SUM(sales.total_amount) as sales_value')
            )
            ->groupBy('businesses.currency')
            ->orderBy('businesses.currency')
            ->get();

        $recentBusinesses = Business::query()
            ->with('owner:id,name,email')
            ->latest()
            ->take(8)
            ->get();

        // Business application review counts.
        $businessApprovalCounts = Business::query()
            ->select('approval_status', DB::raw('COUNT(*) as total'))
            ->groupBy('approval_status')
            ->pluck('total', 'approval_status');

        $pendingBusinessApprovals = (int) ($businessApprovalCounts['pending'] ?? 0);
        $approvedBusinessApplications = (int) ($businessApprovalCounts['approved'] ?? 0);
        $rejectedBusinessApplications = (int) ($businessApprovalCounts['rejected'] ?? 0);

        // Subscription health counts, excluding deleted businesses.
        $subscriptionCounts = BusinessSubscription::query()
            ->whereHas('business')
            ->select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        $subscriptionHealth = [
            'pending' => (int) ($subscriptionCounts['pending'] ?? 0),
            'trialing' => (int) ($subscriptionCounts['trialing'] ?? 0),
            'active' => (int) ($subscriptionCounts['active'] ?? 0),
            'overdue' => (int) ($subscriptionCounts['overdue'] ?? 0),
            'expired' => (int) ($subscriptionCounts['expired'] ?? 0),
            'cancelled' => (int) ($subscriptionCounts['cancelled'] ?? 0),
            'suspended' => (int) ($subscriptionCounts['suspended'] ?? 0),
        ];

        // Payment review queue and recently approved payments.
        $pendingPaymentReviews = SubscriptionPayment::query()
            ->where('status', SubscriptionPayment::STATUS_PENDING)
            ->whereHas('business')
            ->count();

        $recentApprovedPayments = SubscriptionPayment::query()
            ->with('business:id,name')
            ->where('status', SubscriptionPayment::STATUS_APPROVED)
            ->whereHas('business')
            ->latest('updated_at')
            ->take(5)
            ->get();

        return view('platform.dashboard', compact(
            'totalBusinesses',
            'activeBusinesses',
            'inactiveBusinesses',
            'totalUsers',
            'businessOwners',
            'completedSales',
            'salesByCurrency',
            'recentBusinesses',
            'pendingBusinessApprovals',
            'approvedBusinessApplications',
            'rejectedBusinessApplications',
            'subscriptionHealth',
            'pendingPaymentReviews',
            'recentApprovedPayments'
        ));
    }
}
