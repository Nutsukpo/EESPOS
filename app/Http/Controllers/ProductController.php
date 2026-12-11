<?php

namespace App\Http\Controllers;

use App\Models\Business;
use App\Models\Branch;
use App\Models\BranchInventory;
use App\Models\Product;
use App\Models\ProductVariation;
use App\Models\ProductCategory;
use App\Models\StockMovement;
use App\Models\StockBatch;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ProductController extends Controller
{
    private function currentBusiness(Request $request): Business
    {
        $business = $request->attributes->get('current_business');

        abort_unless($business instanceof Business, 403);

        return $business;
    }

    private function accessibleBranches(Request $request, Business $business)
    {
        $user = $request->user();

        $query = Branch::query()
            ->where('business_id', $business->id)
            ->where('is_active', true);

        if ((int) $business->owner_id !== (int) $user->id) {
            $query->whereHas('users', function ($users) use ($user) {
                $users->where('users.id', $user->id);
            });
        }

        return $query->orderByDesc('is_main')->orderBy('name');
    }

    public function index(Request $request, Business $business)
    {
        abort_unless($request->user()->can('products.view'), 403);

        $branches = Branch::where('business_id', $business->id)
            ->where('is_active', true)
            ->orderByDesc('is_main')
            ->orderBy('name')
            ->get();

        $selectedBranch = $branches->firstWhere(
            'id',
            (int) $request->query('branch_id')
        ) ?? $branches->firstWhere('is_main', true) ?? $branches->first();

        $query = Product::query()
            ->where('business_id', $business->id)
            ->with(['category', 'variations'])
            ->withCount('variations');

        if ($request->filled('search')) {
            $search = trim($request->search);

            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('brand', 'like', "%{$search}%")
                    ->orWhereHas('variations', function ($variation) use ($search) {
                        $variation->where('sku', 'like', "%{$search}%");
                    });
            });
        }

        if ($request->filled('category')) {
            $query->where('category_id', $request->category);
        }

        if ($request->filled('status')) {
            $query->where('is_active', $request->status === 'active');
        }

        if ($request->filled('type') &&
            in_array($request->type, ['simple', 'variable'], true)) {
            $query->where('product_type', $request->type);
        }

        $products = $query->latest()->paginate(15)->withQueryString();

        $variationIds = $products->getCollection()
            ->flatMap(fn ($product) => $product->variations->pluck('id'))
            ->unique()
            ->values();

        $inventories = collect();
        $openingStocks = collect();
        $expiryBatches = collect();

        if ($selectedBranch && $variationIds->isNotEmpty()) {
            $expiryBatches = StockBatch::where('business_id', $business->id)
                ->where('branch_id', $selectedBranch->id)
                ->whereIn('product_variation_id', $variationIds)
                ->where('quantity', '>', 0)
                ->whereNotNull('expiry_date')
                ->orderBy('expiry_date')
                ->get()
                ->groupBy('product_variation_id');

            $inventories = BranchInventory::where('business_id', $business->id)
                ->where('branch_id', $selectedBranch->id)
                ->whereIn('product_variation_id', $variationIds)
                ->get()
                ->keyBy('product_variation_id');

            $openingStocks = StockMovement::where('business_id', $business->id)
                ->where('branch_id', $selectedBranch->id)
                ->whereIn('product_variation_id', $variationIds)
                ->where('movement_type', 'opening_stock')
                ->where('direction', 'in')
                ->selectRaw('product_variation_id, SUM(quantity) as total')
                ->groupBy('product_variation_id')
                ->pluck('total', 'product_variation_id');
        }

        foreach ($products as $product) {
            $productVariationIds = $product->variations->pluck('id');

            $product->setAttribute(
                'opening_stock',
                $productVariationIds->sum(
                    fn ($id) => (float) ($openingStocks[$id] ?? 0)
                )
            );

            $product->setAttribute(
                'current_stock',
                $productVariationIds->sum(
                    fn ($id) => (float) ($inventories->get($id)?->quantity ?? 0)
                )
            );

            $product->setAttribute(
                'minimum_stock',
                $productVariationIds->sum(
                    fn ($id) => (float) ($inventories->get($id)?->minimum_stock ?? 0)
                )
            );

            $nearestExpiryBatch = $productVariationIds
                ->flatMap(fn ($id) => $expiryBatches->get($id, collect()))
                ->sortBy('expiry_date')
                ->first();

            $product->setAttribute(
                'nearest_expiry_date',
                $nearestExpiryBatch?->expiry_date
            );
        }

        $categories = ProductCategory::where('business_id', $business->id)
            ->orderBy('name')
            ->get();

        $statistics = [
            'total' => Product::where('business_id', $business->id)->count(),
            'active' => Product::where('business_id', $business->id)
                ->where('is_active', true)->count(),
            'inactive' => Product::where('business_id', $business->id)
                ->where('is_active', false)->count(),
            'variable' => Product::where('business_id', $business->id)
                ->where('product_type', 'variable')->count(),
        ];

        return view('businesses.products.index', compact(
            'business',
            'products',
            'categories',
            'statistics',
            'branches',
            'selectedBranch'
        ));
    }

    public function export(Request $request, Business $business)
    {
        abort_unless($request->user()->can('products.view'), 403);

        $branches = $this->accessibleBranches($request, $business)->get();

        $selectedBranch = $branches->firstWhere(
            'id',
            (int) $request->query('branch_id')
        ) ?? $branches->firstWhere('is_main', true) ?? $branches->first();

        $query = Product::query()
            ->where('business_id', $business->id)
            ->with(['category', 'variations']);

        if ($request->filled('search')) {
            $search = trim($request->query('search'));

            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('brand', 'like', "%{$search}%")
                    ->orWhereHas('variations', function ($variation) use ($search) {
                        $variation->where('sku', 'like', "%{$search}%");
                    });
            });
        }

        if ($request->filled('category')) {
            $query->where('category_id', $request->query('category'));
        }

        if ($request->filled('status')) {
            $query->where('is_active', $request->query('status') === 'active');
        }

        if (in_array($request->query('type'), ['simple', 'variable'], true)) {
            $query->where('product_type', $request->query('type'));
        }

        $products = $query->latest()->get();

        $variationIds = $products->flatMap(
            fn ($product) => $product->variations->pluck('id')
        )->unique()->values();

        $inventories = collect();
        $openingStocks = collect();
        $expiryBatches = collect();

        if ($selectedBranch && $variationIds->isNotEmpty()) {
            $inventories = BranchInventory::query()
                ->where('business_id', $business->id)
                ->where('branch_id', $selectedBranch->id)
                ->whereIn('product_variation_id', $variationIds)
                ->get()
                ->keyBy('product_variation_id');

            $openingStocks = StockMovement::query()
                ->where('business_id', $business->id)
                ->where('branch_id', $selectedBranch->id)
                ->whereIn('product_variation_id', $variationIds)
                ->where('movement_type', 'opening_stock')
                ->where('direction', 'in')
                ->selectRaw('product_variation_id, SUM(quantity) as total')
                ->groupBy('product_variation_id')
                ->pluck('total', 'product_variation_id');

            $expiryBatches = StockBatch::query()
                ->where('business_id', $business->id)
                ->where('branch_id', $selectedBranch->id)
                ->whereIn('product_variation_id', $variationIds)
                ->where('quantity', '>', 0)
                ->whereNotNull('expiry_date')
                ->orderBy('expiry_date')
                ->get()
                ->groupBy('product_variation_id');
        }

        $filename = 'products-' . now()->format('Y-m-d-His') . '.csv';

        return response()->streamDownload(function () use (
            $products,
            $inventories,
            $openingStocks,
            $expiryBatches,
            $selectedBranch
        ) {
            $output = fopen('php://output', 'w');

            // UTF-8 BOM supports correct display of names in Microsoft Excel.
            fwrite($output, "\xEF\xBB\xBF");

            fputcsv($output, [
                'Product',
                'Brand',
                'Category',
                'Product Type',
                'Variation',
                'SKU',
                'Cost Price',
                'Selling Price',
                'Opening Stock',
                'Current Stock',
                'Minimum Stock',
                'Nearest Expiry Date',
                'Product Status',
                'Branch',
            ]);

            $safeText = static function ($value): string {
                $value = (string) ($value ?? '');

                return preg_match('/^[\s]*[=+\-@]/u', $value)
                    ? "'" . $value
                    : $value;
            };

            foreach ($products as $product) {
                $variations = $product->variations;

                if ($variations->isEmpty()) {
                    $variations = collect([null]);
                }

                foreach ($variations as $variation) {
                    $inventory = $variation
                        ? $inventories->get($variation->id)
                        : null;

                    $nearestExpiry = $variation
                        ? $expiryBatches->get($variation->id, collect())->first()
                        : null;

                    fputcsv($output, [
                        $safeText($product->name),
                        $safeText($product->brand),
                        $safeText($product->category?->name),
                        $safeText(ucfirst($product->product_type)),
                        $safeText($variation?->name),
                        $safeText($variation?->sku),
                        $variation?->cost_price ?? '',
                        $variation?->selling_price ?? '',
                        $variation ? (float) ($openingStocks[$variation->id] ?? 0) : '',
                        $variation ? (float) ($inventory?->quantity ?? 0) : '',
                        $variation ? (float) ($inventory?->minimum_stock ?? 0) : '',
                        $nearestExpiry?->expiry_date?->format('Y-m-d') ?? '',
                        $product->is_active ? 'Active' : 'Inactive',
                        $safeText($selectedBranch?->name),
                    ]);
                }
            }

            fclose($output);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function gallery(Request $request, Business $business)
    {
        abort_unless($request->user()->can('products.view'), 403);

        $branches = $this->accessibleBranches($request, $business)->get();

        $selectedBranch = $branches->firstWhere(
            'id',
            (int) $request->query('branch_id')
        ) ?? $branches->firstWhere('is_main', true) ?? $branches->first();

        $query = ProductVariation::query()
            ->where('business_id', $business->id)
            ->where('is_active', true)
            ->whereHas('product', function ($product) use ($business) {
                $product->where('business_id', $business->id)
                    ->where('is_active', true);
            })
            ->with(['product.category']);

        if ($request->filled('search')) {
            $search = trim($request->search);

            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('sku', 'like', "%{$search}%")
                    ->orWhereHas('product', function ($product) use ($search) {
                        $product->where('name', 'like', "%{$search}%")
                            ->orWhere('brand', 'like', "%{$search}%");
                    });
            });
        }

        if ($request->filled('category')) {
            $query->whereHas('product', function ($product) use ($request) {
                $product->where('category_id', $request->category);
            });
        }

        $stockFilter = $request->query('stock');

        if ($selectedBranch && $stockFilter === 'in_stock') {
            $query->whereHas('inventories', function ($inventory) use ($business, $selectedBranch) {
                $inventory->where('business_id', $business->id)
                    ->where('branch_id', $selectedBranch->id)
                    ->where('quantity', '>', 0);
            });
        } elseif ($selectedBranch && $stockFilter === 'out_of_stock') {
            $query->whereDoesntHave('inventories', function ($inventory) use ($business, $selectedBranch) {
                $inventory->where('business_id', $business->id)
                    ->where('branch_id', $selectedBranch->id)
                    ->where('quantity', '>', 0);
            });
        }

        $variations = $query->latest()->paginate(24)->withQueryString();

        $inventories = collect();

        if ($selectedBranch && $variations->isNotEmpty()) {
            $inventories = BranchInventory::query()
                ->where('business_id', $business->id)
                ->where('branch_id', $selectedBranch->id)
                ->whereIn('product_variation_id', $variations->pluck('id'))
                ->get()
                ->keyBy('product_variation_id');
        }

        $categories = ProductCategory::where('business_id', $business->id)
            ->orderBy('name')
            ->get();

        return view('businesses.products.gallery', compact(
            'business',
            'variations',
            'branches',
            'selectedBranch',
            'inventories',
            'categories',
            'stockFilter'
        ));
    }

    public function create(Request $request, Business $business)
    {
        abort_unless($request->user()->can('products.create'), 403);

        $categories = ProductCategory::where('business_id', $business->id)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $branches = Branch::where('business_id', $business->id)
            ->where('is_active', true)
            ->orderByDesc('is_main')
            ->orderBy('name')
            ->get();

        return view('businesses.products.create', compact(
            'business',
            'categories',
            'branches'
        ));
    }

    public function store(Request $request, Business $business)
    {
        abort_unless($request->user()->can('products.create'), 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'category_id' => [
                'nullable',
                Rule::exists('product_categories', 'id')
                    ->where('business_id', $business->id)
                    ->where('is_active', true),
            ],
            'description' => ['nullable', 'string'],
            'brand' => ['nullable', 'string', 'max:255'],
            'product_type' => ['required', Rule::in(['simple', 'variable'])],
            'is_active' => ['required', 'boolean'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'branch_id' => [
                'required',
                Rule::exists('branches', 'id')
                    ->where('business_id', $business->id)
                    ->where('is_active', true),
            ],

            'variations' => ['required', 'array', 'min:1'],
            'variations.*.name' => ['required', 'string', 'max:255'],
            'variations.*.image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'variations.*.sku' => [
                'required',
                'string',
                'max:255',
                'distinct',
                Rule::unique('product_variations', 'sku')
                    ->where('business_id', $business->id),
            ],
            'variations.*.cost_price' => ['required', 'numeric', 'min:0'],
            'variations.*.selling_price' => ['required', 'numeric', 'min:0'],
            'variations.*.opening_quantity' => ['required', 'numeric', 'min:0'],
            'variations.*.expiry_date' => ['nullable', 'date'],
            'variations.*.minimum_stock' => ['required', 'numeric', 'min:0'],
            'variations.*.tax_status' => [
                'required',
                Rule::in(['taxable', 'exempt', 'zero_rated']),
            ],
            'variations.*.tax_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'variations.*.tax_inclusive' => ['nullable', 'boolean'],
        ]);

        if ($validated['product_type'] === 'simple' &&
            count($validated['variations']) !== 1) {
            throw ValidationException::withMessages([
                'variations' => 'A simple product must have exactly one variation.',
            ]);
        }

        $imagePath = $request->hasFile('image')
            ? $request->file('image')->store('products/' . $business->id, 'public')
            : null;

        DB::transaction(function () use ($validated, $business, $imagePath, $request) {
            $product = Product::create([
                'business_id' => $business->id,
                'category_id' => $validated['category_id'] ?? null,
                'name' => $validated['name'],
                'description' => $validated['description'] ?? null,
                'brand' => $validated['brand'] ?? null,
                'product_type' => $validated['product_type'],
                'is_active' => $validated['is_active'],
                'image' => $imagePath,
            ]);

            foreach ($validated['variations'] as $variationIndex => $variationData) {
                $variationImagePath = $request->file("variations.{$variationIndex}.image")
                    ->store('products/' . $business->id . '/variations', 'public');

                $variation = $product->variations()->create([
                    'business_id' => $business->id,
                    'name' => $variationData['name'],
                    'sku' => trim($variationData['sku']),
                    'image' => $variationImagePath,
                    'cost_price' => $variationData['cost_price'],
                    'selling_price' => $variationData['selling_price'],
                    'tax_status' => $variationData['tax_status'],
                    'tax_rate' => $variationData['tax_rate'] ?? 0,
                    'tax_inclusive' => $variationData['tax_inclusive'] ?? false,
                    'is_active' => true,
                ]);

                $openingQuantity = (float) $variationData['opening_quantity'];

                BranchInventory::create([
                    'business_id' => $business->id,
                    'branch_id' => $validated['branch_id'],
                    'product_variation_id' => $variation->id,
                    'quantity' => $openingQuantity,
                    'minimum_stock' => $variationData['minimum_stock'],
                    'last_stocked_at' => $openingQuantity > 0 ? now() : null,
                ]);

                if ($openingQuantity > 0) {
                    $batch = StockBatch::create([
                        'business_id' => $business->id,
                        'branch_id' => $validated['branch_id'],
                        'product_variation_id' => $variation->id,
                        'batch_number' => null,
                        'expiry_date' => $variationData['expiry_date'] ?? null,
                        'received_quantity' => $openingQuantity,
                        'quantity' => $openingQuantity,
                        'received_at' => now(),
                        'created_by' => $request->user()->id,
                        'notes' => 'Opening stock recorded during product creation.',
                    ]);

                    StockMovement::create([
                        'business_id' => $business->id,
                        'branch_id' => $validated['branch_id'],
                        'product_variation_id' => $variation->id,
                        'stock_batch_id' => $batch->id,
                        'user_id' => $request->user()->id,
                        'movement_type' => 'opening_stock',
                        'direction' => 'in',
                        'quantity' => $openingQuantity,
                        'reference_type' => 'stock_batch',
                        'reference_id' => $batch->id,
                        'reference_number' => $batch->batch_number,
                        'notes' => 'Opening stock recorded during product creation.',
                        'moved_at' => now(),
                    ]);
                }
            }
        });

        return redirect()
            ->route('business.products.index', ['business' => $business->slug])
            ->with('success', 'Product created successfully.');
    }


    public function show(Request $request, Business $business, int $product)
    {
        abort_unless($request->user()->can('products.view'), 403);

        $product = Product::where('business_id', $business->id)
            ->with([
                'category',
                'variations.inventories.branch',
                'variations.stockMovements' => fn ($query) => $query
                    ->with(['branch', 'user'])
                    ->latest('moved_at'),
            ])
            ->findOrFail($product);

        return view('businesses.products.show', compact('business', 'product'));
    }

    public function edit(Request $request, Business $business, int $product)
    {
        abort_unless($request->user()->can('products.edit'), 403);

        $product = Product::where('business_id', $business->id)
            ->with('variations')
            ->findOrFail($product);

        $categories = ProductCategory::where('business_id', $business->id)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $canAdjustStock = $request->user()->can('inventory.adjust');
        $branches = $canAdjustStock
            ? $this->accessibleBranches($request, $business)->get()
            : collect();

        $selectedBranch = $branches->firstWhere(
            'id',
            (int) $request->query('branch_id')
        ) ?? $branches->firstWhere('is_main', true) ?? $branches->first();

        $inventories = collect();
        $stockBatches = collect();

        if ($selectedBranch) {
            $variationIds = $product->variations->pluck('id');

            $inventories = BranchInventory::query()
                ->where('business_id', $business->id)
                ->where('branch_id', $selectedBranch->id)
                ->whereIn('product_variation_id', $variationIds)
                ->get()
                ->keyBy('product_variation_id');

            $stockBatches = StockBatch::query()
                ->where('business_id', $business->id)
                ->where('branch_id', $selectedBranch->id)
                ->whereIn('product_variation_id', $variationIds)
                ->orderByRaw('expiry_date IS NULL')
                ->orderBy('expiry_date')
                ->orderBy('id')
                ->get()
                ->groupBy('product_variation_id');
        }

        return view('businesses.products.edit', compact(
            'business',
            'product',
            'categories',
            'canAdjustStock',
            'branches',
            'selectedBranch',
            'inventories',
            'stockBatches'
        ));
    }

    public function update(Request $request, Business $business, int $product)
    {
        abort_unless($request->user()->can('products.edit'), 403);

        $product = Product::where('business_id', $business->id)
            ->with('variations')
            ->findOrFail($product);

        $canAdjustStock = $request->user()->can('inventory.adjust');

        if ($request->exists('stock') && !$canAdjustStock) {
            abort(403);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'category_id' => [
                'nullable',
                Rule::exists('product_categories', 'id')
                    ->where('business_id', $business->id)
                    ->where('is_active', true),
            ],
            'description' => ['nullable', 'string'],
            'brand' => ['nullable', 'string', 'max:255'],
            'product_type' => ['required', Rule::in(['simple', 'variable'])],
            'is_active' => ['required', 'boolean'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'variations' => ['required', 'array', 'min:1'],
            'variations.*.id' => ['nullable', 'integer'],
            'variations.*.name' => ['required', 'string', 'max:255'],
            'variations.*.image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'variations.*.sku' => ['required', 'string', 'max:255', 'distinct'],
            'variations.*.cost_price' => ['required', 'numeric', 'min:0'],
            'variations.*.selling_price' => ['required', 'numeric', 'min:0'],
            'variations.*.tax_status' => [
                'required',
                Rule::in(['taxable', 'exempt', 'zero_rated']),
            ],
            'variations.*.tax_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'variations.*.tax_inclusive' => ['nullable', 'boolean'],
            'branch_id' => ['required_with:stock', 'nullable', 'integer'],
            'stock' => ['sometimes', 'array'],
            'stock.*.target_quantity' => [
                'required',
                'numeric',
                'min:0',
                'regex:/^\\d+(?:\\.\\d{1,4})?$/',
            ],
            'stock.*.minimum_stock' => [
                'required',
                'numeric',
                'min:0',
                'regex:/^\\d+(?:\\.\\d{1,4})?$/',
            ],
            'stock.*.new_batch_number' => ['nullable', 'string', 'max:255'],
            'stock.*.new_batch_expiry_date' => [
                'nullable',
                'date',
                'after_or_equal:today',
            ],
            'stock.*.batch_expiry_dates' => ['sometimes', 'array'],
            'stock.*.batch_expiry_dates.*' => ['nullable', 'date'],
        ]);

        if ($validated['product_type'] === 'simple' &&
            count($validated['variations']) !== 1) {
            throw ValidationException::withMessages([
                'variations' => 'A simple product must have exactly one variation.',
            ]);
        }

        $existingIds = $product->variations->pluck('id')->map(fn ($id) => (int) $id);
        $submittedIds = collect($validated['variations'])
            ->pluck('id')
            ->filter()
            ->map(fn ($id) => (int) $id);

        if ($existingIds->diff($submittedIds)->isNotEmpty()) {
            throw ValidationException::withMessages([
                'variations' => 'Existing variations cannot be removed here because they may have stock history.',
            ]);
        }

        $stockBranch = null;

        if (!empty($validated['stock'])) {
            $stockBranch = $this->accessibleBranches($request, $business)
                ->whereKey($validated['branch_id'])
                ->first();

            if (!$stockBranch) {
                throw ValidationException::withMessages([
                    'branch_id' => 'You do not have access to the selected branch.',
                ]);
            }

            $submittedStockIds = collect(array_keys($validated['stock']))
                ->map(fn ($id) => (int) $id);

            if ($existingIds->diff($submittedStockIds)->isNotEmpty() ||
                $submittedStockIds->diff($existingIds)->isNotEmpty()) {
                throw ValidationException::withMessages([
                    'stock' => 'Stock adjustments must match the existing variations of this product.',
                ]);
            }
        }

        foreach ($validated['variations'] as $variationData) {
            $variationId = $variationData['id'] ?? null;

            if ($variationId && !$existingIds->contains((int) $variationId)) {
                throw ValidationException::withMessages([
                    'variations' => 'One of the selected variations does not belong to this product.',
                ]);
            }

            $skuRule = Rule::unique('product_variations', 'sku')
                ->where('business_id', $business->id);

            if ($variationId) {
                $skuRule->ignore($variationId);
            }

            $validator = validator(
                ['sku' => $variationData['sku']],
                ['sku' => [$skuRule]]
            );

            if ($validator->fails()) {
                throw ValidationException::withMessages([
                    'variations' => 'Each variation SKU must be unique within this business.',
                ]);
            }
        }

        foreach ($validated['variations'] as $variationIndex => $variationData) {
            if (empty($variationData['id']) &&
                !$request->hasFile("variations.{$variationIndex}.image")) {
                throw ValidationException::withMessages([
                    "variations.{$variationIndex}.image" =>
                        'An image is required for every new variation.',
                ]);
            }
        }

        $oldImagePath = $product->image;
        $oldVariationImagePaths = [];

        $newImagePath = $request->hasFile('image')
            ? $request->file('image')->store('products/' . $business->id, 'public')
            : null;

        DB::transaction(function () use (
            $validated,
            $business,
            $product,
            $newImagePath,
            $request,
            $stockBranch,
            &$oldVariationImagePaths
        ) {
            $product->update([
                'category_id' => $validated['category_id'] ?? null,
                'name' => $validated['name'],
                'description' => $validated['description'] ?? null,
                'brand' => $validated['brand'] ?? null,
                'product_type' => $validated['product_type'],
                'is_active' => $validated['is_active'],
                'image' => $newImagePath ?? $product->image,
            ]);

            foreach ($validated['variations'] as $variationIndex => $variationData) {
                $variationValues = [
                    'name' => $variationData['name'],
                    'sku' => trim($variationData['sku']),
                    'cost_price' => $variationData['cost_price'],
                    'selling_price' => $variationData['selling_price'],
                    'tax_status' => $variationData['tax_status'],
                    'tax_rate' => $variationData['tax_rate'] ?? 0,
                    'tax_inclusive' => $variationData['tax_inclusive'] ?? false,
                ];

                if ($request->hasFile("variations.{$variationIndex}.image")) {
                    $variationImagePath = $request->file("variations.{$variationIndex}.image")
                        ->store('products/' . $business->id . '/variations', 'public');

                    $variationValues['image'] = $variationImagePath;
                }

                if (!empty($variationData['id'])) {
                    $existingVariation = $product->variations()
                        ->where('business_id', $business->id)
                        ->whereKey($variationData['id'])
                        ->firstOrFail();

                    if (!empty($variationValues['image']) && $existingVariation->image) {
                        $oldVariationImagePaths[] = $existingVariation->image;
                    }

                    $existingVariation->update($variationValues);
                } else {
                    $variation = $product->variations()->create(array_merge(
                        $variationValues,
                        [
                            'business_id' => $business->id,
                            'is_active' => true,
                        ]
                    ));

                    $branches = Branch::where('business_id', $business->id)
                        ->where('is_active', true)
                        ->get();

                    foreach ($branches as $branch) {
                        BranchInventory::create([
                            'business_id' => $business->id,
                            'branch_id' => $branch->id,
                            'product_variation_id' => $variation->id,
                            'quantity' => 0,
                            'minimum_stock' => 0,
                        ]);
                    }
                }
            }

            if ($stockBranch && !empty($validated['stock'])) {
                foreach ($validated['stock'] as $variationId => $stockData) {
                    $variationId = (int) $variationId;

                    $inventory = BranchInventory::query()
                        ->where('business_id', $business->id)
                        ->where('branch_id', $stockBranch->id)
                        ->where('product_variation_id', $variationId)
                        ->lockForUpdate()
                        ->first();

                    if (!$inventory) {
                        $inventory = BranchInventory::create([
                            'business_id' => $business->id,
                            'branch_id' => $stockBranch->id,
                            'product_variation_id' => $variationId,
                            'quantity' => 0,
                            'minimum_stock' => 0,
                        ]);

                        $inventory = BranchInventory::query()
                            ->whereKey($inventory->id)
                            ->lockForUpdate()
                            ->firstOrFail();
                    }

                    $currentQuantity = round((float) $inventory->quantity, 4);
                    $targetQuantity = round((float) $stockData['target_quantity'], 4);
                    $difference = round($targetQuantity - $currentQuantity, 4);

                    if ($difference < 0) {
                        $batches = StockBatch::query()
                            ->where('business_id', $business->id)
                            ->where('branch_id', $stockBranch->id)
                            ->where('product_variation_id', $variationId)
                            ->where('quantity', '>', 0)
                            ->orderByRaw('expiry_date IS NULL')
                            ->orderBy('expiry_date')
                            ->orderBy('id')
                            ->lockForUpdate()
                            ->get();

                        $batchTotal = round(
                            (float) $batches->sum(fn ($batch) => (float) $batch->quantity),
                            4
                        );

                        if (abs($batchTotal - $currentQuantity) > 0.0001) {
                            throw ValidationException::withMessages([
                                'stock' => 'Stock for this variation cannot be reduced because its batch total does not match the branch inventory balance. Please reconcile it in Stock Management first.',
                            ]);
                        }

                        $reductionRemaining = abs($difference);

                        if ($batchTotal + 0.0001 < $reductionRemaining) {
                            throw ValidationException::withMessages([
                                'stock' => 'The requested stock reduction exceeds the available batch quantities.',
                            ]);
                        }

                        foreach ($batches as $batch) {
                            if ($reductionRemaining <= 0) {
                                break;
                            }

                            $available = round((float) $batch->quantity, 4);
                            $taken = min($available, $reductionRemaining);

                            if ($taken <= 0) {
                                continue;
                            }

                            $batch->quantity = round($available - $taken, 4);
                            $batch->save();

                            StockMovement::create([
                                'business_id' => $business->id,
                                'branch_id' => $stockBranch->id,
                                'product_variation_id' => $variationId,
                                'stock_batch_id' => $batch->id,
                                'user_id' => $request->user()->id,
                                'movement_type' => 'adjustment',
                                'direction' => 'out',
                                'quantity' => $taken,
                                'reference_type' => StockBatch::class,
                                'reference_id' => $batch->id,
                                'reference_number' => $batch->batch_number,
                                'notes' => 'Stock reduction recorded from product edit.',
                                'moved_at' => now(),
                            ]);

                            $reductionRemaining = round($reductionRemaining - $taken, 4);
                        }

                        if ($reductionRemaining > 0.0001) {
                            throw ValidationException::withMessages([
                                'stock' => 'The requested reduction could not be fully allocated to stock batches.',
                            ]);
                        }
                    } elseif ($difference > 0) {
                        $increase = $difference;

                        $batch = StockBatch::create([
                            'business_id' => $business->id,
                            'branch_id' => $stockBranch->id,
                            'product_variation_id' => $variationId,
                            'batch_number' => $stockData['new_batch_number'] ?? null,
                            'expiry_date' => $stockData['new_batch_expiry_date'] ?? null,
                            'received_quantity' => $increase,
                            'quantity' => $increase,
                            'received_at' => now(),
                            'created_by' => $request->user()->id,
                            'notes' => 'Stock increase recorded from product edit.',
                        ]);

                        StockMovement::create([
                            'business_id' => $business->id,
                            'branch_id' => $stockBranch->id,
                            'product_variation_id' => $variationId,
                            'stock_batch_id' => $batch->id,
                            'user_id' => $request->user()->id,
                            'movement_type' => 'adjustment',
                            'direction' => 'in',
                            'quantity' => $increase,
                            'reference_type' => StockBatch::class,
                            'reference_id' => $batch->id,
                            'reference_number' => $batch->batch_number,
                            'notes' => 'Stock increase recorded from product edit.',
                            'moved_at' => now(),
                        ]);

                        $inventory->last_stocked_at = now();
                    }

                    $inventory->quantity = $targetQuantity;
                    $inventory->minimum_stock = round((float) $stockData['minimum_stock'], 4);
                    $inventory->save();

                    // Update expiry dates on existing batches without changing quantities.
                    foreach (($stockData['batch_expiry_dates'] ?? []) as $batchId => $expiryDate) {
                        $batch = StockBatch::query()
                            ->where('business_id', $business->id)
                            ->where('branch_id', $stockBranch->id)
                            ->where('product_variation_id', $variationId)
                            ->whereKey($batchId)
                            ->lockForUpdate()
                            ->firstOrFail();

                        $batch->expiry_date = $expiryDate ?: null;
                        $batch->save();
                    }
                }
            }
        });

        if ($newImagePath && $oldImagePath) {
            Storage::disk('public')->delete($oldImagePath);
        }

        foreach (array_unique($oldVariationImagePaths) as $oldVariationImagePath) {
            Storage::disk('public')->delete($oldVariationImagePath);
        }

        return redirect()
            ->route('business.products.index', ['business' => $business->slug])
            ->with('success', 'Product and selected-branch details updated successfully. Stock changes were recorded in the movement history.');
    }

    public function destroy(Request $request, Business $business, int $product)
    {
        abort_unless($request->user()->can('products.delete'), 403);

        $product = Product::where('business_id', $business->id)
            ->with('variations')
            ->findOrFail($product);

        $variationImagePaths = $product->variations
            ->pluck('image')
            ->filter()
            ->unique()
            ->values()
            ->all();

        DB::transaction(function () use ($product) {
            foreach ($product->variations as $variation) {
                $variation->delete();
            }

            $product->delete();
        });

        foreach ($variationImagePaths as $variationImagePath) {
            Storage::disk('public')->delete($variationImagePath);
        }

        return redirect()
            ->route('business.products.index', ['business' => $business->slug])
            ->with('success', 'Product deleted. Inventory and stock movement history have been preserved.');
    }

}
