<?php

namespace Database\Seeders;

use App\Models\SubscriptionPlan;
use Illuminate\Database\Seeder;

class SubscriptionPlanSeeder extends Seeder
{
    public function run(): void
    {
        $plans = [
            [
                'name' => 'Starter',
                'slug' => 'starter',
                'description' => 'Essential tools for a small business getting started.',
                'sort_order' => 1,
                'limits' => ['branches' => 1, 'staff' => 3],
            ],
            [
                'name' => 'Growth',
                'slug' => 'growth',
                'description' => 'More capacity for a growing business.',
                'sort_order' => 2,
                'limits' => ['branches' => 3, 'staff' => 10],
            ],
            [
                'name' => 'Professional',
                'slug' => 'professional',
                'description' => 'Greater capacity for established businesses.',
                'sort_order' => 3,
                'limits' => ['branches' => 10, 'staff' => 30],
            ],
            [
                'name' => 'Enterprise',
                'slug' => 'enterprise',
                'description' => 'Flexible capacity for larger operations.',
                'sort_order' => 4,
                'limits' => ['branches' => null, 'staff' => null],
            ],
        ];

        foreach ($plans as $plan) {
            foreach ([
                'monthly' => match ($plan['slug']) {
                    'starter' => 100,
                    'growth' => 200,
                    'professional' => 300,
                    'enterprise' => 400,
                },
                'yearly' => match ($plan['slug']) {
                    'starter' => 1000,
                    'growth' => 2000,
                    'professional' => 3000,
                    'enterprise' => 4000,
                },
            ] as $interval => $price) {
                SubscriptionPlan::updateOrCreate(
                    [
                        'slug' => $plan['slug'],
                        'currency' => 'GHS',
                        'billing_interval' => $interval,
                    ],
                    [
                        'name' => $plan['name'],
                        'description' => $plan['description'],
                        'price' => $price,
                        'trial_days' => 0,
                        'features' => [
                            'branches' => $plan['limits']['branches'],
                            'staff' => $plan['limits']['staff'],
                        ],
                        'limits' => $plan['limits'],
                        'is_active' => true,
                        'sort_order' => $plan['sort_order'],
                    ]
                );
            }
        }
    }
}
