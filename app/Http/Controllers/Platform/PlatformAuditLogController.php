<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\BillingAuditLog;
use App\Models\PlatformAuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class PlatformAuditLogController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'source' => ['nullable', 'in:all,platform,billing'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);

        $search = $validated['search'] ?? null;
        $source = $validated['source'] ?? 'all';
        $from = $validated['from'] ?? null;
        $to = $validated['to'] ?? null;

        $platformLogs = collect();
        $billingLogs = collect();

        if ($source !== 'billing') {
            $platformLogs = PlatformAuditLog::query()
                ->with(['actor:id,name,email', 'staffActor:id,name,email'])
                ->when($from, fn ($q) => $q->whereDate('created_at', '>=', $from))
                ->when($to, fn ($q) => $q->whereDate('created_at', '<=', $to))
                ->when($search, function ($q) use ($search) {
                    $q->where(function ($inner) use ($search) {
                        $inner->where('action', 'like', "%{$search}%")
                            ->orWhere('target_type', 'like', "%{$search}%")
                            ->orWhere('ip_address', 'like', "%{$search}%")
                            ->orWhereHas('actor', fn ($actor) =>
                                $actor->where('name', 'like', "%{$search}%")
                                    ->orWhere('email', 'like', "%{$search}%")
                            )
                            ->orWhereHas('staffActor', fn ($staff) =>
                                $staff->where('name', 'like', "%{$search}%")
                                    ->orWhere('email', 'like', "%{$search}%")
                            );
                    });
                })
                ->latest()
                ->take(250)
                ->get()
                ->map(fn ($log) => [
                    'id' => 'platform-' . $log->id,
                    'source' => 'Platform',
                    'action' => $log->action,
                    'target_type' => $log->target_type,
                    'target_id' => $log->target_id,
                    'actor' => $log->staffActor?->name ?? $log->actor?->name ?? 'System / former user',
                    'actor_email' => $log->staffActor?->email ?? $log->actor?->email,
                    'business' => null,
                    'before' => $log->before_values,
                    'after' => $log->after_values,
                    'ip_address' => $log->ip_address,
                    'created_at' => $log->created_at,
                ]);
        }

        if ($source !== 'platform') {
            $billingLogs = BillingAuditLog::query()
                ->with(['actor:id,name,email', 'staffActor:id,name,email', 'business:id,name'])
                ->when($from, fn ($q) => $q->whereDate('created_at', '>=', $from))
                ->when($to, fn ($q) => $q->whereDate('created_at', '<=', $to))
                ->when($search, function ($q) use ($search) {
                    $q->where(function ($inner) use ($search) {
                        $inner->where('action', 'like', "%{$search}%")
                            ->orWhere('target_type', 'like', "%{$search}%")
                            ->orWhere('ip_address', 'like', "%{$search}%")
                            ->orWhereHas('actor', fn ($actor) =>
                                $actor->where('name', 'like', "%{$search}%")
                                    ->orWhere('email', 'like', "%{$search}%")
                            )
                            ->orWhereHas('staffActor', fn ($staff) =>
                                $staff->where('name', 'like', "%{$search}%")
                                    ->orWhere('email', 'like', "%{$search}%")
                            )
                            ->orWhereHas('business', fn ($business) =>
                                $business->where('name', 'like', "%{$search}%")
                            );
                    });
                })
                ->latest()
                ->take(250)
                ->get()
                ->map(fn ($log) => [
                    'id' => 'billing-' . $log->id,
                    'source' => 'Billing',
                    'action' => $log->action,
                    'target_type' => $log->target_type,
                    'target_id' => $log->target_id,
                    'actor' => $log->staffActor?->name ?? $log->actor?->name ?? 'System / former user',
                    'actor_email' => $log->staffActor?->email ?? $log->actor?->email,
                    'business' => $log->business?->name,
                    'before' => $log->before_values,
                    'after' => $log->after_values,
                    'ip_address' => $log->ip_address,
                    'created_at' => $log->created_at,
                ]);
        }

        $logs = $platformLogs->concat($billingLogs)
            ->sortByDesc('created_at')
            ->values();

        $page = max(1, (int) $request->query('page', 1));
        $perPage = 30;

        $paginatedLogs = new \Illuminate\Pagination\LengthAwarePaginator(
            $logs->forPage($page, $perPage)->values(),
            $logs->count(),
            $perPage,
            $page,
            [
                'path' => $request->url(),
                'query' => $request->query(),
            ]
        );

        return view('platform.audit-logs.index', [
            'logs' => $paginatedLogs,
            'search' => $search,
            'source' => $source,
            'from' => $from,
            'to' => $to,
            'totalLogs' => $logs->count(),
        ]);
    }
}
