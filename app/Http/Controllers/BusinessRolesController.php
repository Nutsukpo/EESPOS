<?php

namespace App\Http\Controllers;

use App\Models\Business;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class BusinessRolesController extends Controller
{
    private const STANDARD_ROLES = [
        'Owner',
        'Manager',
        'Cashier',
        'Inventory Officer',
    ];

    public function index(Request $request, Business $business): View
    {
        abort_unless($request->user()->can('settings.view'), 403);

        $registrar = app(PermissionRegistrar::class);
        $previousTeamId = $registrar->getPermissionsTeamId();

        try {
            $registrar->setPermissionsTeamId($business->id);

            $roles = Role::query()
                ->where('business_id', $business->id)
                ->where('guard_name', 'web')
                ->with('permissions')
                ->orderByRaw("CASE WHEN name = 'Owner' THEN 0 ELSE 1 END")
                ->orderBy('name')
                ->get();

            $permissions = Permission::query()
                ->where('guard_name', 'web')
                ->orderBy('name')
                ->get();

            $assignedRoleCounts = DB::table('model_has_roles')
                ->select('role_id', DB::raw('COUNT(*) as assigned_count'))
                ->where('business_id', $business->id)
                ->where('model_type', User::class)
                ->groupBy('role_id')
                ->pluck('assigned_count', 'role_id');
        } finally {
            $registrar->setPermissionsTeamId($previousTeamId);
        }

        return view('businesses.roles.index', [
            'business' => $business,
            'roles' => $roles,
            'permissions' => $permissions,
            'assignedRoleCounts' => $assignedRoleCounts,
            'canManageRoles' => $request->user()->can('settings.manage'),
            'standardRoles' => self::STANDARD_ROLES,
        ]);
    }

    public function store(Request $request, Business $business)
    {
        abort_unless($request->user()->can('settings.manage'), 403);

        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:100',
                Rule::notIn(self::STANDARD_ROLES),
                Rule::unique('roles', 'name')
                    ->where('business_id', $business->id)
                    ->where('guard_name', 'web'),
            ],
            'permission_ids' => ['nullable', 'array'],
            'permission_ids.*' => [
                'integer',
                Rule::exists('permissions', 'id')->where('guard_name', 'web'),
            ],
        ]);

        $registrar = app(PermissionRegistrar::class);
        $previousTeamId = $registrar->getPermissionsTeamId();

        try {
            $registrar->setPermissionsTeamId($business->id);

            DB::transaction(function () use ($business, $validated) {
                $role = Role::create([
                    'name' => trim($validated['name']),
                    'guard_name' => 'web',
                    'business_id' => $business->id,
                ]);

                $permissions = Permission::query()
                    ->where('guard_name', 'web')
                    ->whereIn('id', $validated['permission_ids'] ?? [])
                    ->get();

                $role->syncPermissions($permissions);
            });
        } finally {
            $registrar->setPermissionsTeamId($previousTeamId);
            $registrar->forgetCachedPermissions();
        }

        return redirect()
            ->route('business.roles.index', ['business' => $business->slug])
            ->with('success', 'Role created successfully.');
    }

    public function update(Request $request, Business $business, Role $role)
    {
        abort_unless($request->user()->can('settings.manage'), 403);
        abort_unless(
            (int) $role->business_id === (int) $business->id
                && $role->guard_name === 'web',
            404
        );
        abort_if($role->name === 'Owner', 403, 'The Owner role is protected.');

        $isStandardRole = in_array($role->name, self::STANDARD_ROLES, true);

        $rules = [
            'permission_ids' => ['nullable', 'array'],
            'permission_ids.*' => [
                'integer',
                Rule::exists('permissions', 'id')->where('guard_name', 'web'),
            ],
        ];

        if (!$isStandardRole) {
            $rules['name'] = [
                'required',
                'string',
                'max:100',
                Rule::notIn(self::STANDARD_ROLES),
                Rule::unique('roles', 'name')
                    ->where('business_id', $business->id)
                    ->where('guard_name', 'web')
                    ->ignore($role->id),
            ];
        }

        $validated = $request->validate($rules);

        $registrar = app(PermissionRegistrar::class);
        $previousTeamId = $registrar->getPermissionsTeamId();

        try {
            $registrar->setPermissionsTeamId($business->id);

            DB::transaction(function () use ($role, $validated, $isStandardRole) {
                if (!$isStandardRole) {
                    $role->name = trim($validated['name']);
                    $role->save();
                }

                $permissions = Permission::query()
                    ->where('guard_name', 'web')
                    ->whereIn('id', $validated['permission_ids'] ?? [])
                    ->get();

                $role->syncPermissions($permissions);
            });
        } finally {
            $registrar->setPermissionsTeamId($previousTeamId);
            $registrar->forgetCachedPermissions();
        }

        return redirect()
            ->route('business.roles.index', ['business' => $business->slug])
            ->with('success', 'Role permissions updated successfully.');
    }

    public function destroy(Request $request, Business $business, Role $role)
    {
        abort_unless($request->user()->can('settings.manage'), 403);
        abort_unless(
            (int) $role->business_id === (int) $business->id
                && $role->guard_name === 'web',
            404
        );

        abort_if(
            in_array($role->name, self::STANDARD_ROLES, true),
            403,
            'Standard business roles cannot be deleted.'
        );

        $registrar = app(PermissionRegistrar::class);
        $previousTeamId = $registrar->getPermissionsTeamId();

        try {
            $registrar->setPermissionsTeamId($business->id);

            $isAssigned = DB::table('model_has_roles')
                ->where('role_id', $role->id)
                ->where('business_id', $business->id)
                ->where('model_type', User::class)
                ->exists();

            abort_if(
                $isAssigned,
                422,
                'This role is assigned to staff. Reassign those staff members before deleting it.'
            );

            $role->delete();
        } finally {
            $registrar->setPermissionsTeamId($previousTeamId);
            $registrar->forgetCachedPermissions();
        }

        return redirect()
            ->route('business.roles.index', ['business' => $business->slug])
            ->with('success', 'Role deleted successfully.');
    }
}
