@extends('layouts.app')

@section('title', 'Add Administrator')
@section('page-heading', 'Add Administrator')

@section('content')
<div class="container-fluid py-4">
    <div class="mb-4">
        <a href="{{ route('platform.users.index') }}" class="text-decoration-none">
            <i class="fas fa-arrow-left me-2"></i>Back to administrators
        </a>
    </div>

    <div class="card border-0 shadow-sm" style="max-width:760px;">
        <div class="card-body p-4">
            <h4 class="fw-bold mb-1">Create internal administrator</h4>
            <p class="text-muted mb-4">This account is for EES Tech GH staff, not an EES POS business user.</p>

            @if($errors->any())
                <div class="alert alert-danger">{{ $errors->first() }}</div>
            @endif

            <form method="POST" action="{{ route('platform.users.store') }}">
                @csrf
                <div class="mb-3">
                    <label class="form-label">Full name</label>
                    <input name="name" class="form-control" value="{{ old('name') }}" required maxlength="255">
                </div>
                <div class="mb-3">
                    <label class="form-label">Email address</label>
                    <input type="email" name="email" class="form-control" value="{{ old('email') }}" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Temporary password</label>
                    <input type="password" name="password" class="form-control" required minlength="8" autocomplete="new-password">
                    <small class="text-muted">At least 8 characters.</small>
                </div>
                <div class="mb-4">
                    <label class="form-label">Confirm password</label>
                    <input type="password" name="password_confirmation" class="form-control" required minlength="8" autocomplete="new-password">
                </div>
                <button class="btn btn-success">
                    <i class="fas fa-user-plus me-2"></i>Create Administrator
                </button>
            </form>
        </div>
    </div>
</div>
@endsection
