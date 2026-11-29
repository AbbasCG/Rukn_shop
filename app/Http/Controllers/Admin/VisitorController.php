<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\GeoIp;
use App\Support\SalesReport;
use App\Support\VisitorStats;
use Illuminate\Http\Request;

/** Anonymous visitor statistics (no cookies), see App\Support\VisitTracker. */
class VisitorController extends Controller
{
    public function index(Request $request)
    {
        $validated = $request->validate([
            'range' => ['nullable', 'in:' . implode(',', ReportController::RANGES)],
            'from' => ['nullable', 'required_if:range,custom', 'date_format:Y-m-d'],
            'to' => ['nullable', 'required_if:range,custom', 'date_format:Y-m-d', 'after_or_equal:from'],
        ]);

        $range = $validated['range'] ?? '30d';
        [$from, $to] = SalesReport::period($range, $validated['from'] ?? null, $validated['to'] ?? null);
        if ($from->diffInYears($to) >= 2) {
            $from = $to->copy()->subYears(2)->addDay();   // statistics are kept 25 months
        }

        $stats = new VisitorStats($from, $to);

        return view('admin.visitors.index', [
            'range' => $range,
            'stats' => $stats,
            'data' => $stats->build(),
            'ranges' => ReportController::RANGES,
            'hasGeoIp' => is_file(GeoIp::path()),
        ]);
    }
}
