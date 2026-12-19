<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Laravel Octane Demo</title>
    <style>
        :root {
            color-scheme: dark;
            --bg: #0b1020;
            --panel: #141b2d;
            --panel-2: #1a2338;
            --line: #28324a;
            --text: #e8edf7;
            --muted: #94a3b8;
            --accent: #ff2d20;
            --good: #34d399;
        }

        * { box-sizing: border-box; }

        body {
            margin: 0;
            background:
                radial-gradient(900px 500px at 15% -10%, rgba(255, 45, 32, .18), transparent 60%),
                radial-gradient(700px 400px at 100% 0%, rgba(52, 211, 153, .12), transparent 55%),
                var(--bg);
            color: var(--text);
            font-family: ui-sans-serif, system-ui, -apple-system, "Segoe UI", sans-serif;
            line-height: 1.55;
        }

        main {
            width: min(1120px, calc(100% - 40px));
            margin: 0 auto;
            padding: 56px 0 72px;
        }

        .eyebrow {
            margin: 0 0 12px;
            color: var(--accent);
            font-size: 13px;
            font-weight: 700;
            letter-spacing: .14em;
            text-transform: uppercase;
        }

        h1 {
            margin: 0;
            font-size: clamp(34px, 5vw, 56px);
            letter-spacing: -.035em;
            line-height: 1.05;
        }

        .lede {
            max-width: 720px;
            margin: 18px 0 0;
            color: var(--muted);
            font-size: 17px;
        }

        .stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(190px, 1fr));
            gap: 12px;
            margin: 30px 0 0;
        }

        .stat {
            padding: 18px 20px;
            border: 1px solid var(--line);
            border-radius: 14px;
            background: rgba(20, 27, 45, .72);
        }

        .stat span {
            display: block;
            font-size: 28px;
            font-weight: 700;
            letter-spacing: -.02em;
        }

        .stat small {
            color: var(--muted);
            font-size: 13px;
        }

        .grid {
            display: grid;
            grid-template-columns: repeat(12, 1fr);
            gap: 16px;
            margin-top: 28px;
        }

        .card {
            border: 1px solid var(--line);
            border-radius: 16px;
            background: linear-gradient(180deg, var(--panel), var(--panel-2));
            padding: 22px;
        }

        .card h2 {
            margin: 0 0 4px;
            font-size: 17px;
        }

        .card .hint {
            margin: 0 0 16px;
            color: var(--muted);
            font-size: 13px;
        }

        .products { grid-column: span 7; }
        .reviews { grid-column: span 5; }
        .recommendations { grid-column: span 5; }
        .rates { grid-column: span 7; }

        @media (max-width: 860px) {
            .products, .reviews, .recommendations, .rates { grid-column: 1 / -1; }
        }

        ul { list-style: none; margin: 0; padding: 0; }

        .product {
            display: flex;
            align-items: baseline;
            justify-content: space-between;
            gap: 16px;
            padding: 11px 0;
            border-top: 1px solid rgba(40, 50, 74, .7);
        }

        .product:first-child { border-top: 0; padding-top: 0; }

        .product-name { font-weight: 600; }

        .price {
            color: var(--good);
            font-variant-numeric: tabular-nums;
            white-space: nowrap;
        }

        .rating {
            display: flex;
            align-items: baseline;
            gap: 10px;
            margin-bottom: 6px;
        }

        .rating strong { font-size: 42px; line-height: 1; }

        .stars { color: #fbbf24; letter-spacing: 2px; }

        .count { color: var(--muted); font-size: 13px; }

        .review {
            padding: 12px 0;
            border-top: 1px solid rgba(40, 50, 74, .7);
        }

        .review:first-of-type { border-top: 0; }

        .review-head {
            display: flex;
            justify-content: space-between;
            color: var(--muted);
            font-size: 12px;
        }

        .review p { margin: 3px 0 0; font-size: 14px; }

        .rec {
            display: flex;
            gap: 12px;
            padding: 10px 0;
            border-top: 1px solid rgba(40, 50, 74, .7);
        }

        .rec:first-child { border-top: 0; padding-top: 0; }

        .rec-index {
            display: grid;
            place-items: center;
            width: 26px;
            height: 26px;
            flex: 0 0 26px;
            border-radius: 999px;
            background: rgba(255, 45, 32, .14);
            color: #ff8c85;
            font-size: 12px;
            font-weight: 700;
        }

        .rec-score { margin-left: auto; color: var(--muted); font-size: 13px; }

        .rate {
            display: flex;
            justify-content: space-between;
            gap: 12px;
            padding: 10px 0;
            border-top: 1px solid rgba(40, 50, 74, .7);
            font-variant-numeric: tabular-nums;
        }

        .rate:first-child { border-top: 0; padding-top: 0; }

        .rate-code { color: var(--muted); font-weight: 600; }

        .links {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-top: 16px;
        }

        .links a {
            border: 1px solid var(--line);
            border-radius: 999px;
            padding: 7px 13px;
            color: var(--text);
            font-size: 12px;
            text-decoration: none;
            background: rgba(20, 27, 45, .7);
        }

        .links a:hover { border-color: var(--accent); }

        footer {
            margin-top: 28px;
            color: var(--muted);
            font-size: 13px;
        }

        code {
            border: 1px solid var(--line);
            border-radius: 6px;
            padding: 1px 5px;
            background: rgba(0, 0, 0, .25);
            color: #cbd5e1;
        }
    </style>
</head>
<body>
<main>
    <p class="eyebrow">Laravel Octane &middot; Swoole</p>
    <h1>One boot, many requests.</h1>
    <p class="lede">
        This page fans out to three independent lookups. They run in parallel on Octane task
        workers, so the page waits for the slowest one (~700&nbsp;ms) instead of all three
        (~1.2&nbsp;s). The exchange rates below come from a background interval cache, not from
        the request.
    </p>

    <section class="stats">
        <div class="stat">
            <span>{{ $elapsed }} ms</span>
            <small>server time using <code>Octane::concurrently()</code></small>
        </div>
        <div class="stat">
            <span>{{ $requestsServed }}</span>
            <small>requests served by this Octane server</small>
        </div>
        <div class="stat">
            <span>4 + 8</span>
            <small>request + task workers</small>
        </div>
    </section>

    <section class="grid">
        <article class="card products">
            <h2>Featured products</h2>
            <p class="hint">A real SQLite query, resolved on the first task worker.</p>
            <ul>
                @foreach ($products as $product)
                    <li class="product">
                        <span class="product-name">{{ $product->name }}</span>
                        <span class="price">${{ number_format((float) $product->price, 2) }}</span>
                    </li>
                @endforeach
            </ul>
        </article>

        <article class="card reviews">
            <h2>Reviews</h2>
            <p class="hint">Simulated 500&nbsp;ms upstream call.</p>
            <div class="rating">
                <strong>{{ number_format($reviews['data']['average'], 1) }}</strong>
                <div>
                    <div class="stars">
                        @for ($i = 1; $i <= 5; $i++)
                            {{ $i <= round($reviews['data']['average']) ? '★' : '☆' }}
                        @endfor
                    </div>
                    <div class="count">{{ number_format($reviews['data']['count']) }} reviews</div>
                </div>
            </div>
            @foreach ($reviews['data']['latest'] as $review)
                <div class="review">
                    <div class="review-head">
                        <span>{{ $review['author'] }}</span>
                        <span>{{ str_repeat('★', $review['rating']) }}</span>
                    </div>
                    <p>{{ $review['body'] }}</p>
                </div>
            @endforeach
        </article>

        <article class="card recommendations">
            <h2>Recommended for you</h2>
            <p class="hint">Simulated 700&nbsp;ms upstream call &mdash; the slowest task.</p>
            @foreach ($recommendations['data'] as $index => $recommendation)
                <div class="rec">
                    <span class="rec-index">{{ $index + 1 }}</span>
                    <span>{{ $recommendation['name'] }}</span>
                    <span class="rec-score">{{ round($recommendation['score'] * 100) }}%</span>
                </div>
            @endforeach
        </article>

        <article class="card rates">
            <h2>Exchange rates</h2>
            <p class="hint">
                Refreshed every 10 seconds by
                <code>Cache::store('octane')->interval()</code>.
                @if (isset($rates['refreshed_at']))
                    Last refresh {{ \Illuminate\Support\Carbon::parse($rates['refreshed_at'])->format('H:i:s') }}.
                @endif
            </p>
            @forelse ($rates['rates'] ?? [] as $currency => $rate)
                <div class="rate">
                    <span class="rate-code">{{ $rates['base'] }}/{{ $currency }}</span>
                    <span>{{ $rate }}</span>
                </div>
            @empty
                <p class="hint">Warming the interval cache&hellip; refresh once.</p>
            @endforelse
            <div class="links">
                <a href="{{ route('api.dashboard') }}">GET /api/dashboard</a>
                <a href="{{ route('api.dashboard.sequential') }}">GET /api/dashboard/sequential</a>
                <a href="/up">GET /up</a>
            </div>
        </article>
    </section>

    <footer>
        Compare the two JSON endpoints: the concurrent one should land near 700&nbsp;ms, the
        sequential one near 1,200&nbsp;ms. Both are benchmarked against the same code and data.
        Reload workers after a deploy with <code>php artisan octane:reload</code>.
    </footer>
</main>
</body>
</html>
