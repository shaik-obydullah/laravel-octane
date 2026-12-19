# Laravel Octane Demo

A small, runnable Laravel 13 application that demonstrates what Octane actually changes:

- the framework boots once and is reused across requests;
- three independent lookups run **in parallel** on Swoole task workers;
- exchange rates are refreshed on a background interval, not during a request;
- a Swoole table keeps a request counter shared by all workers.

Everything runs in Docker, so you do not need PHP, Composer, or the Swoole extension
installed on your machine.

## Quick start

```bash
docker compose up --build
```

Then open <http://localhost:8000>.

The first build compiles Swoole and installs Composer dependencies, so it can take a few
minutes. Later starts are fast. The container runs migrations and seeds the demo catalog
on every start (the seeder is idempotent).

Stop it with:

```bash
docker compose down
```

## What you should see

The dashboard reports its own server-side render time and how many requests this Octane
server has handled. On a typical machine:

| Endpoint | Work | Expected server time |
| --- | --- | --- |
| `GET /` | Database + two 500-700 ms lookups on task workers + HTML | ~700 ms |
| `GET /api/dashboard` | Same work, JSON | ~700 ms |
| `GET /api/dashboard/sequential` | Same work, one call after another | ~1,200 ms |

The database query is real but fast. The two simulated upstream calls take 500 ms
(reviews) and 700 ms (recommendations). Sequential execution adds up to roughly
1,200 ms; concurrent execution waits only for the slowest call. The gap between the two
JSON endpoints is the concurrency win.

Check it yourself:

```bash
for i in $(seq 1 5); do
  curl -s -o /dev/null -w 'concurrent  %{time_total}s\n' http://localhost:8000/api/dashboard
  curl -s -o /dev/null -w 'sequential  %{time_total}s\n' http://localhost:8000/api/dashboard/sequential
done
```

### Endpoints

| Route | Description |
| --- | --- |
| `GET /` | HTML dashboard |
| `GET /api/dashboard` | JSON using `Octane::concurrently()` |
| `GET /api/dashboard/sequential` | JSON using the same work sequentially, for comparison |
| `GET /up` | Laravel health check used by the Docker healthcheck |

## How it works

### 1. Install and start Octane

The image installs the Swoole extension and Composer dependencies, then the entrypoint
starts Octane with four request workers and eight task workers:

```bash
php artisan octane:start \
  --server=swoole \
  --host=0.0.0.0 \
  --port=8000 \
  --workers=4 \
  --task-workers=8 \
  --max-requests=500
```

- `--workers` handles incoming HTTP requests.
- `--task-workers` handles `Octane::concurrently()` tasks.
- `--max-requests` recycles a worker after 500 requests to cap memory growth.

### 2. Fan out independent work

`app/Services/DashboardService.php`:

```php
public function concurrent(): array
{
    return Octane::concurrently([
        fn () => $this->featuredProducts(),
        fn () => $this->reviews(),
        fn () => $this->recommendations(),
    ], 5000);
}
```

Each closure runs in a task worker process and the results come back in the same order.
The timeout is 5,000 ms, so one dead upstream cannot hang the request forever.

The sequential version calls the same three methods one after another:

```php
public function sequential(): array
{
    return [
        $this->featuredProducts(),
        $this->reviews(),
        $this->recommendations(),
    ];
}
```

In this demo the upstream calls use `usleep()` to stand in for network latency. The
important property is that the calls do not depend on each other.

### 3. Move periodic work out of the request

`app/Providers/AppServiceProvider.php`:

```php
Cache::store('octane')->interval('exchange-rates', function (): array {
    return [
        'base' => 'USD',
        'rates' => [
            'EUR' => 0.92,
            'GBP' => 0.79,
            'JPY' => 151.42,
            'BDT' => 119.50,
        ],
        'refreshed_at' => now()->toIso8601String(),
    ];
}, seconds: 10);
```

The callback runs on a Swoole timer, not while a user is waiting. The Octane cache is
backed by a Swoole table, so every request worker sees the same value. The data is lost
when the server restarts, which is fine for a cache.

### 4. Share a counter between workers

`config/octane.php` defines a Swoole table:

```php
'tables' => [
    'metrics:1000' => [
        'hits' => 'int',
    ],
],
```

`DashboardController` increments it after each request. Because the table lives in shared
memory, the count is correct across all four request workers. It also resets when the
server restarts, which is expected for this kind of metric.

