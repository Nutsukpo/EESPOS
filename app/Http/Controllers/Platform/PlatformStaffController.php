<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\PlatformAuditLog;
use App\Models\PlatformStaff;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PlatformStaffController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'status' => ['nullable', 'in:all,active,inactive'],
        ]);

        $search = $validated['search'] ?? null;
        $status = $validated['status'] ?? 'all';

        $staff = PlatformStaff::query()
            ->when($search, fn ($query) => $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            }))
            ->when($status === 'active', fn ($query) => $query->where('is_active', true))
            ->when($status === 'inactive', fn ($query) => $query->where('is_active', false))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('platform.staff.index', compact('staff', 'search', 'status'));
    }

    public function create(): View
    {
        return view('platform.staff.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge([
            'email' => strtolower(trim((string) $request->input('email'))),
        ]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:platform_staff,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $staff = DB::transaction(function () use ($validated, $request) {
            $staff = PlatformStaff::create([
                'name' => trim($validated['name']),
                'email' => strtolower(trim($validated['email'])),
                'password' => $validated['password'],
                'is_active' => true,
            ]);

            $this->audit($request, 'platform_staff.created', $staff, null, [
                'name' => $staff->name,
                'email' => $staff->email,
                'is_active' => true,
            ]);

            return $staff;
        });

        return redirect()->route('platform.users.edit', $staff)
            ->with('success', 'Internal administrator created successfully.');
    }

    public function edit(PlatformStaff $platformStaff): View
    {
        return view('platform.staff.edit', compact('platformStaff'));
    }

    public function update(Request $request, PlatformStaff $platformStaff): RedirectResponse
    {
        $request->merge([
            'email' => strtolower(trim((string) $request->input('email'))),
        ]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('platform_staff', 'email')->ignore($platformStaff->id),
            ],
        ]);

        $before = [
            'name' => $platformStaff->name,
            'email' => $platformStaff->email,
        ];

        $platformStaff->update([
            'name' => trim($validated['name']),
            'email' => strtolower(trim($validated['email'])),
        ]);

        $after = [
            'name' => $platformStaff->name,
            'email' => $platformStaff->email,
        ];

        if ($before !== $after) {
            $this->audit($request, 'platform_staff.updated', $platformStaff, $before, $after);
        }

        return back()->with('success', 'Administrator details updated successfully.');
    }

    public function updateStatus(Request $request, PlatformStaff $platformStaff): RedirectResponse
    {
        $validated = $request->validate([
            'is_active' => ['required', 'boolean'],
        ]);

        $actor = $request->user('platform');
        $activate = (bool) $validated['is_active'];

        if (!$activate && (int) $actor->id === (int) $platformStaff->id) {
            return back()->withErrors([
                'status' => 'You cannot deactivate your own administrator account.',
            ]);
        }

        $result = DB::transaction(function () use ($request, $platformStaff, $activate) {
            $target = PlatformStaff::query()
                ->whereKey($platformStaff->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($target->is_active === $activate) {
                return 'unchanged';
            }

            if (!$activate) {
                $activeCount = PlatformStaff::query()
                    ->where('is_active', true)
                    ->lockForUpdate()
                    ->count();

                if ($activeCount <= 1) {
                    return 'last_active';
                }
            }

            $before = ['is_active' => $target->is_active];
            $target->update(['is_active' => $activate]);

            $this->audit(
                $request,
                $activate ? 'platform_staff.activated' : 'platform_staff.deactivated',
                $target,
                $before,
                ['is_active' => $activate]
            );

            return 'updated';
        });

        if ($result === 'last_active') {
            return back()->withErrors([
                'status' => 'The last active administrator cannot be deactivated.',
            ]);
        }

        return back()->with(
            'success',
            $result === 'unchanged'
                ? 'No account status change was needed.'
                : ($activate ? 'Administrator account activated.' : 'Administrator account deactivated.')
        );
    }

    public function updatePassword(Request $request, PlatformStaff $platformStaff): RedirectResponse
    {
        $validated = $request->validate([
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $platformStaff->update(['password' => $validated['password']]);

        $this->audit(
            $request,
            'platform_staff.password_changed',
            $platformStaff,
            null,
            ['password_changed' => true]
        );

        return back()->with('success', 'Administrator password changed successfully.');
    }

    private function audit(
        Request $request,
        string $action,
        PlatformStaff $target,
        ?array $before,
        ?array $after
    ): void {
        PlatformAuditLog::create([
            'platform_staff_id' => $request->user('platform')->id,
            'action' => $action,
            'target_type' => PlatformStaff::class,
            'target_id' => $target->id,
            'before_values' => $before,
            'after_values' => $after,
            'ip_address' => $request->ip(),
            'user_agent' => substr((string) $request->userAgent(), 0, 1000),
        ]);
    }
}
