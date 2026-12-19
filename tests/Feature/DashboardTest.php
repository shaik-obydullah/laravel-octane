<?php

namespace Tests\Feature;

use Database\Seeders\ProductSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_sequential_endpoint_returns_the_dashboard_payload(): void
    {
        $this->seed(ProductSeeder::class);

        $response = $this->getJson('/api/dashboard/sequential');

        $response->assertOk()
            ->assertJsonPath('mode', 'sequential')
            ->assertJsonCount(8, 'products')
            ->assertJsonPath('reviews.service', 'reviews')
            ->assertJsonPath('recommendations.service', 'recommendations')
            ->assertJsonStructure([
                'mode',
                'elapsed_ms',
                'requests_served',
                'exchange_rates',
                'products' => [
                    ['id', 'name', 'price'],
                ],
                'reviews' => ['service', 'latency_ms', 'data'],
                'recommendations' => ['service', 'latency_ms', 'data'],
            ]);
    }
}
