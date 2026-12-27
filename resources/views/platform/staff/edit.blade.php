@extends('layouts.app')

@section('title', 'Manage Administrator')
@section('page-heading', 'Manage Administrator')

@section('content')
<div class="container-fluid py-4">
    <div class="mb-4">
        <a href="{{ route('platform.users.index') }}" class="text-decoration-none">
            <i class="fas fa-arrow-left me-2"></i>Back to administrators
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

    <div class="row g-4">
        <div class="col-xl-7">
            <div class="card border-0 shadow-sm">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-start mb-4">
                        <div>
                            <h4 class="fw-bold mb-1">{{ $platformStaff->name }}</h4>
                            <p class="text-muted mb-0">Internal administrator #{{ $platformStaff->id }}</p>
                        </div>
                        @if($platformStaff->is_active)
                            <span class="badge bg-success">Active</span>
                        @else
                            <span class="badge bg-secondary">Inactive</span>
                        @endif
                    </div>

                    <form method="POST" action="{{ route('platform.users.update', $platformStaff) }}">
                        @csrf
                        @method('PUT')
                        <div class="mb-3">
                            <label class="form-label">Full name</label>
                            <input name="name" class="form-control" value="{{ old('name', $platformStaff->name) }}" required>
                        </div>
                        <div class="mb-4">
                            <label class="form-label">Email address</label>
                            <input type="email" name="email" class="form-control" value="{{ old('email', $platformStaff->email) }}" required>
                        </div>
                        <button class="btn btn-primary">Save Details</button>
                    </form>

                    <hr class="my-4">

                    <h5 class="fw-bold">Account access</h5>
                    <p class="text-muted small">Inactive administrators cannot access Platform Admin pages.</p>
                    <form method="POST" action="{{ route('platform.users.status', $platformStaff) }}">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="is_active" value="{{ $platformStaff->is_active ? 0 : 1 }}">
                        <button class="btn {{ $platformStaff->is_active ? 'btn-outline-danger' : 'btn-outline-success' }}">
                            {{ $platformStaff->is_active ? 'Deactivate Account' : 'Activate Account' }}
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-xl-5">
            <div class="card border-0 shadow-sm">
                <div class="card-body p-4">
                    <h5 class="fw-bold mb-1">Set a new password</h5>
                    <p class="text-muted small mb-4">The new password takes effect immediately. The password itself is never recorded in the audit log.</p>

                    <form method="POST" action="{{ route('platform.users.password', $platformStaff) }}">
                        @csrf
                        @method('PUT')
                        <div class="mb-3">
                            <label class="form-label">New password</label>
                            <input type="password" name="password" class="form-control" required minlength="8" autocomplete="new-password">
                        </div>
                        <div class="mb-4">
                            <label class="form-label">Confirm new password</label>
                            <input type="password" name="password_confirmation" class="form-control" required minlength="8" autocomplete="new-password">
                        </div>
                        <button class="btn btn-dark">Change Password</button>
                    </form>

                    <hr class="my-4">
                    <div class="small text-muted">
                        <div>Last login</div>
                        <strong>{{ $platformStaff->last_login_at?->format('d M Y, h:i A') ?? 'Never logged in' }}</strong>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
