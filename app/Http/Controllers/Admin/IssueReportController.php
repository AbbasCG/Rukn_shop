<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\IssueReport;
use App\Models\User;
use App\Support\IssueReporting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * The owner's inbox of reported problems, and who sees the report button.
 */
class IssueReportController extends Controller
{
    public const FILTERS = ['open', 'unread', 'resolved', 'all'];

    public function index(Request $request)
    {
        $filter = in_array($request->query('filter'), self::FILTERS, true) ? $request->query('filter') : 'open';

        $reports = IssueReport::query()
            ->with('user')
            ->when($filter === 'open', fn ($q) => $q->open())
            ->when($filter === 'unread', fn ($q) => $q->unread())
            ->when($filter === 'resolved', fn ($q) => $q->whereNotNull('resolved_at'))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('admin.issue-reports.index', [
            'reports' => $reports,
            'filter' => $filter,
            'counts' => [
                'open' => IssueReport::open()->count(),
                'unread' => IssueReport::unread()->count(),
            ],
            'audience' => IssueReporting::audience(),
            'switchedOn' => User::where('can_report_issues', true)->orderBy('name')->get(['id', 'name', 'email']),
        ]);
    }

    /** The screenshot, for the owner only (the file is not public). */
    public function screenshot(string $locale, IssueReport $report)
    {
        abort_unless($report->screenshot_path && Storage::disk(IssueReport::DISK)->exists($report->screenshot_path), 404);

        return Storage::disk(IssueReport::DISK)->response($report->screenshot_path, null, [
            'Cache-Control' => 'private, max-age=3600',
        ]);
    }

    /** Mark read/unread or resolved/open. */
    public function update(Request $request, string $locale, IssueReport $report)
    {
        $validated = $request->validate([
            'read' => ['sometimes', 'boolean'],
            'resolved' => ['sometimes', 'boolean'],
        ]);

        if (array_key_exists('read', $validated)) {
            $report->read_at = $validated['read'] ? now() : null;
        }
        if (array_key_exists('resolved', $validated)) {
            $report->resolved_at = $validated['resolved'] ? now() : null;
            // Resolving something you have not opened still counts as having read it.
            $report->read_at ??= $validated['resolved'] ? now() : null;
        }
        $report->save();

        return back()->with('success', __('issue_reports.admin.updated'));
    }

    public function destroy(string $locale, IssueReport $report)
    {
        $report->delete();

        return back()->with('success', __('issue_reports.admin.deleted'));
    }

    /** Which group sees the button. */
    public function settings(Request $request)
    {
        $validated = $request->validate([
            'audience' => ['required', 'in:' . implode(',', IssueReporting::AUDIENCES)],
        ]);

        IssueReporting::setAudience($validated['audience']);

        return back()->with('success', __('issue_reports.admin.settings_saved'));
    }
}
