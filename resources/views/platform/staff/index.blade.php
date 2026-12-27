@extends('layouts.app')

@section('title', 'Internal Administrators')
@section('page-heading', 'Internal Administrators')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h3 class="fw-bold mb-1">EES Tech GH Staff</h3>
            <p class="text-muted mb-0">Manage internal Platform Admin accounts.</p>
        </div>
        <a href="{{ route('platform.users.create') }}" class="btn btn-success">
            <i class="fas fa-user-plus me-2"></i>Add Administrator
        </a>
    </div>

    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger">
            @foreach($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            <form method="GET" class="row g-3 align-items-end">
                <div class="col-md-6">
                    <label class="form-label">Search administrators</label>
                    <input type="text" name="search" class="form-control"
                           value="{{ $search }}" placeholder="Name or email">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Account status</label>
                    <select name="status" class="form-select">
                        <option value="all" @selected($status === 'all')>All accounts</option>
                        <option value="active" @selected($status === 'active')>Active</option>
                        <option value="inactive" @selected($status === 'inactive')>Inactive</option>
                    </select>
                </div>
                <div class="col-md-3 d-flex gap-2">
                    <button class="btn btn-dark flex-fill">Filter</button>
                    <a href="{{ route('platform.users.index') }}" class="btn btn-outline-secondary">Clear</a>
                </div>
            </form>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Administrator</th>
                        <th>Email</th>
                        <th>Status</th>
                        <th>Last Login</th>
                        <th class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($staff as $member)
                        <tr>
                            <td>
                                <div class="fw-semibold">{{ $member->name }}</div>
                                <small class="text-muted">Staff #{{ $member->id }}</small>
                            </td>
                            <td>{{ $member->email }}</td>
                            <td>
                                @if($member->is_active)
                                    <span class="badge bg-success">Active</span>
                                @else
                                    <span class="badge bg-secondary">Inactive</span>
                                @endif
                            </td>
                            <td>{{ $member->last_login_at?->format('d M Y, h:i A') ?? 'Never' }}</td>
                            <td class="text-end">
                                <a href="{{ route('platform.users.edit', $member) }}"
                                   class="btn btn-sm btn-outline-primary">
                                    Manage
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-muted py-5">No administrators found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-body">{{ $staff->links() }}</div>
    </div>
</div>
@endsection
