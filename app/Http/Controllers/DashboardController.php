<?php

namespace App\Http\Controllers;

use App\Services\DashboardService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;
use Laravel\Octane\Facades\Octane;

class DashboardController extends Controller
{
    public function __construct(private readonly DashboardService $dashboard) {}

    public function index(): View
    {
        $started = hrtime(true);

        [$products, $reviews, $recommendations] = $this->dashboard->concurrent();

        $elapsed = (hrtime(true) - $started) / 1_000_000;

        $this->recordRequest();

        return view('dashboard', [
            'products' => $products,
            'reviews' => $reviews,
            'recommendations' => $recommendations,
            'rates' => Cache::store('octane')->get('exchange-rates', []),
            'elapsed' => round($elapsed, 1),
            'requestsServed' => $this->requestsServed(),
        ]);
    }

    public function json(): JsonResponse
    {
        return $this->measure('concurrent', fn () => $this->dashboard->concurrent());
    }

    public function sequential(): JsonResponse
    {
        return $this->measure('sequential', fn () => $this->dashboard->sequential());
    }

    /**
     * @param  callable(): array{0: mixed, 1: mixed, 2: mixed}  $run
     */
    private function measure(string $mode, callable $run): JsonResponse
    {
        $started = hrtime(true);

        [$products, $reviews, $recommendations] = $run();

        $elapsed = (hrtime(true) - $started) / 1_000_000;

        $this->recordRequest();

        return response()->json([
            'mode' => $mode,
            'elapsed_ms' => round($elapsed, 1),
            'requests_served' => $this->requestsServed(),
            'exchange_rates' => Cache::store('octane')->get('exchange-rates', []),
            'products' => $products,
            'reviews' => $reviews,
            'recommendations' => $recommendations,
        ]);
    }

    private function recordRequest(): void
    {
        $table = $this->metricsTable();

        if ($table === null) {
            return;
        }

        if ($table->get('dashboard') === false) {
            $table->set('dashboard', ['hits' => 1]);

            return;
        }

        $table->incr('dashboard', 'hits');
    }

    private function requestsServed(): int
    {
        $row = $this->metricsTable()?->get('dashboard');

        return is_array($row) ? (int) $row['hits'] : 0;
    }

    /**
     * Swoole tables only exist inside a running Octane server. Falling back to
     * null keeps `php artisan serve` and PHPUnit usable.
     */
    private function metricsTable(): mixed
    {
        try {
            return Octane::table('metrics');
        } catch (\Throwable) {
            return null;
        }
    }
}
