<?php

namespace App\Services;

use App\Models\Lesson;

/**
 * Fills in the duration of the lessons that have a video but no time.
 *
 * The lessons were synced before the duration fallback existed, so they were
 * saved with an empty time and the player had nothing to show in its time
 * readout. This reads the missing ones from the watch page, the same way a
 * playlist sync does, and leaves the ones it cannot read alone.
 */
class LessonDurationBackfill
{
    public function __construct(private YouTubeService $youtube) {}

    /**
     * @return array{scanned:int, filled:int, failed:int}
     */
    public function run(?int $limit = null): array
    {
        $query = Lesson::query()
            ->whereNotNull('youtube_video_id')
            ->where(function ($q) {
                $q->whereNull('duration_seconds')->orWhere('duration_seconds', 0);
            })
            ->orderBy('id');

        if ($limit) {
            $query->limit($limit);
        }

        $lessons = $query->get();

        $filled = 0;
        $failed = 0;

        foreach ($lessons as $lesson) {
            $seconds = $this->youtube->durationFor($lesson->youtube_video_id);

            if ($seconds) {
                $lesson->update(['duration_seconds' => $seconds]);
                $filled++;

                continue;
            }

            $failed++;
        }

        return [
            'scanned' => $lessons->count(),
            'filled' => $filled,
            'failed' => $failed,
        ];
    }
}
