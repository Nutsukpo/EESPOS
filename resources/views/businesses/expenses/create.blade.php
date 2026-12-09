@extends('layouts.app')

@section('title', 'Record Expense')

@section('styles')
<style>
    .expense-form-page { max-width:1050px; margin:auto; }
    .expense-form-heading { margin-bottom:22px; }
    .expense-form-heading h2 { font-size:1.35rem; font-weight:800; color:var(--text); margin:0; }
    .expense-form-heading p { color:var(--muted); font-size:.8rem; margin:5px 0 0; }
    .expense-form-panel { background:#fff; border:1px solid var(--border); border-radius:15px; padding:24px; }
    .expense-form-panel label { display:block; color:#43564a; font-size:.75rem; font-weight:700; margin-bottom:7px; }
    .expense-form-panel .form-control,.expense-form-panel .form-select { min-height:43px; border-radius:9px; border-color:#dfe8e2; font-size:.8rem; }
    .expense-form-panel textarea.form-control { min-height:105px; }
    .expense-form-section { font-size:.9rem; font-weight:800; color:#1b3326; padding-bottom:12px; margin:8px 0 18px; border-bottom:1px solid #edf1ee; }
    .expense-submit { background:#173b2d; color:#fff; border:0; border-radius:9px; padding:11px 19px; font-size:.78rem; font-weight:700; }
    .expense-submit:hover { background:#28634a; color:#fff; }
    .expense-cancel { display:inline-flex; align-items:center; padding:10px 16px; border-radius:9px; background:#f1f4f2; color:#43564a; text-decoration:none; font-size:.78rem; font-weight:700; }
    .expense-help { color:#819087; font-size:.68rem; margin-top:5px; }
    body.dark-mode .expense-form-panel { background:#111b2d; border-color:#26344a; }
    body.dark-mode .expense-form-panel label, body.dark-mode .expense-form-section { color:#e1eae4; }
    body.dark-mode .expense-form-section { border-color:#26344a; }
    body.dark-mode .expense-form-panel .form-control, body.dark-mode .expense-form-panel .form-select { background:#172033; color:#e1eae4; border-color:#34445b; }
    @media(max-width:575px) { .expense-form-panel { padding:17px; } }
</style>
@endsection

@section('content')
<div class="expense-form-page">
    <div class="expense-form-heading">
        <h2><i class="fas fa-receipt me-2" style="color:#28634a"></i>Record Expense</h2>
        <p>Enter the details of a business expense. New expenses require approval before appearing in financial reports.</p>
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

    <form method="POST"
          action="{{ route('business.expenses.store', ['business' => $business->slug]) }}"
          enctype="multipart/form-data"
          class="expense-form-panel">
        @csrf

        <div class="expense-form-section"><i class="fas fa-file-invoice-dollar me-2"></i>Expense Information</div>

        <div class="row g-3">
            <div class="col-md-7">
                <label for="title">Expense Title <span class="text-danger">*</span></label>
                <input id="title" name="title" type="text" class="form-control"
                       value="{{ old('title') }}" placeholder="e.g. December shop electricity bill" required>
            </div>

            <div class="col-md-5">
                <label for="category">Category <span class="text-danger">*</span></label>
                <select id="category" name="category" class="form-select" required>
                    <option value="">Select category</option>
                    @foreach(['Rent','Utilities','Salaries','Transport & Fuel','Repairs & Maintenance','Internet & Communication','Packaging & Supplies','Marketing & Advertising','Bank & Transaction Charges','Insurance','Taxes & Licences','Other'] as $category)
                        <option value="{{ $category }}" @selected(old('category') === $category)>{{ $category }}</option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-4">
                <label for="amount">Amount <span class="text-danger">*</span></label>
                <input id="amount" name="amount" type="number" min="0.0001" step="0.0001"
                       class="form-control" value="{{ old('amount') }}" placeholder="0.00" required>
            </div>

            <div class="col-md-4">
                <label for="expense_date">Expense Date <span class="text-danger">*</span></label>
                <input id="expense_date" name="expense_date" type="date" class="form-control"
                       value="{{ old('expense_date', now()->toDateString()) }}" required>
            </div>

            <div class="col-md-4">
                <label for="branch_id">Branch</label>
                <select id="branch_id" name="branch_id" class="form-select">
                    <option value="">Head Office / Business-wide</option>
                    @foreach($branches as $branch)
                        <option value="{{ $branch->id }}" @selected((string) old('branch_id') === (string) $branch->id)>
                            {{ $branch->name }}
                        </option>
                    @endforeach
                </select>
                <div class="expense-help">Choose Head Office for expenses shared across the business.</div>
            </div>
        </div>

        <div class="expense-form-section mt-4"><i class="fas fa-wallet me-2"></i>Payment Details</div>

        <div class="row g-3">
            <div class="col-md-4">
                <label for="payment_method">Payment Method</label>
                <select id="payment_method" name="payment_method" class="form-select">
                    <option value="">Select method</option>
                    @foreach(['Cash','Mobile Money','Bank Transfer','Card','Cheque','Other'] as $method)
                        <option value="{{ $method }}" @selected(old('payment_method') === $method)>{{ $method }}</option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-4">
                <label for="paid_to">Paid To / Recipient</label>
                <input id="paid_to" name="paid_to" type="text" class="form-control"
                       value="{{ old('paid_to') }}" placeholder="Person or company paid">
            </div>

            <div class="col-md-4">
                <label for="reference">Payment Reference</label>
                <input id="reference" name="reference" type="text" class="form-control"
                       value="{{ old('reference') }}" placeholder="Transaction or receipt number">
            </div>
        </div>

        <div class="expense-form-section mt-4"><i class="fas fa-paperclip me-2"></i>Supporting Documents</div>

        <div class="row g-3">
            <div class="col-12">
                <label for="receipt">Receipt / Supporting Document</label>
                <input id="receipt" name="receipt" type="file" class="form-control" accept=".jpg,.jpeg,.png,.pdf">
                <div class="expense-help">Optional. Accepted formats: JPG, PNG and PDF. Maximum file size: 5 MB.</div>
            </div>

            <div class="col-12">
                <label for="description">Description / Notes</label>
                <textarea id="description" name="description" class="form-control"
                          placeholder="Add any additional details about this expense...">{{ old('description') }}</textarea>
            </div>
        </div>

        <div class="alert alert-info small mt-4 mb-0">
            <i class="fas fa-info-circle me-2"></i>
            This expense will be saved as <strong>Pending</strong>. It will only be included in financial reports after approval.
        </div>

        <div class="d-flex flex-wrap justify-content-end gap-2 mt-4">
            <a href="{{ route('business.expenses.index', ['business' => $business->slug]) }}" class="expense-cancel">Cancel</a>
            <button type="submit" class="expense-submit"><i class="fas fa-paper-plane me-1"></i> Submit Expense</button>
        </div>
    </form>
</div>
@endsection
