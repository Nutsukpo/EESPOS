<?php

namespace App\Http\Controllers;

use App\Models\Business;
use App\Models\PlatformAuditLog;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class BusinessApprovalController extends Controller
{
    private function ownerBusiness(Request $request): Business
    {
        $business = $request->attributes->get('current_business');

        abort_unless($business instanceof Business, 404);
        abort_unless(
            (int) $business->owner_id === (int) $request->user()->id,
            403
        );

        return $business;
    }

    public function show(Request $request): View
    {
        $business = $this->ownerBusiness($request);

        return view('businesses.approval-status', compact('business'));
    }

    public function resubmit(Request $request): RedirectResponse
    {
        $business = $this->ownerBusiness($request);

        DB::transaction(function () use ($request, $business) {
            $locked = Business::query()
                ->whereKey($business->id)
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless($locked->approval_status === 'rejected', 403);

            $before = [
                'approval_status' => $locked->approval_status,
                'approval_rejection_reason' => $locked->approval_rejection_reason,
            ];

            $locked->update([
                'approval_status' => 'pending',
                'approval_rejection_reason' => null,
                'rejected_at' => null,
                'resubmitted_at' => now(),
            ]);

            PlatformAuditLog::create([
                'actor_id' => $request->user()->id,
                'action' => 'business.resubmitted',
                'target_type' => Business::class,
                'target_id' => $locked->id,
                'before_values' => $before,
                'after_values' => [
                    'approval_status' => 'pending',
                ],
                'ip_address' => $request->ip(),
                'user_agent' => substr((string) $request->userAgent(), 0, 5000),
            ]);
        });

        return redirect()
            ->route('business.approval.show', ['business' => $business->slug])
            ->with('success', 'Your business has been resubmitted for approval.');
    }
}
