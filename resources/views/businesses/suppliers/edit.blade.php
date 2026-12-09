@extends('layouts.app')

@section('title', 'Edit Supplier')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold mb-1">Edit Supplier</h2>
            <p class="text-muted mb-0">Update {{ $supplier->name }}'s information.</p>
        </div>
        <a href="{{ route('business.suppliers.show', ['business' => $business->slug, 'supplier' => $supplier->id]) }}"
           class="btn btn-outline-secondary">Back to Supplier</a>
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
          action="{{ route('business.suppliers.update', ['business' => $business->slug, 'supplier' => $supplier->id]) }}">
        @csrf
        @method('PUT')

        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white py-3">
                <h5 class="mb-0">Supplier Information</h5>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Supplier Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control"
                               value="{{ old('name', $supplier->name) }}" maxlength="255" required>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Contact Person</label>
                        <input type="text" name="contact_person" class="form-control"
                               value="{{ old('contact_person', $supplier->contact_person) }}" maxlength="255">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Phone Number</label>
                        <input type="text" name="phone" class="form-control"
                               value="{{ old('phone', $supplier->phone) }}" maxlength="30">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Email Address</label>
                        <input type="email" name="email" class="form-control"
                               value="{{ old('email', $supplier->email) }}" maxlength="255">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Tax Number</label>
                        <input type="text" name="tax_number" class="form-control"
                               value="{{ old('tax_number', $supplier->tax_number) }}" maxlength="255">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Payment Terms</label>
                        <input type="text" name="payment_terms" class="form-control"
                               value="{{ old('payment_terms', $supplier->payment_terms) }}" maxlength="255"
                               placeholder="e.g. Cash, 7 days, 30 days">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Status <span class="text-danger">*</span></label>
                        <select name="is_active" class="form-select" required>
                            <option value="1" @selected(old('is_active', (string) (int) $supplier->is_active) == '1')>Active</option>
                            <option value="0" @selected(old('is_active', (string) (int) $supplier->is_active) == '0')>Inactive</option>
                        </select>
                    </div>

                    <div class="col-12">
                        <label class="form-label">Address</label>
                        <textarea name="address" rows="3" class="form-control">{{ old('address', $supplier->address) }}</textarea>
                    </div>

                    <div class="col-12">
                        <label class="form-label">Notes</label>
                        <textarea name="notes" rows="3" class="form-control">{{ old('notes', $supplier->notes) }}</textarea>
                        <small class="text-muted">Optional internal notes about this supplier.</small>
                    </div>
                </div>
            </div>
        </div>

        <div class="d-flex justify-content-end gap-2">
            <a href="{{ route('business.suppliers.show', ['business' => $business->slug, 'supplier' => $supplier->id]) }}"
               class="btn btn-light border">Cancel</a>
            <button type="submit" class="btn btn-success px-4">Update Supplier</button>
        </div>
    </form>
</div>

<style>
    .card { border-radius: 12px; }
    .card-header { border-bottom: 1px solid #edf0ed; }
    .form-control, .form-select { min-height: 43px; }
</style>
@endsection
