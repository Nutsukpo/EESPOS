<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\Product;
use App\Models\ProductVariation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StorefrontManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;
    private User $staff;
    private Business $business;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = User::factory()->create();
        $this->staff = User::factory()->create();

        $this->business = Business::create([
            'owner_id' => $this->owner->id,
            'name' => 'Storefront Test Business',
            'slug' => 'storefront-test-business',
            'business_type' => 'retail',
            'currency' => 'GHS',
            'is_active' => true,
        ]);

        $this->business->users()->attach($this->owner->id, [
            'status' => 'active',
            'joined_at' => now(),
        ]);

        $this->business->users()->attach($this->staff->id, [
            'status' => 'active',
            'joined_at' => now(),
        ]);
    }

    private function createProduct(
        string $name = 'Test Product',
        string $variationName = 'Standard'
    ): array {
        $product = Product::create([
            'business_id' => $this->business->id,
            'name' => $name,
            'product_type' => 'variable',
            'is_active' => true,
        ]);

        $variation = ProductVariation::create([
            'business_id' => $this->business->id,
            'product_id' => $product->id,
            'name' => $variationName,
            'sku' => strtoupper(str_replace(' ', '-', $name)),
            'cost_price' => 50,
            'selling_price' => 100,
            'is_active' => true,
        ]);

        return [$product, $variation];
    }

    public function test_business_owner_can_view_storefront_management(): void
    {
        $this->createProduct();

        $response = $this->actingAs($this->owner)->get(
            route('business.storefront.index', $this->business->slug)
        );

        $response->assertOk();
        $response->assertSee('Storefront Management');
        $response->assertSee('Test Product');
        $response->assertSee('/shop/storefront-test-business');
    }

    public function test_staff_member_cannot_view_or_update_storefront_settings(): void
    {
        [$product, $variation] = $this->createProduct();

        $this->actingAs($this->staff)
            ->get(route('business.storefront.index', $this->business->slug))
            ->assertForbidden();

        $this->actingAs($this->staff)
            ->patch(route('business.storefront.update', $this->business->slug), [
                'storefront_enabled' => 1,
                'public_products' => [$product->id],
                'public_variations' => [$variation->id],
            ])
            ->assertForbidden();

        $this->assertFalse($this->business->fresh()->storefront_enabled);
        $this->assertFalse($product->fresh()->is_public);
        $this->assertFalse($variation->fresh()->is_public);
    }

    public function test_owner_can_publish_selected_products_and_variations(): void
    {
        [$publishedProduct, $publishedVariation] = $this->createProduct(
            'Published Product',
            'Blue'
        );

        [$privateProduct, $privateVariation] = $this->createProduct(
            'Private Product',
            'Red'
        );

        $response = $this->actingAs($this->owner)->patch(
            route('business.storefront.update', $this->business->slug),
            [
                'storefront_enabled' => 1,
                'public_products' => [$publishedProduct->id],
                'public_variations' => [$publishedVariation->id],
            ]
        );

        $response->assertRedirect(
            route('business.storefront.index', $this->business->slug)
        );

        $this->assertTrue($this->business->fresh()->storefront_enabled);
        $this->assertTrue($publishedProduct->fresh()->is_public);
        $this->assertTrue($publishedVariation->fresh()->is_public);

        $this->assertFalse($privateProduct->fresh()->is_public);
        $this->assertFalse($privateVariation->fresh()->is_public);
    }

    public function test_owner_can_disable_storefront_and_unpublish_all_products(): void
    {
        [$product, $variation] = $this->createProduct();

        $this->business->update(['storefront_enabled' => true]);
        $product->update(['is_public' => true]);
        $variation->update(['is_public' => true]);

        $this->actingAs($this->owner)->patch(
            route('business.storefront.update', $this->business->slug),
            ['storefront_enabled' => 0]
        )->assertRedirect();

        $this->assertFalse($this->business->fresh()->storefront_enabled);
        $this->assertFalse($product->fresh()->is_public);
        $this->assertFalse($variation->fresh()->is_public);
    }

    public function test_owner_cannot_publish_products_from_another_business(): void
    {
        $otherOwner = User::factory()->create();

        $otherBusiness = Business::create([
            'owner_id' => $otherOwner->id,
            'name' => 'Another Business',
            'slug' => 'another-business',
            'business_type' => 'retail',
            'currency' => 'GHS',
            'is_active' => true,
        ]);

        $foreignProduct = Product::create([
            'business_id' => $otherBusiness->id,
            'name' => 'Foreign Product',
            'product_type' => 'variable',
            'is_active' => true,
        ]);

        $foreignVariation = ProductVariation::create([
            'business_id' => $otherBusiness->id,
            'product_id' => $foreignProduct->id,
            'name' => 'Foreign Variation',
            'sku' => 'FOREIGN-001',
            'cost_price' => 50,
            'selling_price' => 100,
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->owner)->from(
            route('business.storefront.index', $this->business->slug)
        )->patch(
            route('business.storefront.update', $this->business->slug),
            [
                'storefront_enabled' => 1,
                'public_products' => [$foreignProduct->id],
                'public_variations' => [$foreignVariation->id],
            ]
        );

        $response->assertSessionHasErrors('public_products');

        $this->assertFalse($this->business->fresh()->storefront_enabled);
        $this->assertFalse($foreignProduct->fresh()->is_public);
        $this->assertFalse($foreignVariation->fresh()->is_public);
    }

    public function test_owner_cannot_publish_inactive_product(): void
    {
        [$product, $variation] = $this->createProduct('Inactive Product');
        $product->update(['is_active' => false]);

        $response = $this->actingAs($this->owner)->from(
            route('business.storefront.index', $this->business->slug)
        )->patch(
            route('business.storefront.update', $this->business->slug),
            [
                'storefront_enabled' => 1,
                'public_products' => [$product->id],
                'public_variations' => [$variation->id],
            ]
        );

        $response->assertSessionHasErrors('public_products');

        $this->assertFalse($this->business->fresh()->storefront_enabled);
        $this->assertFalse($product->fresh()->is_public);
        $this->assertFalse($variation->fresh()->is_public);
    }

    public function test_owner_cannot_publish_inactive_variation(): void
    {
        [$product, $variation] = $this->createProduct('Inactive Variation Product');
        $variation->update(['is_active' => false]);

        $response = $this->actingAs($this->owner)->from(
            route('business.storefront.index', $this->business->slug)
        )->patch(
            route('business.storefront.update', $this->business->slug),
            [
                'storefront_enabled' => 1,
                'public_products' => [$product->id],
                'public_variations' => [$variation->id],
            ]
        );

        $response->assertSessionHasErrors('public_variations');

        $this->assertFalse($this->business->fresh()->storefront_enabled);
        $this->assertFalse($product->fresh()->is_public);
        $this->assertFalse($variation->fresh()->is_public);
    }

    public function test_unapproved_business_cannot_enable_storefront(): void
    {
        $this->business->update(['approval_status' => 'pending']);

        $response = $this->actingAs($this->owner)->patch(
            route('business.storefront.update', $this->business->slug),
            ['storefront_enabled' => 1]
        );

        $response->assertRedirect(
            route('business.approval.show', $this->business->slug)
        );

        $this->assertFalse($this->business->fresh()->storefront_enabled);
    }
}
