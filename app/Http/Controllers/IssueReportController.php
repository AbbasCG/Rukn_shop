<?php

namespace App\Http\Controllers;

use App\Models\IssueReport;
use App\Support\IssueReporting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Receives a "report a problem" from the floating button: a description,
 * the page it was sent from and, usually, a screenshot.
 */
class IssueReportController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless(IssueReporting::allows($user), 403);

        $validated = $request->validate([
            'description' => ['required', 'string', 'min:3', 'max:2000'],
            'screenshot' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
            'page_url' => ['required', 'string', 'max:2000'],
            'viewport' => ['nullable', 'string', 'regex:/^\d{2,5}x\d{2,5}$/'],
            'email' => [$user ? 'prohibited' : 'nullable', 'email', 'max:255'],
        ]);

        $path = null;
        if ($request->hasFile('screenshot')) {
            $file = $request->file('screenshot');
            $path = $file->storeAs(
                'issue-reports/' . now()->format('Y/m'),
                Str::uuid() . '.' . $file->extension(),
                IssueReport::DISK,
            );
        }

        $report = IssueReport::create([
            'user_id' => $user?->id,
            'email' => $validated['email'] ?? null,
            'description' => $validated['description'],
            'screenshot_path' => $path,
            // Only our own pages: anything else is kept as its path.
            'page_url' => $this->ownUrl($validated['page_url']),
            'viewport' => $validated['viewport'] ?? null,
            'user_agent' => Str::limit((string) $request->userAgent(), 490, ''),
            'locale' => app()->getLocale(),
        ]);
        \App\Jobs\AiBackgroundTask::start('issue', $report);

        return response()->json(['message' => __('issue_reports.widget.sent')], 201);
    }

    private function ownUrl(string $url): string
    {
        $parts = parse_url($url);
        if ($parts === false) {
            return '/';
        }

        $path = ($parts['path'] ?? '/') . (isset($parts['query']) ? '?' . $parts['query'] : '');

        return url(Str::start($path, '/'));
    }
}
