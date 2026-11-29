<?php

namespace App\Support;

use App\Models\Product;
use App\Models\Visit;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

/**
 * Figures for the visitor statistics page. A "visitor" is one person on one
 * day (see VisitTracker), so a period's visitors are the sum of each day's.
 */
class VisitorStats
{
    public const TOP = 10;

    public function __construct(public readonly Carbon $from, public readonly Carbon $to)
    {
    }

    public function days(): int
    {
        return (int) round(abs($this->from->diffInDays($this->to))) + 1;
    }

    public function isDaily(): bool
    {
        return $this->days() <= SalesReport::DAILY_UP_TO_DAYS;
    }

    public function previous(): self
    {
        $to = $this->from->copy()->subDay();

        return new self($to->copy()->subDays($this->days() - 1), $to);
    }

    private function query(?string $type = 'pageview'): Builder
    {
        return Visit::query()
            ->whereBetween('day', [$this->from->toDateString(), $this->to->toDateString()])
            ->when($type, fn ($q) => $q->where('type', $type));
    }

    /** @return array<string, array{visitors: int, views: int}> per day (Y-m-d) */
    private function perDay(): array
    {
        $rows = $this->query()->groupBy('day')
            ->selectRaw('day, count(distinct visitor) as visitors, count(*) as views')->get();

        $days = [];
        foreach ($rows as $row) {
            $days[substr((string) $row->getRawOriginal('day'), 0, 10)] = ['visitors' => (int) $row->visitors, 'views' => (int) $row->views];
        }

        return $days;
    }

    /** Visitor-days that match a query (one person counts once per day). */
    private static function visitorDays(Builder $query): int
    {
        return (int) $query->toBase()->groupBy('day')->selectRaw('count(distinct visitor) as n')->get()->sum('n');
    }

    /**
     * Visitors per value of a column, highest first.
     *
     * @return list<array{key: string, visitors: int, views: int}>
     */
    private function breakdown(string $column, ?string $type = 'pageview', ?\Closure $filter = null, int $limit = self::TOP): array
    {
        $rows = $this->query($type)->whereNotNull($column)->when($filter, $filter)
            ->groupBy($column, 'day')
            ->selectRaw("{$column} as k, count(distinct visitor) as visitors, count(*) as views")
            ->toBase()->get();

        return $rows->groupBy('k')
            ->map(fn ($group, $key) => ['key' => (string) $key, 'visitors' => (int) $group->sum('visitors'), 'views' => (int) $group->sum('views')])
            ->sortByDesc('visitors')->values()->take($limit)->all();
    }

    /** @return array{visitors: int, views: int, orders: int, conversion: ?float} */
    public function totals(): array
    {
        $days = $this->perDay();
        $visitors = array_sum(array_column($days, 'visitors'));
        $orders = self::visitorDays($this->query('order'));

        return [
            'visitors' => $visitors,
            'views' => array_sum(array_column($days, 'views')),
            'orders' => $orders,
            'conversion' => $visitors > 0 ? round($orders / $visitors * 100, 2) : null,
        ];
    }

    /** Everything the page needs. */
    public function build(): array
    {
        $totals = $this->totals();
        $previous = $this->previous()->totals();
        $change = [];
        foreach (['visitors', 'views', 'conversion'] as $key) {
            $change[$key] = ($previous[$key] ?? 0) > 0 && $totals[$key] !== null
                ? round(($totals[$key] - $previous[$key]) / $previous[$key] * 100, 1)
                : null;
        }

        $products = $this->breakdown('product_id', 'pageview', fn ($q) => $q->where('route', 'products.show'));
        $names = Product::whereIn('id', array_column($products, 'key'))->pluck('name', 'id');
        foreach ($products as &$row) {
            $row['name'] = $names[$row['key']] ?? '#' . $row['key'];
        }
        unset($row);

        return [
            'totals' => $totals,
            'change' => $change,
            'buckets' => $this->buckets(),
            'funnel' => $this->funnel($totals['visitors']),
            'pages' => $this->breakdown('path'),
            'products' => $products,
            'sources' => $this->breakdown('source', 'pageview', fn ($q) => $q->where('source', '!=', 'direct'), 12),
            'direct' => self::visitorDays($this->query()->where('source', 'direct')),
            'campaigns' => $this->breakdown('utm_campaign'),
            'devices' => $this->breakdown('device'),
            'locales' => $this->breakdown('locale'),
            'countries' => $this->breakdown('country', 'pageview', null, 12),
        ];
    }

    /** From visit to order, each step in visitor-days. */
    private function funnel(int $visitors): array
    {
        $steps = [
            'visitors' => $visitors,
            'product' => self::visitorDays($this->query()->where('route', 'products.show')),
            'cart' => self::visitorDays($this->query('cart')),
            'checkout' => self::visitorDays($this->query()->where('route', 'checkout.index')),
            'order' => self::visitorDays($this->query('order')),
        ];

        return collect($steps)->map(fn ($n) => ['count' => $n, 'percent' => $visitors > 0 ? round($n / $visitors * 100, 1) : 0.0])->all();
    }

    /** Visitors per day (or month), empty ones included, oldest first. */
    private function buckets(): array
    {
        $daily = $this->isDaily();
        $perDay = $this->perDay();

        $grouped = [];
        foreach ($perDay as $day => $figures) {
            $key = $daily ? $day : substr($day, 0, 7);
            $grouped[$key]['visitors'] = ($grouped[$key]['visitors'] ?? 0) + $figures['visitors'];
            $grouped[$key]['views'] = ($grouped[$key]['views'] ?? 0) + $figures['views'];
        }

        $buckets = [];
        $cursor = $daily ? $this->from->copy() : $this->from->copy()->startOfMonth();
        while ($cursor->lte($this->to)) {
            $key = $cursor->format($daily ? 'Y-m-d' : 'Y-m');
            $buckets[] = ['key' => $key, 'start' => $cursor->copy()] + ($grouped[$key] ?? ['visitors' => 0, 'views' => 0]);
            $daily ? $cursor->addDay() : $cursor->addMonthNoOverflow()->startOfMonth();
        }

        return $buckets;
    }
}
