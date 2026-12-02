<?php

namespace App\Support;

use App\Models\ContactMessage;
use App\Models\IssueReport;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Review;
use Illuminate\Support\Carbon;

/**
 * The numbers for the Monday email: last week (Monday–Sunday, shop time)
 * compared with the week before. Only shop totals and product names: no
 * customer data, so they can also be summarised by AI.
 */
class WeeklyDigest
{
    public function __construct(public readonly Carbon $from, public readonly Carbon $to)
    {
    }

    /** The last full week before $now (default: today) in the shop's time zone. */
    public static function lastWeek(?Carbon $now = null): self
    {
        $monday = ($now ?? now())->copy()->tz(SalesReport::TIMEZONE)->startOfWeek(Carbon::MONDAY)->subWeek();

        return new self($monday, $monday->copy()->addDays(6));
    }

    /**
     * Products that run out within three weeks at the pace of the last four
     * weeks of sales: name, stock and days left, soonest first.
     *
     * @return list<array{name: string, stock: int, days_left: int}>
     */
    public function forecast(Carbon $until, int $withinDays = 21): array
    {
        $sold = OrderItem::query()
            ->whereIn('order_id', SalesReport::salesQuery()->whereBetween('created_at', [$until->copy()->subDays(28), $until])->select('id'))
            ->whereNotNull('product_id')
            ->selectRaw('product_id, SUM(quantity) as units')
            ->groupBy('product_id')
            ->pluck('units', 'product_id');
        if ($sold->isEmpty()) {
            return [];
        }

        return Product::where('is_active', true)->where('stock', '>', 0)->whereIn('id', $sold->keys())->get(['id', 'name', 'stock', 'translations'])
            ->map(fn (Product $p) => ['name' => $p->name, 'stock' => (int) $p->stock, 'days_left' => (int) floor($p->stock / ((int) $sold[$p->id] / 28))])
            ->filter(fn ($row) => $row['days_left'] <= $withinDays)
            ->sortBy('days_left')->values()->take(8)->all();
    }

    public function build(): array
    {
        $sales = (new SalesReport($this->from, $this->to))->build();
        $visitors = new VisitorStats($this->from, $this->to);
        $visitorTotals = $visitors->totals();
        $previousVisitors = $visitors->previous()->totals();
        $threshold = (int) config('shop.order_notifications.low_stock_threshold', 5);
        [$start, $end] = [$this->from->copy()->startOfDay()->utc(), $this->to->copy()->endOfDay()->utc()];

        $lowStock = Product::where('is_active', true)->where('stock', '>', 0)->where('stock', '<', $threshold)->orderBy('stock')->get(['id', 'name', 'stock', 'translations']);
        $soldOut = Product::where('is_active', true)->where('stock', '<=', 0)->get(['id', 'name', 'translations']);
        $reviews = Review::whereBetween('created_at', [$start, $end]);

        return [
            'from' => $this->from->toDateString(),
            'to' => $this->to->toDateString(),
            'sales' => [
                'revenue' => $sales['totals']['revenue'],
                'orders' => $sales['totals']['orders'],
                'average' => $sales['totals']['average'],
                'refunds' => $sales['totals']['refunds'],
                'previous_revenue' => $sales['previous']['revenue'],
                'previous_orders' => $sales['previous']['orders'],
                'change' => $sales['change'],
            ],
            'top_products' => OrderItem::query()
                ->whereIn('order_id', SalesReport::salesQuery()->whereBetween('created_at', [$start, $end])->select('id'))
                ->selectRaw('product_name, SUM(quantity) as units, SUM(quantity * price) as revenue')
                ->groupBy('product_name')
                ->orderByDesc('units')
                ->limit(5)
                ->get()
                ->map(fn ($row) => ['name' => $row->product_name, 'units' => (int) $row->units, 'revenue' => round((float) $row->revenue, 2)])
                ->all(),
            'stock' => [
                'threshold' => $threshold,
                'low' => $lowStock->map(fn (Product $p) => ['name' => $p->name, 'stock' => (int) $p->stock])->all(),
                'sold_out' => $soldOut->map(fn (Product $p) => $p->name)->all(),
                'forecast' => $this->forecast($end),
            ],
            'reviews' => [
                'new' => (clone $reviews)->count(),
                'average_rating' => (clone $reviews)->count() ? round((float) (clone $reviews)->avg('rating'), 1) : null,
                'waiting_for_approval' => Review::pending()->count(),
            ],
            'messages' => [
                'received' => ContactMessage::whereBetween('created_at', [$start, $end])->count(),
                'unread' => ContactMessage::unread()->count(),
            ],
            'open_problem_reports' => IssueReport::open()->count(),
            'visitors' => [
                'visitors' => $visitorTotals['visitors'],
                'previous_visitors' => $previousVisitors['visitors'],
                'conversion_percent' => $visitorTotals['conversion'],
            ],
        ];
    }
}
