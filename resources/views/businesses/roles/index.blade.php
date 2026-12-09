@extends('layouts.app')

@section('title', 'Roles & Permissions')
@section('page-heading', 'Roles & Permissions')

@push('styles')
<style>
    .roles-page { max-width: 1400px; margin: 0 auto; padding-bottom: 40px; color: #17251d; font-family: Inter, sans-serif; }
    .roles-header { display:flex; justify-content:space-between; align-items:center; gap:18px; flex-wrap:wrap; margin-bottom:24px; }
    .roles-header h2 { font-size:23px; font-weight:800; margin:0 0 5px; }
    .roles-header p { color:#718078; font-size:13px; margin:0; }
    .roles-panel { background:#fff; border:1px solid #e4ebe6; border-radius:14px; margin-bottom:20px; overflow:hidden; }
    .roles-panel-header { padding:19px 22px; border-bottom:1px solid #edf1ee; }
    .roles-panel-header h5 { font-size:15px; font-weight:800; margin:0 0 4px; }
    .roles-panel-header p { font-size:12px; color:#718078; margin:0; }
    .roles-grid { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:16px; padding:20px; }
    .role-card { border:1px solid #e4ebe6; border-radius:12px; overflow:hidden; }
    .role-card-header { display:flex; justify-content:space-between; align-items:flex-start; gap:12px; padding:16px; background:#f8faf8; border-bottom:1px solid #edf1ee; }
    .role-card-header h4 { margin:0 0 5px; font-size:15px; font-weight:800; }
    .role-card-header p { margin:0; color:#718078; font-size:11px; }
    .role-tag { display:inline-flex; border-radius:20px; padding:5px 9px; background:#eaf3ed; color:#28634a; font-size:10px; font-weight:800; white-space:nowrap; }
    .role-tag.protected { background:#fff1e8; color:#a45b24; }
    .role-body { padding:16px; }
    .permission-group { margin-bottom:15px; }
    .permission-group:last-child { margin-bottom:0; }
    .permission-group h6 { color:#52645a; font-size:10px; font-weight:900; text-transform:uppercase; letter-spacing:.5px; margin:0 0 9px; padding-bottom:7px; border-bottom:1px solid #edf1ee; }
    .permission-list { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:9px 12px; }
    .permission-item { display:flex; align-items:flex-start; gap:8px; color:#425348; font-size:11px; line-height:1.4; }
    .permission-item input { accent-color:#28634a; margin-top:2px; }
    .permission-item input:disabled { opacity:.7; }
    .role-footer { display:flex; justify-content:space-between; align-items:center; gap:10px; flex-wrap:wrap; padding:13px 16px; border-top:1px solid #edf1ee; }
    .role-count { color:#718078; font-size:11px; }
    .role-actions { display:flex; gap:8px; align-items:center; }
    .btn-role { display:inline-flex; align-items:center; justify-content:center; gap:7px; border:0; border-radius:8px; padding:9px 13px; background:#173b2d; color:#fff; font-size:11px; font-weight:800; text-decoration:none; cursor:pointer; }
    .btn-role:hover { background:#28634a; color:#fff; }
    .btn-role.secondary { background:#eaf3ed; color:#28634a; }
    .btn-role.danger { background:#fff0ee; color:#b42318; }
    .btn-role:disabled { opacity:.5; cursor:not-allowed; }
    .create-role-form { padding:20px; }
    .create-role-form label, .role-name-label { display:block; color:#52645a; font-size:11px; font-weight:800; margin-bottom:6px; }
    .create-role-form input[type=text], .role-name-input { width:100%; height:40px; border:1px solid #e1e9e3; border-radius:8px; padding:0 11px; font-size:12px; outline:none; }
    .create-role-form input:focus, .role-name-input:focus { border-color:#28634a; box-shadow:0 0 0 3px rgba(40,99,74,.08); }
    .create-role-top { display:grid; grid-template-columns:minmax(0,1fr) auto; gap:12px; align-items:end; margin-bottom:18px; }
    .alert-success { padding:12px 15px; border-radius:9px; background:#eaf7ee; color:#17663a; font-size:12px; margin-bottom:18px; }
    .alert-error { padding:12px 15px; border-radius:9px; background:#fff0ee; color:#b42318; font-size:12px; margin-bottom:18px; }
    .roles-empty { padding:35px 20px; text-align:center; color:#718078; font-size:12px; }
    @media(max-width:850px) { .roles-grid { grid-template-columns:1fr; } }
    @media(max-width:600px) {
        .roles-header h2 { font-size:20px; }
        .roles-grid { padding:12px; }
        .permission-list { grid-template-columns:1fr; }
        .create-role-top { grid-template-columns:1fr; }
        .create-role-top .btn-role { width:100%; }
    }
</style>
@endpush

@section('content')
<div class="roles-page">
    <div class="roles-header">
        <div>
            <h2>Roles & Permissions</h2>
            <p>Control what each role can access in {{ $business->name }}.</p>
        </div>
    </div>

    @if(session('success'))
        <div class="alert-success"><i class="fas fa-circle-check"></i> {{ session('success') }}</div>
    @endif

    @if($errors->any())
        <div class="alert-error">
            <strong>Please correct the following:</strong>
            <ul style="margin:6px 0 0 18px;">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="roles-panel">
        <div class="roles-panel-header">
            <h5>Business Roles</h5>
            <p>Configure permissions for standard roles or manage your custom roles.</p>
        </div>

        @if($roles->isEmpty())
            <div class="roles-empty">No roles have been configured for this business.</div>
        @else
            <div class="roles-grid">
                @foreach($roles as $role)
                    @php
                        $isOwner = $role->name === 'Owner';
                        $isStandard = in_array($role->name, $standardRoles, true);
                        $selectedPermissionIds = $role->permissions->pluck('id')->all();
                        $groupedPermissions = $permissions->groupBy(function ($permission) {
                            $prefix = explode('.', $permission->name)[0] ?? 'other';
                            return match ($prefix) {
                                'dashboard' => 'Dashboard',
                                'sales' => 'Sales',
                                'products' => 'Products',
                                'categories' => 'Categories',
                                'inventory' => 'Inventory',
                                'purchases' => 'Purchases',
                                'customers' => 'Customers',
                                'suppliers' => 'Suppliers',
                                'expenses' => 'Expenses',
                                'revenue' => 'Revenue',
                                'reports' => 'Reports',
                                'staff' => 'Staff',
                                'settings' => 'Settings',
                                'branches' => 'Branches',
                                default => ucfirst($prefix),
                            };
                        });
                        $assignedCount = (int) ($assignedRoleCounts[$role->id] ?? 0);
                    @endphp

                    <div class="role-card">
                        <div class="role-card-header">
                            <div>
                                @if(!$isStandard && $canManageRoles)
                                    <label class="role-name-label" for="role-name-{{ $role->id }}">Role name</label>
                                    <input class="role-name-input" id="role-name-{{ $role->id }}"
                                           type="text" value="{{ $role->name }}" disabled>
                                @else
                                    <h4>{{ $role->name }}</h4>
                                @endif
                                <p>{{ $assignedCount }} {{ \Illuminate\Support\Str::plural('staff member', $assignedCount) }} assigned</p>
                            </div>
                            @if($isOwner)
                                <span class="role-tag protected">Protected</span>
                            @elseif($isStandard)
                                <span class="role-tag">Standard role</span>
                            @else
                                <span class="role-tag">Custom role</span>
                            @endif
                        </div>

                        @if($canManageRoles && !$isOwner)
                            <form method="POST" action="{{ route('business.roles.update', ['business' => $business->slug, 'role' => $role->id]) }}">
                                @csrf
                                @method('PUT')
                                @if(!$isStandard)
                                    <input type="hidden" name="name" value="{{ $role->name }}">
                                @endif
                        @endif

                        <div class="role-body">
                            @foreach($groupedPermissions as $groupName => $groupPermissions)
                                <div class="permission-group">
                                    <h6>{{ $groupName }}</h6>
                                    <div class="permission-list">
                                        @foreach($groupPermissions as $permission)
                                            <label class="permission-item">
                                                <input type="checkbox"
                                                       name="permission_ids[]"
                                                       value="{{ $permission->id }}"
                                                       @checked(in_array($permission->id, $selectedPermissionIds))
                                                       @disabled($isOwner || !$canManageRoles)>
                                                <span>{{ \Illuminate\Support\Str::headline(str_replace('.', ' ', $permission->name)) }}</span>
                                            </label>
                                        @endforeach
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        @if($canManageRoles && !$isOwner)
                            <div class="role-footer">
                                <span class="role-count">{{ $assignedCount }} assigned</span>
                                <div class="role-actions">
                                    <button type="submit" class="btn-role">
                                        <i class="fas fa-save"></i> Save permissions
                                    </button>
                                </form>
                                @if(!$isStandard)
                                    <form method="POST" action="{{ route('business.roles.destroy', ['business' => $business->slug, 'role' => $role->id]) }}"
                                          onsubmit="return confirm('Delete the {{ addslashes($role->name) }} role? This cannot be undone.');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn-role danger"
                                                @disabled($assignedCount > 0)
                                                title="{{ $assignedCount > 0 ? 'Reassign staff before deleting this role' : 'Delete role' }}">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </form>
                                @endif
                                </div>
                            </div>
                        @else
                            <div class="role-footer">
                                <span class="role-count">
                                    @if($isOwner)
                                        Owner permissions cannot be changed.
                                    @elseif(!$canManageRoles)
                                        You have view-only access.
                                    @else
                                        {{ $assignedCount }} assigned
                                    @endif
                                </span>
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    @if($canManageRoles)
        <div class="roles-panel">
            <div class="roles-panel-header">
                <h5><i class="fas fa-plus-circle" style="color:#28634a;"></i> Create Custom Role</h5>
                <p>Create a role with a tailored set of permissions for your business.</p>
            </div>
            <form method="POST" action="{{ route('business.roles.store', ['business' => $business->slug]) }}" class="create-role-form">
                @csrf
                <div class="create-role-top">
                    <div>
                        <label for="new-role-name">Role name</label>
                        <input id="new-role-name" type="text" name="name" maxlength="100"
                               value="{{ old('name') }}" placeholder="e.g. Sales Supervisor" required>
                    </div>
                    <button type="submit" class="btn-role"><i class="fas fa-plus"></i> Create role</button>
                </div>

                <div class="permission-group">
                    <h6>Choose permissions</h6>
                    <div class="permission-list">
                        @foreach($permissions as $permission)
                            <label class="permission-item">
                                <input type="checkbox" name="permission_ids[]" value="{{ $permission->id }}"
                                       @checked(in_array((string) $permission->id, old('permission_ids', [])))>
                                <span>{{ \Illuminate\Support\Str::headline(str_replace('.', ' ', $permission->name)) }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>
            </form>
        </div>
    @endif
</div>
@endsection
