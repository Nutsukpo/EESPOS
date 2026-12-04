@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold mb-1">Edit Product</h2>
            <p class="text-muted mb-0">Update product information and variation pricing.</p>
        </div>
        <a href="{{ route('business.products.show', ['business' => $business->slug, 'product' => $product->id]) }}"
           class="btn btn-outline-secondary">Back to Product</a>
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
          action="{{ route('business.products.update', ['business' => $business->slug, 'product' => $product->id]) }}"
          enctype="multipart/form-data"
          id="productForm">
        @csrf
        @method('PUT')

        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white py-3">
                <h5 class="mb-0">Product Information</h5>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Product Name *</label>
                        <input type="text" name="name" class="form-control"
                               value="{{ old('name', $product->name) }}" required maxlength="255">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Category</label>
                        <select name="category_id" class="form-select">
                            <option value="">Select category</option>
                            @foreach ($categories as $category)
                                <option value="{{ $category->id }}"
                                    @selected(old('category_id', $product->category_id) == $category->id)>
                                    {{ $category->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Brand</label>
                        <input type="text" name="brand" class="form-control"
                               value="{{ old('brand', $product->brand) }}" maxlength="255">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Product Type *</label>
                        <select name="product_type" class="form-select" required>
                            <option value="simple" @selected(old('product_type', $product->product_type) === 'simple')>Simple Product</option>
                            <option value="variable" @selected(old('product_type', $product->product_type) === 'variable')>Variable Product</option>
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Product Image</label>
                        <input type="file" name="image" id="productImage"
                               class="form-control" accept=".jpg,.jpeg,.png,.webp">
                        <small class="text-muted">JPG, JPEG, PNG or WEBP. Maximum 2MB.</small>

                        @if($product->image)
                            <div class="mt-3">
                                <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($product->image) }}"
                                     alt="{{ $product->name }}"
                                     style="width:110px;height:110px;object-fit:cover;border-radius:10px;">
                            </div>
                        @endif

                        <div class="mt-3" id="imagePreviewWrap" style="display:none;">
                            <img id="imagePreview" src="" alt="New product preview"
                                 style="width:110px;height:110px;object-fit:cover;border-radius:10px;">
                        </div>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Status *</label>
                        <select name="is_active" class="form-select" required>
                            <option value="1" @selected(old('is_active', (string) (int) $product->is_active) == '1')>Active</option>
                            <option value="0" @selected(old('is_active', (string) (int) $product->is_active) == '0')>Inactive</option>
                        </select>
                    </div>

                    <div class="col-12">
                        <label class="form-label">Description</label>
                        <textarea name="description" rows="3" class="form-control">{{ old('description', $product->description) }}</textarea>
                    </div>
                </div>
            </div>
        </div>

        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <div>
                    <h5 class="mb-0">Product Variations</h5>
                    <small class="text-muted">Update names, SKUs, prices and tax settings.</small>
                </div>
                <button type="button" class="btn btn-outline-success btn-sm"
                        id="addVariation">
                    + Add Variation
                </button>
            </div>

            <div class="card-body">
                <div class="alert alert-info">
                    Edit variation details and images below. Existing variations cannot be removed here
                    because their stock and movement history must remain protected. Branch stock
                    adjustments are available in the section below when you have permission.
                </div>

                <div id="variationsContainer">
                    @foreach($product->variations as $index => $variation)
                        <div class="variation-item" data-existing="1">
                            <div class="variation-heading">
                                <strong>Variation {{ $index + 1 }}</strong>
                                <span class="badge bg-secondary">Existing variation</span>
                            </div>

                            <input type="hidden" name="variations[{{ $index }}][id]"
                                   value="{{ $variation->id }}">

                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label">Variation Name *</label>
                                    <input name="variations[{{ $index }}][name]"
                                           class="form-control"
                                           value="{{ old("variations.$index.name", $variation->name) }}"
                                           maxlength="255" required>
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label">SKU *</label>
                                    <input name="variations[{{ $index }}][sku]"
                                           class="form-control"
                                           value="{{ old("variations.$index.sku", $variation->sku) }}"
                                           maxlength="255" required>
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label">Cost Price *</label>
                                    <input type="number" step="0.0001" min="0"
                                           name="variations[{{ $index }}][cost_price]"
                                           class="form-control"
                                           value="{{ old("variations.$index.cost_price", $variation->cost_price) }}" required>
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label">Selling Price *</label>
                                    <input type="number" step="0.0001" min="0"
                                           name="variations[{{ $index }}][selling_price]"
                                           class="form-control"
                                           value="{{ old("variations.$index.selling_price", $variation->selling_price) }}" required>
                                </div>

                                <div class="col-md-4">
                                    <label class="form-label">Tax Status</label>
                                    <select name="variations[{{ $index }}][tax_status]" class="form-select">
                                        <option value="taxable" @selected(old("variations.$index.tax_status", $variation->tax_status) === 'taxable')>Taxable</option>
                                        <option value="exempt" @selected(old("variations.$index.tax_status", $variation->tax_status) === 'exempt')>Exempt</option>
                                        <option value="zero_rated" @selected(old("variations.$index.tax_status", $variation->tax_status) === 'zero_rated')>Zero Rated</option>
                                    </select>
                                </div>

                                <div class="col-md-4">
                                    <label class="form-label">Tax Rate (%)</label>
                                    <input type="number" step="0.0001" min="0" max="100"
                                           name="variations[{{ $index }}][tax_rate]"
                                           class="form-control"
                                           value="{{ old("variations.$index.tax_rate", $variation->tax_rate) }}">
                                </div>

                                <div class="col-md-4 d-flex align-items-end">
                                    <div class="form-check mb-2">
                                        <input type="hidden" name="variations[{{ $index }}][tax_inclusive]" value="0">
                                        <input type="checkbox" class="form-check-input"
                                               name="variations[{{ $index }}][tax_inclusive]" value="1"
                                               id="taxInclusive{{ $index }}"
                                               @checked(old("variations.$index.tax_inclusive", $variation->tax_inclusive))>
                                        <label class="form-check-label" for="taxInclusive{{ $index }}">
                                            Price includes tax
                                        </label>
                                    </div>
                                </div>

                                <div class="col-12">
                                    <label class="form-label">Variation Image</label>

                                    @if($variation->image)
                                        <div class="mb-2">
                                            <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($variation->image) }}"
                                                 alt="{{ $variation->name }}"
                                                 style="width:100px;height:100px;object-fit:cover;border-radius:8px;">
                                        </div>
                                    @elseif($product->image)
                                        <div class="mb-2">
                                            <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($product->image) }}"
                                                 alt="{{ $product->name }}"
                                                 style="width:100px;height:100px;object-fit:cover;border-radius:8px;">
                                            <small class="text-muted d-block">Showing the product's fallback image.</small>
                                        </div>
                                    @else
                                        <small class="text-muted d-block mb-2">No image uploaded yet.</small>
                                    @endif

                                    <input type="file"
                                           name="variations[{{ $index }}][image]"
                                           class="form-control variation-image-input"
                                           accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
                                    <small class="text-muted">Choose a new image only if you want to replace the current one. Maximum 2MB.</small>

                                    <div class="mt-2 variation-image-preview-wrap" style="display:none;">
                                        <img class="variation-image-preview" src="" alt="New variation preview"
                                             style="width:100px;height:100px;object-fit:cover;border-radius:8px;">
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="text-muted small mt-2">
                    New variations will be created with zero stock at each active branch.
                </div>
            </div>
        </div>

        @if($canAdjustStock)
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white py-3">
                    <h5 class="mb-1">Branch Stock & Minimum Stock</h5>
                    <small class="text-muted">
                        Set the desired quantity for each existing variation. Differences are
                        recorded as stock adjustments.
                    </small>
                </div>

                <div class="card-body">
                    @if($branches->isNotEmpty() && $selectedBranch)
                        <div class="row g-3 align-items-end mb-4">
                            <div class="col-md-8">
                                <label class="form-label">Select Branch</label>
                                <select id="stockBranchSelector" class="form-select">
                                    @foreach($branches as $branch)
                                        <option value="{{ $branch->id }}"
                                            @selected((int) $selectedBranch->id === (int) $branch->id)>
                                            {{ $branch->name }}{{ $branch->is_main ? ' (Main Branch)' : '' }}
                                        </option>
                                    @endforeach
                                </select>
                                <small class="text-muted">
                                    Load a branch before editing its stock. Changing branches reloads this page.
                                </small>
                            </div>
                            <div class="col-md-4">
                                <button type="button" id="loadStockBranch"
                                        class="btn btn-outline-success w-100">
                                    Load Selected Branch
                                </button>
                            </div>
                        </div>

                        <input type="hidden" name="branch_id" value="{{ $selectedBranch->id }}">

                        <div class="alert alert-warning">
                            Increasing stock creates a new batch. Reducing stock consumes existing
                            batches in expiry-date order. Existing batch expiry dates are never overwritten.
                        </div>

                        @foreach($product->variations as $variation)
                            @php
                                $inventory = $inventories->get($variation->id);
                                $batches = $stockBatches->get($variation->id, collect());
                            @endphp

                            <div class="variation-item">
                                <div class="variation-heading">
                                    <strong>{{ $variation->name }}</strong>
                                    <span class="badge bg-secondary">
                                        Current stock: {{ number_format((float) ($inventory?->quantity ?? 0), 4) }}
                                    </span>
                                </div>

                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label class="form-label">Target Stock Quantity</label>
                                        <input type="number" min="0" step="0.0001"
                                               name="stock[{{ $variation->id }}][target_quantity]"
                                               class="form-control"
                                               value="{{ old("stock.{$variation->id}.target_quantity", $inventory?->quantity ?? 0) }}"
                                               required>
                                    </div>

                                    <div class="col-md-6">
                                        <label class="form-label">Minimum Stock Level</label>
                                        <input type="number" min="0" step="0.0001"
                                               name="stock[{{ $variation->id }}][minimum_stock]"
                                               class="form-control"
                                               value="{{ old("stock.{$variation->id}.minimum_stock", $inventory?->minimum_stock ?? 0) }}"
                                               required>
                                    </div>
                                </div>

                                <div class="mt-3">
                                    <strong class="small">Existing stock batches</strong>

                                    @forelse($batches as $batch)
                                        <div class="row g-2 align-items-end border rounded p-2 mt-2">
                                            <div class="col-md-4">
                                                <div class="small text-muted">Batch</div>
                                                <strong class="small">
                                                    {{ $batch->batch_number ?: 'Not specified' }}
                                                </strong>
                                                <div class="small text-muted">
                                                    Quantity: {{ number_format((float) $batch->quantity, 4) }}
                                                </div>
                                            </div>
                                            <div class="col-md-8">
                                                <label class="form-label small">
                                                    Batch Expiry Date
                                                </label>
                                                <input
                                                    type="date"
                                                    class="form-control form-control-sm"
                                                    name="stock[{{ $variation->id }}][batch_expiry_dates][{{ $batch->id }}]"
                                                    value="{{ $batch->expiry_date ? $batch->expiry_date->format('Y-m-d') : '' }}"
                                                >
                                            </div>
                                        </div>
                                    @empty
                                        <div class="small text-muted mt-1">
                                            No stock batches recorded for this variation.
                                        </div>
                                    @endforelse
                                </div>

                                <div class="row g-3 mt-2">
                                    <div class="col-md-6">
                                        <label class="form-label">New Batch Number</label>
                                        <input type="text"
                                               name="stock[{{ $variation->id }}][new_batch_number]"
                                               class="form-control"
                                               value="{{ old("stock.{$variation->id}.new_batch_number") }}"
                                               maxlength="255">
                                    </div>

                                    <div class="col-md-6">
                                        <label class="form-label">New Batch Expiry Date</label>
                                        <input type="date"
                                               name="stock[{{ $variation->id }}][new_batch_expiry_date]"
                                               class="form-control"
                                               min="{{ now()->toDateString() }}"
                                               value="{{ old("stock.{$variation->id}.new_batch_expiry_date") }}">
                                    </div>
                                </div>

                                <small class="text-muted d-block mt-2">
                                    New batch details are used only when the target quantity is higher
                                    than the current quantity.
                                </small>
                            </div>
                        @endforeach
                    @else
                        <div class="alert alert-info mb-0">
                            No active branches are currently available to you for stock adjustment.
                        </div>
                    @endif
                </div>
            </div>
        @endif

        <div class="d-flex justify-content-end gap-2">
            <a href="{{ route('business.products.show', ['business' => $business->slug, 'product' => $product->id]) }}"
               class="btn btn-light border">Cancel</a>
            <button type="submit" class="btn btn-success px-4">Save Changes</button>
        </div>
    </form>
