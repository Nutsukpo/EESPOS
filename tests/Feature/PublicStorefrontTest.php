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
use Tests\TestCase;

class PublicStorefrontTest extends TestCase
{
    use RefreshDatabase;

    protected User $owner;
    protected Business $business;
    protected Branch $branch;
    protected ProductCategory $category;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = User::factory()->create();

        $this->business = Business::create([
            'owner_id' => $this->owner->id,
            'name' => 'Public Store Test',
            'slug' => 'public-store-test',
            'business_type' => 'retail',
            'currency' => 'GHS',
            'is_active' => true,
            'approval_status' => 'approved',
            'storefront_enabled' => true,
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
            'name' => 'Public Category',
            'is_active' => true,
        ]);
    }

    private function createProduct(
        string $name,
        string $variationName,
        bool $productPublic = true,
        bool $variationPublic = true,
        bool $productActive = true,
        bool $variationActive = true,
        ?int $businessId = null
    ): ProductVariation {
        $businessId ??= $this->business->id;

        $product = Product::create([
            'business_id' => $businessId,
            'category_id' => $businessId === $this->business->id
                ? $this->category->id
                : null,
            'name' => $name,
            'brand' => 'Test Brand',
            'product_type' => 'variable',
            'is_active' => $productActive,
            'is_public' => $productPublic,
        ]);

        return ProductVariation::create([
            'business_id' => $businessId,
            'product_id' => $product->id,
            'name' => $variationName,
            'sku' => 'PRIVATE-SKU-' . $product->id,
            'cost_price' => 17.1234,
            'selling_price' => 100,
            'is_active' => $variationActive,
            'is_public' => $variationPublic,
        ]);
    }

    public function test_guest_can_view_enabled_public_store(): void
    {
        $this->createProduct('Public Shirt', 'Blue');

        $response = $this->get(route('storefront.show', $this->business->slug));

        $response->assertOk();
        $response->assertSee('Public Store Test');
        $response->assertSee('Public Shirt');
        $response->assertSee('Blue');
        $response->assertSee('GHS');
        $response->assertSee('100.00');
    }

    public function test_disabled_storefront_is_not_publicly_accessible(): void
    {
        $this->business->update(['storefront_enabled' => false]);

        $this->get(route('storefront.show', $this->business->slug))
            ->assertNotFound();
    }

    public function test_inactive_or_unapproved_business_is_not_publicly_accessible(): void
    {
        $this->business->update(['is_active' => false]);

        $this->get(route('storefront.show', $this->business->slug))
            ->assertNotFound();

        $this->business->update([
            'is_active' => true,
            'approval_status' => 'pending',
        ]);

        $this->get(route('storefront.show', $this->business->slug))
            ->assertNotFound();
    }

    public function test_only_public_and_active_products_and_variations_are_shown(): void
    {
        $this->createProduct('Visible Product', 'Visible Variation');

        $this->createProduct(
            'Private Product',
            'Private Variation',
            false,
            false
        );

        $this->createProduct(
            'Inactive Product',
            'Inactive Variation',
            true,
            true,
            false,
            true
        );

        $this->createProduct(
            'Inactive Variation Product',
            'Inactive Variation',
            true,
            true,
            true,
            false
        );

        $response = $this->get(route('storefront.show', $this->business->slug));

        $response->assertOk();
        $response->assertSee('Visible Product');
        $response->assertSee('Visible Variation');
        $response->assertDontSee('Private Product');
        $response->assertDontSee('Inactive Product');
        $response->assertDontSee('Inactive Variation Product');
    }

    public function test_storefront_does_not_expose_internal_product_or_stock_data(): void
    {
        $variation = $this->createProduct('Privacy Test Product', 'Standard');

        BranchInventory::create([
            'business_id' => $this->business->id,
            'branch_id' => $this->branch->id,
            'product_variation_id' => $variation->id,
            'quantity' => 7,
        ]);

        $response = $this->get(route('storefront.show', $this->business->slug));

        $response->assertOk();
        $response->assertSee('In stock');
        $response->assertDontSee('PRIVATE-SKU-' . $variation->product_id);
        $response->assertDontSee('17.1234');
        $response->assertDontSee('7.0000');
    }

    public function test_stock_from_inactive_branches_does_not_show_as_available(): void
    {
        $variation = $this->createProduct('Stock Privacy Check', 'Standard');

        $inactiveBranch = Branch::create([
            'business_id' => $this->business->id,
            'name' => 'Inactive Branch',
            'code' => 'INACTIVE',
            'is_main' => false,
            'is_active' => false,
        ]);

        BranchInventory::create([
            'business_id' => $this->business->id,
            'branch_id' => $inactiveBranch->id,
            'product_variation_id' => $variation->id,
            'quantity' => 12,
        ]);

        $response = $this->get(route('storefront.show', $this->business->slug));

        $response->assertOk();
        $response->assertSee('Out of stock');
        $response->assertDontSee('Inactive Branch');
    }

    public function test_storefront_never_displays_another_business_products(): void
    {
        $this->createProduct('Our Public Product', 'Our Variation');

        $otherOwner = User::factory()->create();

        $otherBusiness = Business::create([
            'owner_id' => $otherOwner->id,
            'name' => 'Another Business',
            'slug' => 'another-business',
            'business_type' => 'retail',
            'currency' => 'GHS',
            'is_active' => true,
            'approval_status' => 'approved',
            'storefront_enabled' => true,
        ]);

        $this->createProduct(
            'Foreign Public Product',
            'Foreign Variation',
            true,
            true,
            true,
            true,
            $otherBusiness->id
        );

        $response = $this->get(route('storefront.show', $this->business->slug));

        $response->assertOk();
        $response->assertSee('Our Public Product');
        $response->assertDontSee('Foreign Public Product');
    }


    public function test_guest_can_view_public_product_detail_without_internal_data(): void
    {
        $variation = $this->createProduct('Detail Page Shirt', 'Blue Large');

        $response = $this->get(route('storefront.product', [
            $this->business->slug,
            $variation->product_id,
        ]));

        $response->assertOk();
        $response->assertSee('Detail Page Shirt');
        $response->assertSee('Blue Large');
        $response->assertSee('GHS');
        $response->assertSee('100.00');
        $response->assertSee('Back to shop');
        $response->assertDontSee('PRIVATE-SKU-' . $variation->product_id);
        $response->assertDontSee('17.1234');
    }

    public function test_private_or_inactive_product_detail_is_not_accessible(): void
    {
        $private = $this->createProduct(
            'Private Detail Product',
            'Private Option',
            false,
            true
        );

        $this->get(route('storefront.product', [
            $this->business->slug,
            $private->product_id,
        ]))->assertNotFound();

        $inactive = $this->createProduct(
            'Inactive Detail Product',
            'Inactive Option',
            true,
            true,
            false,
            true
        );

        $this->get(route('storefront.product', [
            $this->business->slug,
            $inactive->product_id,
        ]))->assertNotFound();
    }

    public function test_product_detail_cannot_access_another_business_product(): void
    {
        $otherOwner = User::factory()->create();

        $otherBusiness = Business::create([
            'owner_id' => $otherOwner->id,
            'name' => 'Another Business',
            'slug' => 'another-business',
            'business_type' => 'retail',
            'currency' => 'GHS',
            'is_active' => true,
            'approval_status' => 'approved',
            'storefront_enabled' => true,
        ]);

        $foreignVariation = $this->createProduct(
            'Foreign Detail Product',
            'Foreign Option',
            true,
            true,
            true,
            true,
            $otherBusiness->id
        );

        $this->get(route('storefront.product', [
            $this->business->slug,
            $foreignVariation->product_id,
        ]))->assertNotFound();
    }

    public function test_product_detail_is_hidden_when_storefront_is_disabled(): void
    {
        $variation = $this->createProduct('Disabled Store Product', 'Standard');

        $this->business->update(['storefront_enabled' => false]);

        $this->get(route('storefront.product', [
            $this->business->slug,
            $variation->product_id,
        ]))->assertNotFound();
    }

}
