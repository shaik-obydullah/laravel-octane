<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Support\Collection;
use Laravel\Octane\Facades\Octane;

class DashboardService
{
    /**
     * Resolve the three independent lookups concurrently on Swoole task workers.
     *
     * @return array{0: Collection<int, Product>, 1: array, 2: array}
     */
    public function concurrent(): array
    {
        return Octane::concurrently([
            fn () => $this->featuredProducts(),
            fn () => $this->reviews(),
            fn () => $this->recommendations(),
        ], 5000);
    }

    /**
     * The same work, one call after another, so the two modes can be compared.
     *
     * @return array{0: Collection<int, Product>, 1: array, 2: array}
     */
    public function sequential(): array
    {
        return [
            $this->featuredProducts(),
            $this->reviews(),
            $this->recommendations(),
        ];
    }

    /**
     * @return Collection<int, Product>
     */
    public function featuredProducts(): Collection
    {
        return Product::query()
            ->where('featured', true)
            ->orderByDesc('price')
            ->limit(8)
            ->get(['id', 'name', 'price']);
    }

    /**
     * Simulates a slow call to an internal reviews service.
     *
     * @return array<string, mixed>
     */
    public function reviews(): array
    {
        return $this->slowUpstream('reviews', 500, [
            'average' => 4.7,
            'count' => 1284,
            'latest' => [
                ['author' => 'Ayesha', 'rating' => 5, 'body' => 'Feels faster than my old setup.'],
                ['author' => 'Marco', 'rating' => 4, 'body' => 'Great build quality, slightly heavy.'],
                ['author' => 'Nina', 'rating' => 5, 'body' => 'The keyboard is worth every cent.'],
            ],
        ]);
    }

    /**
     * Simulates a slow call to a recommendations service.
     *
     * @return array<string, mixed>
     */
    public function recommendations(): array
    {
        return $this->slowUpstream('recommendations', 700, [
            ['name' => 'Flux USB-C hub', 'score' => 0.94],
            ['name' => 'Orbit laptop stand', 'score' => 0.88],
            ['name' => 'Beacon desk lamp', 'score' => 0.81],
        ]);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function slowUpstream(string $service, int $latencyMs, array $payload): array
    {
        // usleep() stands in for a network round-trip. The point is that the
        // three lookups do not depend on each other, so they can overlap.
        usleep($latencyMs * 1000);

        return [
            'service' => $service,
            'latency_ms' => $latencyMs,
            'data' => $payload,
        ];
    }
}
