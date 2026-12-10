<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\Page;
use Illuminate\Support\Carbon;

class SeoController extends Controller
{
    public function sitemap()
    {
        $urls = [
            url('/'),
            url('/courses'),
            url('/contact'),
            url('/reviews'),
            url('/faq'),
        ];

        foreach (Course::visible()->get() as $course) {
            $urls[] = route('courses.show', $course);
        }

        foreach (['about', 'terms', 'privacy'] as $key) {
            if (Page::where('key', $key)->exists()) {
                $urls[] = route('page', $key);
            }
        }

        $xml = '<?xml version="1.0" encoding="UTF-8"?>';
        $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
        foreach (array_unique($urls) as $u) {
            $xml .= '<url><loc>'.htmlspecialchars($u).'</loc><lastmod>'.Carbon::now()->toDateString().'</lastmod></url>';
        }
        $xml .= '</urlset>';

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    /**
     * Live YouTube subscriber count. Falls back to the admin setting when the
     * Data API is not configured, so the UI always renders a number.
     */
    public function youtubeSubscribers()
    {
        $key = config('services.youtube.key');
        $channel = setting('stats.youtube_channel_id') ?: config('services.youtube.channel_id');

        if ($key && $channel) {
            try {
                $res = \Illuminate\Support\Facades\Http::timeout(8)->get('https://www.googleapis.com/youtube/v3/channels', [
                    'part' => 'statistics',
                    'id' => $channel,
                    'key' => $key,
                ]);

                $count = $res->json('items.0.statistics.subscriberCount');
                if ($count !== null) {
                    return response()->json(['subscribers' => (int) $count]);
                }
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return response()->json(['subscribers' => (int) setting('stat.subscribers', 0)]);
    }
}
