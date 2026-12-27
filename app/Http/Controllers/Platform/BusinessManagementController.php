<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\Business;
use App\Models\PlatformAuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;

class BusinessManagementController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'status' => ['nullable', Rule::in(['all', 'active', 'suspended'])],
            'approval' => ['nullable', Rule::in(['all', 'pending', 'approved', 'rejected'])],
        ]);

        $businesses = Business::query()
            ->with('owner:id,name,email')
            ->withCount(['branches', 'users'])
            ->withCount(['sales as completed_sales_count' => function ($query) {
                $query->where('status', 'completed');
            }])
            ->when($validated['search'] ?? null, function ($query, $search) {
                $query->where(function ($businessQuery) use ($search) {
                    $businessQuery
                        ->where('name', 'like', "%{$search}%")
                        ->orWhere('slug', 'like', "%{$search}%")
                        ->orWhereHas('owner', function ($ownerQuery) use ($search) {
                            $ownerQuery
                                ->where('name', 'like', "%{$search}%")
                                ->orWhere('email', 'like', "%{$search}%");
                        });
                });
            })
            ->when(($validated['status'] ?? 'all') !== 'all', function ($query) use ($validated) {
                $query->where(
                    'is_active',
                    ($validated['status'] ?? 'all') === 'active'
                );
            })
            ->when(($validated['approval'] ?? 'all') !== 'all', function ($query) use ($validated) {
                $query->where('approval_status', $validated['approval']);
            })
            ->withSum(['sales as completed_sales_value' => function ($query) {
                $query->where('status', 'completed');
            }], 'total_amount')
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $statistics = [
            'total' => Business::count(),
            'active' => Business::where('is_active', true)->count(),
            'suspended' => Business::where('is_active', false)->count(),
        ];

        return view('platform.businesses.index', compact(
            'businesses',
            'statistics'
        ));
    }

    public function show(Business $business): View
    {
        $business->load([
            'owner:id,name,email',
            'branches' => fn ($query) => $query->orderBy('name'),
            'users' => fn ($query) => $query->orderBy('name'),
        ]);

        $salesByCurrency = $business->sales()
            ->where('status', 'completed')
            ->selectRaw('COUNT(*) as sales_count, SUM(total_amount) as sales_value')
            ->first();

        $recentSales = $business->sales()
            ->with('cashier:id,name')
            ->latest('sold_at')
            ->take(10)
            ->get();

        $auditLogs = PlatformAuditLog::query()
            ->with('actor:id,name,email')
            ->where('target_type', Business::class)
            ->where('target_id', $business->id)
            ->latest()
            ->take(10)
            ->get();

        return view('platform.businesses.show', compact(
            'business',
            'salesByCurrency',
            'recentSales',
            'auditLogs'
        ));
    }


    public function approve(Request $request, Business $business): RedirectResponse
    {
        DB::transaction(function () use ($request, $business) {
            $locked = Business::query()
                ->whereKey($business->id)
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless(
                $locked->approval_status === 'pending',
                409,
                'Only pending business applications can be approved.'
            );

            $before = [
                'approval_status' => $locked->approval_status,
                'approval_rejection_reason' => $locked->approval_rejection_reason,
            ];

            $locked->update([
                'approval_status' => 'approved',
                'approval_rejection_reason' => null,
                'approved_at' => now(),
                'rejected_at' => null,
            ]);

            PlatformAuditLog::create([
                'platform_staff_id' => $request->user('platform')->id,
                'action' => 'business.approved',
                'target_type' => Business::class,
                'target_id' => $locked->id,
                'before_values' => $before,
                'after_values' => [
                    'approval_status' => 'approved',
                ],
                'ip_address' => $request->ip(),
                'user_agent' => substr((string) $request->userAgent(), 0, 5000),
            ]);
        });

        return redirect()
            ->route('platform.businesses.show', $business)
            ->with('success', 'Business application approved. The owner can now access Subscription & Billing.');
    }

    public function reject(Request $request, Business $business): RedirectResponse
    {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:10', 'max:1000'],
        ]);

        DB::transaction(function () use ($request, $business, $validated) {
            $locked = Business::query()
                ->whereKey($business->id)
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless(
                $locked->approval_status === 'pending',
                409,
                'Only pending business applications can be rejected.'
            );

            $before = [
                'approval_status' => $locked->approval_status,
                'approval_rejection_reason' => $locked->approval_rejection_reason,
            ];

            $locked->update([
                'approval_status' => 'rejected',
                'approval_rejection_reason' => $validated['reason'],
                'rejected_at' => now(),
                'approved_at' => null,
            ]);

            PlatformAuditLog::create([
                'platform_staff_id' => $request->user('platform')->id,
                'action' => 'business.rejected',
                'target_type' => Business::class,
                'target_id' => $locked->id,
                'before_values' => $before,
                'after_values' => [
                    'approval_status' => 'rejected',
                    'reason' => $validated['reason'],
                ],
                'ip_address' => $request->ip(),
                'user_agent' => substr((string) $request->userAgent(), 0, 5000),
            ]);
        });

        return redirect()
            ->route('platform.businesses.show', $business)
            ->with('success', 'Business application rejected. The owner can correct the details and resubmit.');
    }

    public function updateStatus(Request $request, Business $business): RedirectResponse
    {
        $validated = $request->validate([
            'is_active' => ['required', 'boolean'],
            'reason' => ['nullable', 'string', 'max:1000'],
        ]);

        $newStatus = (bool) $validated['is_active'];

        DB::transaction(function () use ($request, $business, $newStatus, $validated) {
            $lockedBusiness = Business::query()
                ->whereKey($business->id)
                ->lockForUpdate()
                ->firstOrFail();

            $oldStatus = (bool) $lockedBusiness->is_active;

            if ($oldStatus === $newStatus) {
                return;
            }

            $lockedBusiness->update([
                'is_active' => $newStatus,
            ]);

            PlatformAuditLog::create([
                'platform_staff_id' => $request->user('platform')->id,
                'action' => $newStatus
                    ? 'business.activated'
                    : 'business.suspended',
                'target_type' => Business::class,
                'target_id' => $lockedBusiness->id,
                'before_values' => [
                    'is_active' => $oldStatus,
                ],
                'after_values' => [
                    'is_active' => $newStatus,
                    'reason' => $validated['reason'] ?? null,
                ],
                'ip_address' => $request->ip(),
                'user_agent' => substr(
                    (string) $request->userAgent(),
                    0,
                    5000
                ),
            ]);
        });

        return redirect()
            ->route('platform.businesses.show', $business)
            ->with(
                'success',
                $newStatus
                    ? 'Business access has been activated.'
                    : 'Business has been suspended.'
            );
    }
}
