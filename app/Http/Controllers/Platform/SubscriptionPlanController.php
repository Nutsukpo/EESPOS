<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\BillingAuditLog;
use App\Models\SubscriptionPlan;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SubscriptionPlanController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'currency' => ['nullable', 'string', 'size:3'],
            'interval' => ['nullable', Rule::in(['monthly', 'yearly'])],
            'status' => ['nullable', Rule::in(['all', 'active', 'inactive'])],
        ]);

        $plans = SubscriptionPlan::query()
            ->when($validated['search'] ?? null, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('slug', 'like', "%{$search}%");
                });
            })
            ->when($validated['currency'] ?? null, fn ($q, $currency) =>
                $q->where('currency', strtoupper($currency)))
            ->when($validated['interval'] ?? null, fn ($q, $interval) =>
                $q->where('billing_interval', $interval))
            ->when(($validated['status'] ?? 'all') !== 'all', fn ($q) =>
                $q->where('is_active', ($validated['status'] ?? 'all') === 'active'))
            ->orderBy('sort_order')
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        $statistics = [
            'total' => SubscriptionPlan::count(),
            'active' => SubscriptionPlan::where('is_active', true)->count(),
            'inactive' => SubscriptionPlan::where('is_active', false)->count(),
        ];

        return view('platform.subscription-plans.index', compact('plans', 'statistics'));
    }

    public function create(): View
    {
        return view('platform.subscription-plans.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validatedData($request);
        $validated['slug'] = Str::slug($validated['slug'] ?: $validated['name']);
        $validated['currency'] = strtoupper($validated['currency']);
        $this->ensureUniquePlanKey($validated, null);
        $validated['features'] = $this->decodeJson($validated['features_json'] ?? null);
        $validated['limits'] = $this->decodeJson($validated['limits_json'] ?? null);
        unset($validated['features_json'], $validated['limits_json']);

        $plan = DB::transaction(function () use ($request, $validated) {
            $plan = SubscriptionPlan::create($validated);

            $this->audit($request, 'subscription_plan.created', $plan, null, $plan->only([
                'name', 'slug', 'billing_interval', 'price', 'currency',
                'trial_days', 'features', 'limits', 'is_active', 'sort_order',
            ]));

            return $plan;
        });

        return redirect()->route('platform.subscription-plans.edit', $plan)
            ->with('success', 'Subscription plan created.');
    }

    public function edit(SubscriptionPlan $subscriptionPlan): View
    {
        return view('platform.subscription-plans.edit', ['plan' => $subscriptionPlan]);
    }

    public function update(Request $request, SubscriptionPlan $subscriptionPlan): RedirectResponse
    {
        $validated = $this->validatedData($request, $subscriptionPlan);
        $validated['slug'] = Str::slug($validated['slug'] ?: $validated['name']);
        $validated['currency'] = strtoupper($validated['currency']);
        $this->ensureUniquePlanKey($validated, $subscriptionPlan->id);
        $validated['features'] = $this->decodeJson($validated['features_json'] ?? null);
        $validated['limits'] = $this->decodeJson($validated['limits_json'] ?? null);
        unset($validated['features_json'], $validated['limits_json']);

        DB::transaction(function () use ($request, $subscriptionPlan, $validated) {
            $locked = SubscriptionPlan::whereKey($subscriptionPlan->id)
                ->lockForUpdate()->firstOrFail();

            $before = $locked->only([
                'name', 'slug', 'description', 'billing_interval', 'price',
                'currency', 'trial_days', 'features', 'limits', 'is_active', 'sort_order',
            ]);

            $locked->update($validated);

            $this->audit($request, 'subscription_plan.updated', $locked, $before,
                $locked->fresh()->only(array_keys($before)));
        });

        return redirect()->route('platform.subscription-plans.index')
            ->with('success', 'Subscription plan updated.');
    }

    public function updateStatus(Request $request, SubscriptionPlan $subscriptionPlan): RedirectResponse
    {
        $validated = $request->validate([
            'is_active' => ['required', 'boolean'],
        ]);

        DB::transaction(function () use ($request, $subscriptionPlan, $validated) {
            $locked = SubscriptionPlan::whereKey($subscriptionPlan->id)
                ->lockForUpdate()->firstOrFail();

            $old = (bool) $locked->is_active;
            $new = (bool) $validated['is_active'];

            if ($old === $new) {
                return;
            }

            $locked->update(['is_active' => $new]);

            $this->audit(
                $request,
                $new ? 'subscription_plan.activated' : 'subscription_plan.deactivated',
                $locked,
                ['is_active' => $old],
                ['is_active' => $new]
            );
        });

        return back()->with('success', 'Plan status updated.');
    }

    private function validatedData(Request $request, ?SubscriptionPlan $plan = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'slug' => ['nullable', 'string', 'max:120', 'regex:/^[A-Za-z0-9-]+$/'],
            'description' => ['nullable', 'string', 'max:2000'],
            'billing_interval' => ['required', Rule::in(['monthly', 'yearly'])],
            'price' => ['required', 'numeric', 'min:0', 'max:99999999999'],
            'currency' => ['required', 'string', 'size:3', 'alpha'],
            'trial_days' => ['required', 'integer', 'min:0', 'max:365'],
            'features_json' => ['nullable', 'json'],
            'limits_json' => ['nullable', 'json'],
            'is_active' => ['required', 'boolean'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:65535'],
        ]);
    }


    private function ensureUniquePlanKey(array $data, ?int $ignoreId): void
    {
        $query = SubscriptionPlan::query()
            ->where('slug', $data['slug'])
            ->where('currency', $data['currency'])
            ->where('billing_interval', $data['billing_interval']);

        if ($ignoreId !== null) {
            $query->whereKeyNot($ignoreId);
        }

        if ($query->exists()) {
            throw ValidationException::withMessages([
                'slug' => 'A plan with this slug, currency and billing interval already exists.',
            ]);
        }
    }

    private function decodeJson(?string $value): ?array
    {
        if ($value === null || trim($value) === '') {
            return null;
        }

        $decoded = json_decode($value, true);

        return is_array($decoded) ? $decoded : null;
    }

    private function audit(
        Request $request,
        string $action,
        SubscriptionPlan $plan,
        ?array $before,
        ?array $after
    ): void {
        BillingAuditLog::create([
            'platform_staff_id' => $request->user('platform')->id,
            'action' => $action,
            'target_type' => SubscriptionPlan::class,
            'target_id' => $plan->id,
            'before_values' => $before,
            'after_values' => $after,
            'ip_address' => $request->ip(),
            'user_agent' => substr((string) $request->userAgent(), 0, 5000),
        ]);
    }
}
