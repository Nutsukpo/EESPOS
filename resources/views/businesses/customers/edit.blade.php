@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold mb-1">Edit Customer</h2>
            <p class="text-muted mb-0">Update {{ $customer->name }}'s information.</p>
        </div>
        <a href="{{ route('business.customers.show', ['business' => $business->slug, 'customer' => $customer->id]) }}"
           class="btn btn-outline-secondary">Back to Customer</a>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger">
            <strong>Please correct the following:</strong>
            <ul class="mb-0 mt-2">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST"
          action="{{ route('business.customers.update', ['business' => $business->slug, 'customer' => $customer->id]) }}">
        @csrf
        @method('PUT')

        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white py-3">
                <h5 class="mb-0">Customer Information</h5>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Customer Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control"
                               value="{{ old('name', $customer->name) }}" maxlength="255" required>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Phone Number</label>
                        <input type="text" name="phone" class="form-control"
                               value="{{ old('phone', $customer->phone) }}" maxlength="30">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Email Address</label>
                        <input type="email" name="email" class="form-control"
                               value="{{ old('email', $customer->email) }}" maxlength="255">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Status <span class="text-danger">*</span></label>
                        <select name="is_active" class="form-select" required>
                            <option value="1" @selected(old('is_active', (string) (int) $customer->is_active) == '1')>Active</option>
                            <option value="0" @selected(old('is_active', (string) (int) $customer->is_active) == '0')>Inactive</option>
                        </select>
                    </div>

                    <div class="col-12">
                        <label class="form-label">Address</label>
                        <textarea name="address" rows="3" class="form-control">{{ old('address', $customer->address) }}</textarea>
                    </div>

                    <div class="col-12">
                        <label class="form-label">Notes</label>
                        <textarea name="notes" rows="3" class="form-control">{{ old('notes', $customer->notes) }}</textarea>
                        <small class="text-muted">Optional internal notes about this customer.</small>
                    </div>
                </div>
            </div>
        </div>

        <div class="d-flex justify-content-end gap-2">
            <a href="{{ route('business.customers.show', ['business' => $business->slug, 'customer' => $customer->id]) }}"
               class="btn btn-light border">Cancel</a>
            <button type="submit" class="btn btn-success px-4">Update Customer</button>
        </div>
    </form>
</div>

<style>
    .card { border-radius: 12px; }
    .card-header { border-bottom: 1px solid #edf0ed; }
    .form-control, .form-select { min-height: 43px; }
</style>
@endsection
