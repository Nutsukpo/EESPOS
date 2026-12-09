@extends('layouts.app')

@section('title', 'Record Other Income')

@section('styles')
<style>
    .income-form-page { max-width:1000px; margin:auto; }
    .income-heading { margin-bottom:22px; }
    .income-heading h2 { font-size:1.3rem; font-weight:800; color:var(--text); }
    .income-heading p { color:var(--muted); font-size:.8rem; margin:5px 0 0; }
    .income-card { background:#fff; border:1px solid var(--border); border-radius:15px; overflow:hidden; }
    .income-card-header { padding:18px 22px; border-bottom:1px solid var(--border); }
    .income-card-header h5 { font-size:.9rem; font-weight:800; margin:0; color:var(--text); }
    .income-card-body { padding:22px; }
    .income-form-page label { font-size:.74rem; font-weight:700; color:var(--text); margin-bottom:7px; }
    .income-form-page .form-control,.income-form-page .form-select { min-height:43px; border:1px solid #dfe8e2; border-radius:9px; font-size:.78rem; }
    .income-form-page textarea.form-control { min-height:105px; }
    .income-hint { font-size:.68rem; color:var(--muted); margin-top:5px; }
    .income-submit { border:0; border-radius:9px; padding:11px 19px; background:#173b2d; color:#fff; font-size:.78rem; font-weight:700; }
    .income-submit:hover { background:#28634a; }
    .income-back { border:1px solid var(--border); border-radius:9px; padding:10px 16px; color:var(--text); text-decoration:none; font-size:.78rem; font-weight:700; }
    .income-info { background:#fff9e9; border:1px solid #f0d99e; color:#765515; border-radius:10px; padding:12px 15px; font-size:.74rem; margin-bottom:18px; }
    body.dark-mode .income-card { background:#111b2d; border-color:#26344a; }
    body.dark-mode .income-card-header { border-color:#26344a; }
    body.dark-mode .income-form-page .form-control,body.dark-mode .income-form-page .form-select { background:#172033; border-color:#35445a; color:#e5ece7; }
    body.dark-mode .income-info { background:#352d1c; border-color:#685326; color:#f4d98d; }
</style>
@endsection

@section('content')
<div class="income-form-page">
    <div class="income-heading">
        <h2><i class="fas fa-coins me-2" style="color:#28634a"></i>Record Other Income</h2>
        <p>Record additional business income that is not already captured through POS sales.</p>
    </div>

    <div class="income-info">
        <i class="fas fa-info-circle me-1"></i>
        Do not enter ordinary POS sales here. Those are automatically included in Revenue.
        This entry will require approval before it affects your financial totals.
    </div>

    @if($errors->any())
        <div class="alert alert-danger small">
            <strong>Please correct the following:</strong>
            <ul class="mb-0 mt-2">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="income-card">
        <div class="income-card-header">
            <h5>Income Information</h5>
        </div>

        <div class="income-card-body">
            <form method="POST" action="{{ route('business.revenue.store', ['business' => $business->slug]) }}">
                @csrf

                <div class="row g-3">
                    <div class="col-md-8">
                        <label for="title">Income Title <span class="text-danger">*</span></label>
                        <input type="text" id="title" name="title" class="form-control"
                               value="{{ old('title') }}" placeholder="e.g. Delivery fees collected" required maxlength="255">
                    </div>

                    <div class="col-md-4">
                        <label for="category">Category <span class="text-danger">*</span></label>
                        <select id="category" name="category" class="form-select" required>
                            <option value="">Select category</option>
                            @foreach($categories as $category)
                                <option value="{{ $category }}" @selected(old('category') === $category)>
                                    {{ $category }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label for="amount">Amount <span class="text-danger">*</span></label>
                        <input type="number" id="amount" name="amount" class="form-control"
                               value="{{ old('amount') }}" min="0.01" step="0.01" placeholder="0.00" required>
                    </div>

                    <div class="col-md-6">
                        <label for="income_date">Income Date <span class="text-danger">*</span></label>
                        <input type="date" id="income_date" name="income_date" class="form-control"
                               value="{{ old('income_date', now()->toDateString()) }}" required>
                    </div>

                    <div class="col-md-6">
                        <label for="branch_id">Branch</label>
                        <select id="branch_id" name="branch_id" class="form-select">
                            <option value="">Head Office / Business-wide</option>
                            @foreach($branches as $branch)
                                <option value="{{ $branch->id }}" @selected((string) old('branch_id') === (string) $branch->id)>
                                    {{ $branch->name }}
                                </option>
                            @endforeach
                        </select>
                        <div class="income-hint">Choose Head Office if this income is not tied to a particular branch.</div>
                    </div>

                    <div class="col-md-6">
                        <label for="payment_method">Payment Method</label>
                        <select id="payment_method" name="payment_method" class="form-select">
                            <option value="">Select payment method</option>
                            @foreach(['Cash', 'Mobile Money', 'Card', 'Bank Transfer', 'Other'] as $method)
                                <option value="{{ $method }}" @selected(old('payment_method') === $method)>
                                    {{ $method }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label for="received_from">Received From</label>
                        <input type="text" id="received_from" name="received_from" class="form-control"
                               value="{{ old('received_from') }}" placeholder="Person or organisation" maxlength="255">
                    </div>

                    <div class="col-md-6">
                        <label for="reference">Reference</label>
                        <input type="text" id="reference" name="reference" class="form-control"
                               value="{{ old('reference') }}" placeholder="Transaction or receipt reference" maxlength="255">
                    </div>

                    <div class="col-12">
                        <label for="description">Description / Notes</label>
                        <textarea id="description" name="description" class="form-control"
                                  placeholder="Additional details about this income...">{{ old('description') }}</textarea>
                    </div>
                </div>

                <div class="d-flex justify-content-end gap-2 flex-wrap mt-4">
                    <a href="{{ route('business.revenue.index', ['business' => $business->slug]) }}" class="income-back">Cancel</a>
                    <button type="submit" class="income-submit">
                        <i class="fas fa-paper-plane me-1"></i> Submit for Approval
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