## Project map

```text
app/Http/Controllers/DashboardController.php  routes, timing, Swoole table counter
app/Services/DashboardService.php             concurrent and sequential fan-out
app/Providers/AppServiceProvider.php          Octane interval cache
config/octane.php                             Octane config + metrics table
resources/views/dashboard.blade.php           the dashboard UI
routes/web.php                                demo routes
Dockerfile                                    PHP 8.4 + Swoole + Composer
compose.yaml                                  4 request workers, 8 task workers
docker/entrypoint.sh                          migrate, seed, start Octane
database/migrations/..._create_products_table.php
database/seeders/ProductSeeder.php            idempotent demo catalog
```

## Useful commands

```bash
# Follow logs
docker compose logs -f octane

# Is the server running?
docker compose exec octane php artisan octane:status

# Run the test suite
docker compose exec octane php artisan test

# Reload workers after a code change or deploy
docker compose exec octane php artisan octane:reload

# Stop the server
docker compose down

# Rebuild after editing application code
docker compose up --build
```

The image copies the application at build time rather than bind-mounting it. That keeps
the example reproducible and avoids host/container vendor mismatches. If you want live
code reloading, add a bind mount and use `octane:start --watch`.

## Load testing

The endpoints are useful for load testing because they have predictable latency.

```bash
# 50 concurrent connections for 10 seconds
docker run --rm --network host williamyeh/wrk \
  -t4 -c50 -d10s http://localhost:8000/api/dashboard
```

Watch `requests_served` increase in the JSON response and in the dashboard. With only
eight task workers, throughput on `/api/dashboard` is bounded by how quickly those
workers complete 500-700 ms tasks. The point of this endpoint is latency, not raw
throughput.

## Octane gotchas this demo avoids

Octane keeps the application in memory between requests. That is where the speed comes
from, and also where the bugs come from.

### Do not put request state in singletons

```php
// Bad: every request reuses the first request instance
$this->app->singleton(ReportService::class, fn ($app) => new ReportService($app['request']));

// Better: a new instance per request
$this->app->scoped(ReportService::class, fn ($app) => new ReportService($app['request']));

// Or pass only the data the method needs
$service->handle($request->input('name'));
```

### Do not grow static arrays

```php
// Bad: this array lives for the lifetime of the worker
class ReportService
{
    public static array $rows = [];

    public function handle(): array
    {
        self::$rows[] = Str::random(10); // never cleared

        return self::$rows;
    }
}
```

`--max-requests=500` limits the damage, but it does not fix the leak or the data leaking
between users.

### Provider `register` and `boot` run once

Do not put per-request work in a service provider's `boot()` method. Octane runs it when
the worker starts, not on every request. This demo uses `boot()` only to register the
interval cache.

### Code changes need a reload

The application is already in memory. After editing PHP files, run:

```bash
docker compose exec octane php artisan octane:reload
```

In this Docker setup the image is built from a copy of the code, so rebuilding the image
is the reliable path:

```bash
docker compose up --build
```

### Concurrent tasks must be independent

`Octane::concurrently()` is for independent work. If task B needs the result of task A,
run them in order. It is also not a way to speed up CPU-bound work — it does not create
more CPU capacity.

### Swoole-only features

`Octane::concurrently()`, `Octane::tick()`, `Cache::store('octane')`, and Octane tables
all require Swoole (or Open Swoole). FrankenPHP and RoadRunner still give you the
boot-once request lifecycle, but this demo's concurrency and shared-memory pieces are
written for Swoole.

## Production notes

This repository is a demo, not a production deployment. If you adapt it:

- Replace the demo `APP_KEY` in `compose.yaml` with a real secret.
- Use MySQL or PostgreSQL instead of SQLite.
- Serve static assets through Nginx or a CDN and proxy dynamic requests to Octane.
- Run Octane under Supervisor, systemd, or your orchestrator so it restarts on failure.
- Run `php artisan octane:reload` as part of every deploy.
- Keep `--max-requests` enabled, monitor memory, and size workers to your CPU and I/O
  profile.
- Remember that `octane` cache entries and Swoole tables are per-server and disappear on
  restart. Use Redis or your database for anything that must survive.

For the full reference, see the [Laravel Octane documentation](https://laravel.com/docs/octane).
