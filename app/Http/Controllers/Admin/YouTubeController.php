<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\LessonDurationBackfill;
use App\Services\YouTubeConnection;
use Illuminate\Http\Request;

/**
 * The YouTube panel in the admin area.
 *
 * The lesson lengths come from YouTube, and when a source is not available
 * the lengths stay empty without saying why. This panel shows what the site
 * can and cannot read, and gives the owner the actions that fix it.
 */
class YouTubeController extends Controller
{
    public function index(YouTubeConnection $connection)
    {
        $summary = $connection->summary();
        $report = $connection->report();

        $missing = \App\Models\Lesson::whereNotNull('youtube_video_id')
            ->where(function ($q) {
                $q->whereNull('duration_seconds')->orWhere('duration_seconds', 0);
            })
            ->count();

        return view('admin.youtube.index', [
            'summary' => $summary,
            'report' => $report,
            'missing' => $missing,
        ]);
    }

    /**
     * Save the Data API key and report whether it works.
     */
    public function saveKey(Request $request, YouTubeConnection $connection)
    {
        $request->validate([
            'key' => ['nullable', 'string', 'max:200'],
        ]);

        $key = trim((string) $request->input('key', ''));

        \App\Models\Setting::set('stats.youtube_api_key', $key, 'string', 'stats');

        if ($key === '') {
            return back()->with('status', 'API key removed.');
        }

        $report = $connection->report();
        $detail = $report['api_key']['detail'] ?? '';

        return back()->with(
            'status',
            $report['api_key']['ok']
                ? 'API key saved and working. '.$detail
                : 'API key saved, but it does not work yet. '.$detail
        );
    }

    /**
     * Read the length of every lesson that has a video but no time.
     */
    public function backfill(LessonDurationBackfill $backfill)
    {
        $result = $backfill->run();

        return back()->with('status', sprintf(
            'Read %d duration(s). %d lesson(s) still have no time.',
            $result['filled'],
            $result['failed']
        ));
    }
}
