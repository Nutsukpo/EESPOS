<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Business;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class DailyCashierSalesTest extends TestCase
{
    use RefreshDatabase;

    protected User $owner;
    protected User $cashier;
    protected Business $business;
    protected Branch $branch;

    protected function setUp(): void
    {
        parent::setUp();

        app(PermissionRegistrar::class)->setPermissionsTeamId(null);

        $this->owner = User::factory()->create();
        $this->cashier = User::factory()->create();

        $this->business = Business::create([
            'owner_id' => $this->owner->id,
            'name' => 'Daily Report Business',
            'slug' => 'daily-report-business',
            'business_type' => 'retail',
            'currency' => 'GHS',
            'is_active' => true,
        ]);

        $this->business->users()->attach($this->owner->id, [
            'status' => 'active',
            'joined_at' => now(),
        ]);

        $this->business->users()->attach($this->cashier->id, [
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
    }

    protected function tearDown(): void
    {
        app(PermissionRegistrar::class)->setPermissionsTeamId(null);

        parent::tearDown();
    }

    private function createSale(
        User $cashier,
        Branch $branch,
        string $receipt,
        string $date,
        string $total,
        string $discount = '0.0000',
        string $quantity = '1.0000',
        string $status = 'completed'
    ): Sale {
        $sale = Sale::create([
            'business_id' => $this->business->id,
            'branch_id' => $branch->id,
            'cashier_id' => $cashier->id,
            'receipt_number' => $receipt,
            'subtotal' => $total,
            'discount_amount' => $discount,
            'tax_amount' => '0.0000',
            'total_amount' => $total,
            'amount_paid' => $total,
            'change_amount' => '0.0000',
            'status' => $status,
            'payment_status' => 'paid',
            'sold_at' => $date,
        ]);

        SaleItem::create([
            'sale_id' => $sale->id,
            'product_name' => 'Test Product',
            'quantity' => $quantity,
            'unit_price' => $total,
            'cost_price' => '0.0000',
            'discount_amount' => '0.0000',
            'tax_rate' => '0.0000',
            'tax_amount' => '0.0000',
            'line_total' => $total,
        ]);

        return $sale;
    }

    public function test_business_owner_can_view_daily_cashier_report(): void
    {
        $response = $this->actingAs($this->owner)->get(
            route('business.sales.daily-cashiers', [
                'business' => $this->business->slug,
            ])
        );

        $response->assertOk();
        $response->assertSee('Daily Cashier Sales');
    }

    public function test_cashier_cannot_view_owner_daily_report(): void
    {
        $response = $this->actingAs($this->cashier)->get(
            route('business.sales.daily-cashiers', [
                'business' => $this->business->slug,
            ])
        );

        $response->assertForbidden();
    }

    public function test_manager_cannot_view_owner_daily_report(): void
    {
        $manager = User::factory()->create();

        $this->business->users()->attach($manager->id, [
            'status' => 'active',
            'joined_at' => now(),
        ]);

        $response = $this->actingAs($manager)->get(
            route('business.sales.daily-cashiers', [
                'business' => $this->business->slug,
            ])
        );

        $response->assertForbidden();
    }

    public function test_owner_cannot_view_another_business_report(): void
    {
        $otherOwner = User::factory()->create();

        $otherBusiness = Business::create([
            'owner_id' => $otherOwner->id,
            'name' => 'Another Business',
            'slug' => 'another-daily-report-business',
            'business_type' => 'retail',
            'currency' => 'GHS',
            'is_active' => true,
        ]);

        // Make the first owner an active member of the other business.
        // This ensures the owner-only controller check is tested too.
        $otherBusiness->users()->attach($this->owner->id, [
            'status' => 'active',
            'joined_at' => now(),
        ]);

        $response = $this->actingAs($this->owner)->get(
            route('business.sales.daily-cashiers', [
                'business' => $otherBusiness->slug,
            ])
        );

        $response->assertForbidden();
    }

    public function test_report_totals_are_grouped_by_cashier_and_exclude_other_dates(): void
    {
        $today = now()->toDateString();
        $yesterday = now()->subDay()->toDateString();

        $secondCashier = User::factory()->create();

        $this->business->users()->attach($secondCashier->id, [
            'status' => 'active',
            'joined_at' => now(),
        ]);

        $this->createSale(
            $this->cashier,
            $this->branch,
            'DAILY-001',
            $today . ' 09:00:00',
            '120.0000',
            '10.0000',
            '2.5000'
        );

        $this->createSale(
            $secondCashier,
            $this->branch,
            'DAILY-002',
            $today . ' 10:00:00',
            '80.0000',
            '0.0000',
            '1.0000'
        );

        $this->createSale(
            $this->cashier,
            $this->branch,
            'VOID-001',
            $today . ' 11:00:00',
            '999.0000',
            '0.0000',
            '5.0000',
            'voided'
        );

        $this->createSale(
            $this->cashier,
            $this->branch,
            'OLD-001',
            $yesterday . ' 10:00:00',
            '777.0000'
        );

        $response = $this->actingAs($this->owner)->get(
            route('business.sales.daily-cashiers', [
                'business' => $this->business->slug,
                'date' => $today,
            ])
        );

        $response->assertOk();

        $response->assertSee('200.00');
        $response->assertSee('10.00');
        $response->assertSee('DAILY-001');
        $response->assertSee('DAILY-002');
        $response->assertSee('2.50');
        $response->assertSee('1.00');
        $response->assertDontSee('OLD-001');
        $response->assertDontSee('VOID-001');
    }

    public function test_report_can_be_filtered_by_branch(): void
    {
        $secondBranch = Branch::create([
            'business_id' => $this->business->id,
            'name' => 'Second Branch',
            'code' => 'SECOND',
            'is_main' => false,
            'is_active' => true,
        ]);

        $today = now()->toDateString();

        $this->createSale(
            $this->cashier,
            $this->branch,
            'MAIN-001',
            $today . ' 09:00:00',
            '100.0000'
        );

        $this->createSale(
            $this->cashier,
            $secondBranch,
            'SECOND-001',
            $today . ' 10:00:00',
            '250.0000'
        );

        $response = $this->actingAs($this->owner)->get(
            route('business.sales.daily-cashiers', [
                'business' => $this->business->slug,
                'date' => $today,
                'branch_id' => $this->branch->id,
            ])
        );

        $response->assertOk();
        $response->assertSee('MAIN-001');
        $response->assertDontSee('SECOND-001');
        $response->assertSee('100.00');
    }

    public function test_report_can_be_filtered_by_cashier(): void
    {
        $today = now()->toDateString();

        $secondCashier = User::factory()->create();

        $this->business->users()->attach($secondCashier->id, [
            'status' => 'active',
            'joined_at' => now(),
        ]);

        $this->createSale(
            $this->cashier,
            $this->branch,
            'FILTER-001',
            $today . ' 09:00:00',
            '100.0000'
        );

        $this->createSale(
            $secondCashier,
            $this->branch,
            'FILTER-002',
            $today . ' 10:00:00',
            '250.0000'
        );

        $response = $this->actingAs($this->owner)->get(
            route('business.sales.daily-cashiers', [
                'business' => $this->business->slug,
                'date' => $today,
                'cashier_id' => $this->cashier->id,
            ])
        );

        $response->assertOk();
        $response->assertSee('FILTER-001');
        $response->assertDontSee('FILTER-002');
        $response->assertSee('100.00');
        $response->assertDontSee('250.00');
    }

    public function test_items_sold_table_shows_individual_prices_and_grand_total(): void
    {
        $today = now()->toDateString();

        $sale = $this->createSale(
            $this->cashier,
            $this->branch,
            'ITEMS-001',
            $today . ' 09:30:00',
            '110.0000',
            '0.0000',
            '3.5000'
        );

        $firstItem = SaleItem::where('sale_id', $sale->id)->firstOrFail();

        $firstItem->update([
            'product_name' => 'First Product',
            'variation_name' => 'Large',
            'sku' => 'SKU-FIRST',
            'quantity' => '2.0000',
            'unit_price' => '40.0000',
            'line_total' => '80.0000',
        ]);

        SaleItem::create([
            'sale_id' => $sale->id,
            'product_name' => 'Second Product',
            'sku' => 'SKU-SECOND',
            'quantity' => '1.5000',
            'unit_price' => '20.0000',
            'cost_price' => '0.0000',
            'discount_amount' => '0.0000',
            'tax_rate' => '0.0000',
            'tax_amount' => '0.0000',
            'line_total' => '30.0000',
        ]);

        $response = $this->actingAs($this->owner)->get(
            route('business.sales.daily-cashiers', [
                'business' => $this->business->slug,
                'date' => $today,
            ])
        );

        $response->assertOk();
        $response->assertSee('Items Sold');
        $response->assertSee('First Product');
        $response->assertSee('Large');
        $response->assertSee('SKU-FIRST');
        $response->assertSee('Second Product');
        $response->assertSee('SKU-SECOND');
        $response->assertSee('ITEMS-001');
        $response->assertSee($this->cashier->name);
        $response->assertSee('40.00');
        $response->assertSee('20.00');
        $response->assertSee('3.50');
        $response->assertSee('110.00');
    }

    public function test_cashier_with_historical_sales_appears_when_selected_date_has_no_sales(): void
    {
        $today = now()->toDateString();
        $yesterday = now()->subDay()->toDateString();

        $this->createSale(
            $this->cashier,
            $this->branch,
            'HISTORICAL-001',
            $yesterday . ' 09:00:00',
            '150.0000'
        );

        $response = $this->actingAs($this->owner)->get(
            route('business.sales.daily-cashiers', [
                'business' => $this->business->slug,
                'date' => $today,
            ])
        );

        $response->assertOk();
        $response->assertSeeText($this->cashier->name);
        $response->assertDontSee('HISTORICAL-001');

        $filteredResponse = $this->actingAs($this->owner)->get(
            route('business.sales.daily-cashiers', [
                'business' => $this->business->slug,
                'date' => $today,
                'cashier_id' => $this->cashier->id,
            ])
        );

        $filteredResponse->assertOk();
        $filteredResponse->assertSeeText($this->cashier->name);
        $filteredResponse->assertSee('No completed sales were recorded');
    }

    public function test_report_rejects_cashier_without_matching_sales_for_selected_date(): void
    {
        $today = now()->toDateString();

        $this->createSale(
            $this->cashier,
            $this->branch,
            'VALID-CASHIER-001',
            $today . ' 09:00:00',
            '100.0000'
        );

        $unmatchedCashier = User::factory()->create();

        $response = $this->actingAs($this->owner)->get(
            route('business.sales.daily-cashiers', [
                'business' => $this->business->slug,
                'date' => $today,
                'cashier_id' => $unmatchedCashier->id,
            ])
        );

        $response->assertForbidden();
    }


}
