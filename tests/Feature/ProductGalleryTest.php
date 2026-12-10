<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\BranchInventory;
use App\Models\Business;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\ProductVariation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class ProductGalleryTest extends TestCase
{
    use RefreshDatabase;

    protected User $owner;
    protected Business $business;
    protected Branch $branch;
    protected ProductCategory $category;

    protected function setUp(): void
    {
        parent::setUp();

        $registrar = app(PermissionRegistrar::class);
        $registrar->forgetCachedPermissions();
        $registrar->setPermissionsTeamId(null);

        Permission::firstOrCreate([
            'name' => 'products.view',
            'guard_name' => 'web',
        ]);

        $this->owner = User::factory()->create();

        $this->business = Business::create([
            'owner_id' => $this->owner->id,
            'name' => 'Gallery Test Business',
            'slug' => 'gallery-test-business',
            'business_type' => 'retail',
            'currency' => 'GHS',
            'is_active' => true,
        ]);

        $this->business->users()->attach($this->owner->id, [
            'status' => 'active',
            'joined_at' => now(),
        ]);

        $this->branch = Branch::create([
            'business_id' => $this->business->id,
            'name' => 'Main Branch',
            'code' => 'MAIN',
            'is_main' => true,
            'is_active' => true,
        ]);

        $this->category = ProductCategory::create([
            'business_id' => $this->business->id,
            'name' => 'Gallery Category',
            'is_active' => true,
        ]);

        $registrar->setPermissionsTeamId($this->business->id);

        $role = Role::create([
            'name' => 'Owner',
            'guard_name' => 'web',
            'business_id' => $this->business->id,
        ]);

        $role->givePermissionTo('products.view');
        $this->owner->assignRole($role);

        $registrar->setPermissionsTeamId(null);
        $registrar->forgetCachedPermissions();
    }

    protected function tearDown(): void
    {
        app(PermissionRegistrar::class)->setPermissionsTeamId(null);

        parent::tearDown();
    }

    private function createVariation(
        string $productName,
        string $variationName,
        string $sku,
        ?int $categoryId = null
    ): ProductVariation {
        $product = Product::create([
            'business_id' => $this->business->id,
            'category_id' => $categoryId,
            'name' => $productName,
            'brand' => 'Gallery Brand',
            'product_type' => 'variable',
            'is_active' => true,
        ]);

        return ProductVariation::create([
            'business_id' => $this->business->id,
            'product_id' => $product->id,
            'name' => $variationName,
            'sku' => $sku,
            'selling_price' => 100,
            'is_active' => true,
        ]);
    }

    public function test_owner_can_view_product_gallery(): void
    {
        $variation = $this->createVariation(
            'Gallery Shirt',
            'Blue',
            'GALLERY-001',
            $this->category->id
        );

        $response = $this->actingAs($this->owner)
            ->get(route('business.products.gallery', $this->business));

        $response->assertOk();
        $response->assertSee('Product Gallery');
        $response->assertSee('Gallery Shirt');
        $response->assertSee('Blue');
        $response->assertSee('GALLERY-001');
    }

    public function test_gallery_search_filters_by_product_name_and_sku(): void
    {
        $this->createVariation('Blue Shirt', 'Large', 'BLUE-001');
        $this->createVariation('Red Shirt', 'Small', 'RED-001');

        $response = $this->actingAs($this->owner)->get(
            route('business.products.gallery', [
                'business' => $this->business->slug,
                'search' => 'BLUE-001',
            ])
        );

        $response->assertOk();
        $response->assertSee('Blue Shirt');
        $response->assertDontSee('Red Shirt');
    }

    public function test_gallery_category_filter_only_shows_selected_category(): void
    {
        $this->createVariation(
            'Categorised Shirt',
            'Large',
            'CAT-001',
            $this->category->id
        );

        $this->createVariation(
            'Uncategorised Shirt',
            'Small',
            'UNCAT-001'
        );

        $response = $this->actingAs($this->owner)->get(
            route('business.products.gallery', [
                'business' => $this->business->slug,
                'category' => $this->category->id,
            ])
        );

        $response->assertOk();
        $response->assertSee('Categorised Shirt');
        $response->assertDontSee('Uncategorised Shirt');
    }

    public function test_gallery_in_stock_filter_uses_selected_branch(): void
    {
        $inStock = $this->createVariation('Available Shirt', 'Blue', 'IN-001');
        $outOfStock = $this->createVariation('Unavailable Shirt', 'Red', 'OUT-001');

        BranchInventory::create([
            'business_id' => $this->business->id,
            'branch_id' => $this->branch->id,
            'product_variation_id' => $inStock->id,
            'quantity' => 5,
        ]);

        BranchInventory::create([
            'business_id' => $this->business->id,
            'branch_id' => $this->branch->id,
            'product_variation_id' => $outOfStock->id,
            'quantity' => 0,
        ]);

        $response = $this->actingAs($this->owner)->get(
            route('business.products.gallery', [
                'business' => $this->business->slug,
                'stock' => 'in_stock',
            ])
        );

        $response->assertOk();
        $response->assertSee('Available Shirt');
        $response->assertDontSee('Unavailable Shirt');
    }

    public function test_gallery_out_of_stock_filter_includes_missing_inventory_records(): void
    {
        $inStock = $this->createVariation('Available Shirt', 'Blue', 'IN-002');
        $outOfStock = $this->createVariation('Unavailable Shirt', 'Red', 'OUT-002');

        BranchInventory::create([
            'business_id' => $this->business->id,
            'branch_id' => $this->branch->id,
            'product_variation_id' => $inStock->id,
            'quantity' => 5,
        ]);

        $response = $this->actingAs($this->owner)->get(
            route('business.products.gallery', [
                'business' => $this->business->slug,
                'stock' => 'out_of_stock',
            ])
        );

        $response->assertOk();
        $response->assertSee('Unavailable Shirt');
        $response->assertDontSee('Available Shirt');
    }

    public function test_user_without_products_view_cannot_view_gallery(): void
    {
        $user = User::factory()->create();

        $this->business->users()->attach($user->id, [
            'status' => 'active',
            'joined_at' => now(),
        ]);

        $response = $this->actingAs($user)
            ->get(route('business.products.gallery', $this->business));

        $response->assertForbidden();
    }

    public function test_gallery_does_not_show_another_business_products(): void
    {
        $this->createVariation('My Business Shirt', 'Blue', 'MINE-001');

        $otherOwner = User::factory()->create();

        $otherBusiness = Business::create([
            'owner_id' => $otherOwner->id,
            'name' => 'Other Gallery Business',
            'slug' => 'other-gallery-business',
            'business_type' => 'retail',
            'currency' => 'GHS',
            'is_active' => true,
        ]);

        $otherProduct = Product::create([
            'business_id' => $otherBusiness->id,
            'name' => 'Other Business Shirt',
            'product_type' => 'simple',
            'is_active' => true,
        ]);

        ProductVariation::create([
            'business_id' => $otherBusiness->id,
            'product_id' => $otherProduct->id,
            'name' => 'Green',
            'sku' => 'OTHER-001',
            'selling_price' => 100,
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->owner)
            ->get(route('business.products.gallery', $this->business));

        $response->assertOk();
        $response->assertSee('My Business Shirt');
        $response->assertDontSee('Other Business Shirt');
    }
}