</div>

<style>
    .card { border-radius: 12px; }
    .card-header { border-bottom: 1px solid #edf0ed; }
    .form-control, .form-select { min-height: 43px; }
    .variation-item {
        border: 1px solid #e5eae5;
        border-radius: 10px;
        padding: 18px;
        margin-bottom: 15px;
        background: #fcfdfc;
    }
    .variation-heading {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 15px;
    }
</style>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const container = document.getElementById('variationsContainer');
    const addButton = document.getElementById('addVariation');
    const productTypeSelector = document.querySelector('select[name="product_type"]');
    const imageInput = document.getElementById('productImage');
    const branchSelector = document.getElementById('stockBranchSelector');
    const loadBranchButton = document.getElementById('loadStockBranch');
    let variationIndex = {{ $product->variations->count() }};

    if (branchSelector && loadBranchButton) {
        loadBranchButton.addEventListener('click', function () {
            const url = new URL(window.location.href);
            url.searchParams.set('branch_id', branchSelector.value);
            window.location.href = url.toString();
        });
    }

    function variationTemplate(index) {
        return `
            <div class="variation-item" data-new="1">
                <div class="variation-heading">
                    <strong>New Variation</strong>
                    <button type="button" class="btn btn-sm btn-outline-danger remove-variation">Remove</button>
                </div>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Variation Name *</label>
                        <input name="variations[${index}][name]" class="form-control"
                               maxlength="255" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">SKU *</label>
                        <input name="variations[${index}][sku]" class="form-control"
                               maxlength="255" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Cost Price *</label>
                        <input type="number" step="0.0001" min="0"
                               name="variations[${index}][cost_price]"
                               class="form-control" value="0" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Selling Price *</label>
                        <input type="number" step="0.0001" min="0"
                               name="variations[${index}][selling_price]"
                               class="form-control" value="0" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Tax Status</label>
                        <select name="variations[${index}][tax_status]" class="form-select">
                            <option value="taxable">Taxable</option>
                            <option value="exempt">Exempt</option>
                            <option value="zero_rated">Zero Rated</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Tax Rate (%)</label>
                        <input type="number" step="0.0001" min="0" max="100"
                               name="variations[${index}][tax_rate]"
                               class="form-control" value="0">
                    </div>
                    <div class="col-md-4 d-flex align-items-end">
                        <div class="form-check mb-2">
                            <input type="hidden" name="variations[${index}][tax_inclusive]" value="0">
                            <input type="checkbox" class="form-check-input"
                                   name="variations[${index}][tax_inclusive]" value="1"
                                   id="taxInclusive${index}">
                            <label class="form-check-label" for="taxInclusive${index}">
                                Price includes tax
                            </label>
                        </div>
                    </div>
                    <div class="col-12">
                        <label class="form-label">Variation Image <span class="text-danger">*</span></label>
                        <input type="file"
                               name="variations[${index}][image]"
                               class="form-control variation-image-input"
                               accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                               required>
                        <small class="text-muted">JPG, JPEG, PNG or WEBP. Maximum 2MB.</small>
                        <div class="mt-2 variation-image-preview-wrap" style="display:none;">
                            <img class="variation-image-preview" src="" alt="Variation preview"
                                 style="width:100px;height:100px;object-fit:cover;border-radius:8px;">
                        </div>
                    </div>
                </div>
            </div>`;
    }

    function updateVariationControls() {
        if (!addButton || !productTypeSelector) return;

        addButton.style.display =
            productTypeSelector.value === 'variable' ? '' : 'none';
    }

    if (productTypeSelector) {
        productTypeSelector.addEventListener('change', updateVariationControls);
        updateVariationControls();
    }

    if (addButton) {
        addButton.addEventListener('click', function () {
            container.insertAdjacentHTML('beforeend', variationTemplate(variationIndex++));
        });
    }

    container.addEventListener('click', function (event) {
        if (event.target.classList.contains('remove-variation')) {
            event.target.closest('[data-new="1"]').remove();
        }
    });

    container.addEventListener('change', function (event) {
        if (!event.target.classList.contains('variation-image-input')) return;

        const input = event.target;
        const file = input.files[0];
        const item = input.closest('.variation-item');
        const previewWrap = item.querySelector('.variation-image-preview-wrap');
        const preview = item.querySelector('.variation-image-preview');

        if (!file) {
            previewWrap.style.display = 'none';
            return;
        }

        if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type) ||
            file.size > 2 * 1024 * 1024) {
            alert('Please select a JPG, JPEG, PNG or WEBP image no larger than 2MB.');
            input.value = '';
            previewWrap.style.display = 'none';
            return;
        }

        const reader = new FileReader();
        reader.onload = function (event) {
            preview.src = event.target.result;
            previewWrap.style.display = 'block';
        };
        reader.readAsDataURL(file);
    });

    imageInput.addEventListener('change', function () {
        const file = this.files[0];
        if (!file) return;

        if (file.size > 2 * 1024 * 1024) {
            alert('The product image must not exceed 2MB.');
            this.value = '';
            return;
        }

        const reader = new FileReader();
        reader.onload = function (event) {
            document.getElementById('imagePreview').src = event.target.result;
            document.getElementById('imagePreviewWrap').style.display = 'block';
        };
        reader.readAsDataURL(file);
    });
});
</script>
@endsection
