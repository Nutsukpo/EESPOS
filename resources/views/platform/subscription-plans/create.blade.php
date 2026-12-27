@extends('layouts.app')

@section('content')
@php
    $editing = isset($plan);
    $featuresValue = old('features_json', isset($plan) && $plan->features !== null ? json_encode($plan->features, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) : '');
    $limitsValue = old('limits_json', isset($plan) && $plan->limits !== null ? json_encode($plan->limits, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) : '');
@endphp
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 mb-1">{{ $editing ? 'Edit Subscription Plan' : 'Create Subscription Plan' }}</h1>
            <p class="text-muted mb-0">Configure pricing, trial period, features and usage limits.</p>
        </div>
        <a href="{{ route('platform.subscription-plans.index') }}" class="btn btn-outline-secondary">Back to Plans</a>
    </div>

    @if($errors->any())
        <div class="alert alert-danger"><strong>Please correct the following:</strong><ul class="mb-0 mt-2">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
    @endif

    <form method="POST" action="{{ $editing ? route('platform.subscription-plans.update', $plan) : route('platform.subscription-plans.store') }}">
        @csrf
        @if($editing) @method('PUT') @endif
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Plan name *</label>
                        <input name="name" required maxlength="100" class="form-control" value="{{ old('name', $plan->name ?? '') }}">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Slug</label>
                        <input name="slug" maxlength="120" class="form-control" value="{{ old('slug', $plan->slug ?? '') }}" placeholder="Generated from plan name if blank">
                    </div>
                    <div class="col-12">
                        <label class="form-label">Description</label>
                        <textarea name="description" rows="2" class="form-control">{{ old('description', $plan->description ?? '') }}</textarea>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Billing interval *</label>
                        <select name="billing_interval" required class="form-select">
                            <option value="monthly" @selected(old('billing_interval', $plan->billing_interval ?? 'monthly') === 'monthly')>Monthly</option>
                            <option value="yearly" @selected(old('billing_interval', $plan->billing_interval ?? '') === 'yearly')>Yearly</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Price *</label>
                        <input type="number" name="price" required min="0" step="0.0001" class="form-control" value="{{ old('price', $plan->price ?? '0.0000') }}">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Currency *</label>
                        <input name="currency" required minlength="3" maxlength="3" pattern="[A-Za-z]{3}" class="form-control text-uppercase" value="{{ old('currency', $plan->currency ?? 'GHS') }}">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Trial days *</label>
                        <input type="number" name="trial_days" required min="0" max="365" class="form-control" value="{{ old('trial_days', $plan->trial_days ?? 0) }}">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Features (JSON)</label>
                        <textarea name="features_json" rows="7" class="form-control font-monospace" placeholder='{"reports": true, "inventory": true}'>{{ $featuresValue }}</textarea>
                        <small class="text-muted">Use a JSON object or array. Leave blank if there are no features.</small>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Usage limits (JSON)</label>
                        <textarea name="limits_json" rows="7" class="form-control font-monospace" placeholder='{"branches": 2, "users": 5}'>{{ $limitsValue }}</textarea>
                        <small class="text-muted">Use a JSON object or array. Leave blank for no configured limits.</small>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Sort order *</label>
                        <input type="number" name="sort_order" required min="0" class="form-control" value="{{ old('sort_order', $plan->sort_order ?? 0) }}">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Status *</label>
                        <select name="is_active" required class="form-select">
                            <option value="1" @selected((string) old('is_active', isset($plan) ? (int) $plan->is_active : 1) === '1')>Active</option>
                            <option value="0" @selected((string) old('is_active', isset($plan) ? (int) $plan->is_active : 1) === '0')>Inactive</option>
                        </select>
                    </div>
                </div>
            </div>
            <div class="card-footer bg-white d-flex justify-content-end gap-2">
                <a href="{{ route('platform.subscription-plans.index') }}" class="btn btn-light">Cancel</a>
                <button class="btn btn-primary">{{ $editing ? 'Save Changes' : 'Create Plan' }}</button>
            </div>
        </div>
    </form>
</div>
@endsection
