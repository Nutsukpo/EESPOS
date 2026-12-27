<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\BranchInventory;
use App\Models\Business;
use App\Models\PlatformStaff;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\ProductVariation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class PlatformProductGalleryTest extends TestCase
{
    use RefreshDatabase;

    private function platformAdmin(): PlatformStaff
    {
        return PlatformStaff::create([
            'name' => 'EES Tech GH Admin',
            'email' => 'gallery-admin-' . uniqid() . '@example.test',
            'password' => 'test-password',
            'is_active' => true,
        ]);
    }

    private function business(string $name): Business
    {
        $owner = User::factory()->create();

        return Business::create([
            'owner_id' => $owner->id,
            'name' => $name,
            'slug' => strtolower(str_replace(' ', '-', $name)),
            'business_type' => 'retail',
            'currency' => 'GHS',
            'is_active' => true,
        ]);
    }

    private function branch(Business $business, string $name, string $code, bool $main = false): Branch
    {
        return Branch::create([
            'business_id' => $business->id,
            'name' => $name,
            'code' => $code,
            'is_main' => $main,
            'is_active' => true,
        ]);
    }

    private function category(Business $business, string $name): ProductCategory
    {
        return ProductCategory::create([
            'business_id' => $business->id,
            'name' => $name,
            'is_active' => true,
        ]);
    }

    private function variation(
        Business $business,
        string $productName,
        string $variationName,
        string $sku,
        ?int $categoryId = null
    ): ProductVariation {
        $product = Product::create([
            'business_id' => $business->id,
            'category_id' => $categoryId,
            'name' => $productName,
            'brand' => 'Gallery Test Brand',
            'product_type' => 'variable',
            'is_active' => true,
        ]);

        return ProductVariation::create([
            'business_id' => $business->id,
            'product_id' => $product->id,
            'name' => $variationName,
            'sku' => $sku,
            'cost_price' => 10,
            'selling_price' => 25,
            'is_active' => true,
        ]);
    }

    public function test_platform_admin_can_view_business_selector(): void
    {
        $admin = $this->platformAdmin();
        $business = $this->business('Gallery Test Shop');

        $this->actingAs($admin, 'platform')
            ->get(route('platform.product-gallery.index'))
            ->assertOk()
            ->assertSee('Business Product Gallery')
            ->assertSee('Gallery Test Shop');
    }

    public function test_platform_admin_can_view_selected_business_gallery(): void
    {
        $admin = $this->platformAdmin();
        $business = $this->business('Selected Gallery Shop');
        $branch = $this->branch($business, 'Main Branch', 'MAIN', true);
        $category = $this->category($business, 'Drinks');

        $variation = $this->variation(
            $business,
            'Bottled Water',
            '500ml',
            'WATER-500',
            $category->id
        );

        BranchInventory::create([
            'business_id' => $business->id,
            'branch_id' => $branch->id,
            'product_variation_id' => $variation->id,
            'quantity' => 15,
        ]);

        $this->actingAs($admin, 'platform')
            ->get(route('platform.product-gallery.show', $business))
            ->assertOk()
            ->assertSee('Selected Gallery Shop')
            ->assertSee('Bottled Water')
            ->assertSee('500ml')
            ->assertSee('WATER-500')
            ->assertSee('Drinks')
            ->assertSee('15.00');
    }

    public function test_pos_user_cannot_access_platform_product_gallery(): void
    {
        $user = User::factory()->create();
        $business = $this->business('Private Gallery Shop');

        $this->actingAs($user, 'web')
            ->get(route('platform.product-gallery.index'))
            ->assertForbidden();

        $this->actingAs($user, 'web')
            ->get(route('platform.product-gallery.show', $business))
            ->assertForbidden();
    }

    public function test_guest_is_redirected_to_platform_admin_login(): void
    {
        $business = $this->business('Guest Restricted Shop');

        $this->get(route('platform.product-gallery.index'))
            ->assertRedirect(route('platform.login'));

        $this->get(route('platform.product-gallery.show', $business))
            ->assertRedirect(route('platform.login'));
    }

    public function test_gallery_never_displays_another_business_products(): void
    {
        $admin = $this->platformAdmin();

        $businessA = $this->business('Business A Gallery');
        $businessB = $this->business('Business B Gallery');

        $this->variation(
            $businessA,
            'Business A Product',
            'Blue',
            'A-001'
        );

        $this->variation(
            $businessB,
            'Business B Secret Product',
            'Red',
            'B-001'
        );

        $this->actingAs($admin, 'platform')
            ->get(route('platform.product-gallery.show', $businessA))
            ->assertOk()
            ->assertSee('Business A Product')
            ->assertDontSee('Business B Secret Product')
            ->assertDontSee('B-001');
    }

    public function test_gallery_search_filters_products_and_variations(): void
    {
        $admin = $this->platformAdmin();
        $business = $this->business('Search Gallery Shop');

        $this->variation($business, 'Blue Shirt', 'Large', 'BLUE-001');
        $this->variation($business, 'Red Shirt', 'Small', 'RED-001');

        $this->actingAs($admin, 'platform')
            ->get(route('platform.product-gallery.show', [
                'business' => $business->id,
                'search' => 'BLUE-001',
            ]))
            ->assertOk()
            ->assertSee('Blue Shirt')
            ->assertDontSee('Red Shirt');
    }

    public function test_gallery_category_filter_only_shows_selected_business_category(): void
    {
        $admin = $this->platformAdmin();
        $business = $this->business('Category Gallery Shop');

        $selectedCategory = $this->category($business, 'Selected Category');
        $otherCategory = $this->category($business, 'Other Category');

        $this->variation(
            $business,
            'Selected Category Product',
            'Default',
            'CAT-001',
            $selectedCategory->id
        );

        $this->variation(
            $business,
            'Other Category Product',
            'Default',
            'CAT-002',
            $otherCategory->id
        );

        $this->actingAs($admin, 'platform')
            ->get(route('platform.product-gallery.show', [
                'business' => $business->id,
                'category' => $selectedCategory->id,
            ]))
            ->assertOk()
            ->assertSee('Selected Category Product')
            ->assertDontSee('Other Category Product');
    }

    public function test_gallery_stock_filter_uses_selected_branch_only(): void
    {
        $admin = $this->platformAdmin();
        $business = $this->business('Branch Stock Gallery Shop');

        $main = $this->branch($business, 'Main Branch', 'MAIN', true);
        $second = $this->branch($business, 'Second Branch', 'SECOND');

        $available = $this->variation($business, 'Available Product', 'Default', 'STOCK-001');
        $unavailable = $this->variation($business, 'Unavailable Product', 'Default', 'STOCK-002');

        BranchInventory::create([
            'business_id' => $business->id,
            'branch_id' => $main->id,
            'product_variation_id' => $available->id,
            'quantity' => 10,
        ]);

        BranchInventory::create([
            'business_id' => $business->id,
            'branch_id' => $second->id,
            'product_variation_id' => $unavailable->id,
            'quantity' => 20,
        ]);

        $this->actingAs($admin, 'platform')
            ->get(route('platform.product-gallery.show', [
                'business' => $business->id,
                'branch_id' => $main->id,
                'stock' => 'in_stock',
            ]))
            ->assertOk()
            ->assertSee('Available Product')
            ->assertDontSee('Unavailable Product');

        $this->actingAs($admin, 'platform')
            ->get(route('platform.product-gallery.show', [
                'business' => $business->id,
                'branch_id' => $main->id,
                'stock' => 'out_of_stock',
            ]))
            ->assertOk()
            ->assertSee('Unavailable Product')
            ->assertDontSee('Available Product');
    }

    public function test_gallery_rejects_category_or_branch_from_another_business(): void
    {
        $admin = $this->platformAdmin();

        $businessA = $this->business('Validation Business A');
        $businessB = $this->business('Validation Business B');

        $foreignCategory = $this->category($businessB, 'Foreign Category');
        $foreignBranch = $this->branch($businessB, 'Foreign Branch', 'FOREIGN');

        $this->actingAs($admin, 'platform')
            ->get(route('platform.product-gallery.show', [
                'business' => $businessA->id,
                'category' => $foreignCategory->id,
            ]))
            ->assertSessionHasErrors('category');

        $this->actingAs($admin, 'platform')
            ->get(route('platform.product-gallery.show', [
                'business' => $businessA->id,
                'branch_id' => $foreignBranch->id,
            ]))
            ->assertSessionHasErrors('branch_id');
    }

    public function test_platform_gallery_routes_are_read_only_get_routes(): void
    {
        $indexRoute = Route::getRoutes()->getByName('platform.product-gallery.index');
        $showRoute = Route::getRoutes()->getByName('platform.product-gallery.show');

        $this->assertNotNull($indexRoute);
        $this->assertNotNull($showRoute);

        $this->assertEqualsCanonicalizing(['GET', 'HEAD'], $indexRoute->methods());
        $this->assertEqualsCanonicalizing(['GET', 'HEAD'], $showRoute->methods());
    }
}
