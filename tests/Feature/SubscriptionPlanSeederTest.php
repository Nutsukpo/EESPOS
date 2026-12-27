<?php

namespace Tests\Feature;

use App\Models\SubscriptionPlan;
use Database\Seeders\SubscriptionPlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SubscriptionPlanSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_seeds_all_eight_standard_ghs_plans_with_the_agreed_prices_and_limits(): void
    {
        $this->seed(SubscriptionPlanSeeder::class);

        $expected = [
            'starter' => [
                'monthly' => '100.0000',
                'yearly' => '1000.0000',
                'branches' => 1,
                'staff' => 3,
            ],
            'growth' => [
                'monthly' => '200.0000',
                'yearly' => '2000.0000',
                'branches' => 3,
                'staff' => 10,
            ],
            'professional' => [
                'monthly' => '300.0000',
                'yearly' => '3000.0000',
                'branches' => 10,
                'staff' => 30,
            ],
            'enterprise' => [
                'monthly' => '400.0000',
                'yearly' => '4000.0000',
                'branches' => null,
                'staff' => null,
            ],
        ];

        foreach ($expected as $slug => $values) {
            foreach (['monthly', 'yearly'] as $interval) {
                $plan = SubscriptionPlan::query()
                    ->where('slug', $slug)
                    ->where('currency', 'GHS')
                    ->where('billing_interval', $interval)
                    ->firstOrFail();

                $this->assertSame($values[$interval], $plan->price);
                $this->assertSame('GHS', $plan->currency);
                $this->assertTrue($plan->is_active);
                $this->assertSame($values['branches'], $plan->limits['branches']);
                $this->assertSame($values['staff'], $plan->limits['staff']);
            }
        }

        $this->assertDatabaseCount('subscription_plans', 8);
    }

    public function test_running_the_seeder_twice_does_not_create_duplicate_plans(): void
    {
        $this->seed(SubscriptionPlanSeeder::class);
        $this->seed(SubscriptionPlanSeeder::class);

        $this->assertDatabaseCount('subscription_plans', 8);
    }
}
