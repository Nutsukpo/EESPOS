@extends('layouts.app')

@section('content')
<style>
    .income-edit-wrap { max-width: 1000px; margin: 0 auto; }
    .income-edit-card {
        background: var(--bs-card-bg, #fff);
        border: 1px solid var(--bs-border-color, #dee2e6);
        border-radius: 14px;
        padding: 24px;
    }
    .income-edit-card label { font-weight: 600; margin-bottom: 7px; }
    .income-edit-card .form-control, .income-edit-card .form-select { min-height: 44px; }
    .income-edit-card textarea.form-control { min-height: 110px; }
    .income-edit-back {
        display: inline-flex; align-items: center; gap: 7px;
        padding: 9px 15px; border-radius: 8px; text-decoration: none;
        border: 1px solid var(--bs-border-color, #dee2e6);
        color: var(--bs-body-color, #212529);
    }
    .income-edit-submit {
        border: 0; border-radius: 8px; padding: 10px 18px;
        background: #2563eb; color: #fff; font-weight: 600;
    }
    [data-bs-theme="dark"] .income-edit-card { background: #1f2937; border-color: #374151; }
</style>

<div class="container-fluid income-edit-wrap py-3">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
        <div>
            <h3 class="mb-1">Edit Other Income</h3>
            <div class="text-muted">Update the income details. Changes will require approval again.</div>
        </div>
        <a href="{{ route('business.revenue.show', ['business' => $business->slug, 'income' => $income->id]) }}"
           class="income-edit-back">
            <i class="fas fa-arrow-left"></i> Back to Details
        </a>
    </div>

    @if($errors->any())
        <div class="alert alert-danger">
            <strong>Please correct the following:</strong>
            <ul class="mb-0 mt-2">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="income-edit-card">
        <form method="POST" action="{{ route('business.revenue.update', ['business' => $business->slug, 'income' => $income->id]) }}">
            @csrf
            @method('PUT')

            <div class="row g-3">
                <div class="col-md-8">
                    <label for="title">Income Title <span class="text-danger">*</span></label>
                    <input type="text" id="title" name="title" class="form-control"
                           value="{{ old('title', $income->title) }}" required maxlength="255"
                           placeholder="e.g. Delivery fees collected">
                </div>

                <div class="col-md-4">
                    <label for="category">Category <span class="text-danger">*</span></label>
                    <select id="category" name="category" class="form-select" required>
                        <option value="">Select category</option>
                        @foreach($categories as $category)
                            <option value="{{ $category }}" @selected(old('category', $income->category) === $category)>
                                {{ $category }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-4">
                    <label for="amount">Amount <span class="text-danger">*</span></label>
                    <input type="number" id="amount" name="amount" class="form-control"
                           value="{{ old('amount', $income->amount) }}" min="0.01" step="0.0001" required>
                </div>

                <div class="col-md-4">
                    <label for="income_date">Income Date <span class="text-danger">*</span></label>
                    <input type="date" id="income_date" name="income_date" class="form-control"
                           value="{{ old('income_date', $income->income_date?->format('Y-m-d')) }}" required>
                </div>

                <div class="col-md-4">
                    <label for="branch_id">Branch</label>
                    <select id="branch_id" name="branch_id" class="form-select">
                        <option value="">Head Office</option>
                        @foreach($branches as $branch)
                            <option value="{{ $branch->id }}"
                                @selected((string) old('branch_id', $income->branch_id) === (string) $branch->id)>
                                {{ $branch->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-6">
                    <label for="payment_method">Payment Method</label>
                    <select id="payment_method" name="payment_method" class="form-select">
                        <option value="">Select payment method</option>
                        @foreach(['Cash', 'Mobile Money', 'Card', 'Bank Transfer', 'Other'] as $method)
                            <option value="{{ $method }}"
                                @selected(old('payment_method', $income->payment_method) === $method)>
                                {{ $method }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-6">
                    <label for="received_from">Received From</label>
                    <input type="text" id="received_from" name="received_from" class="form-control"
                           value="{{ old('received_from', $income->received_from) }}"
                           maxlength="255" placeholder="Person, company or source">
                </div>

                <div class="col-md-6">
                    <label for="reference">Reference</label>
                    <input type="text" id="reference" name="reference" class="form-control"
                           value="{{ old('reference', $income->reference) }}"
                           maxlength="255" placeholder="Transaction or receipt reference">
                </div>

                <div class="col-12">
                    <label for="description">Description / Notes</label>
                    <textarea id="description" name="description" class="form-control"
                              placeholder="Additional details about this income...">{{ old('description', $income->description) }}</textarea>
                </div>
            </div>

            <div class="alert alert-info mt-4 mb-0">
                <i class="fas fa-info-circle me-1"></i>
                Updating this entry resets its approval status to Pending. It will not be included in approved other income until approved again.
            </div>

            <div class="d-flex justify-content-end gap-2 flex-wrap mt-4">
                <a href="{{ route('business.revenue.show', ['business' => $business->slug, 'income' => $income->id]) }}"
                   class="income-edit-back">Cancel</a>
                <button type="submit" class="income-edit-submit">
                    <i class="fas fa-save me-1"></i> Save Changes
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
