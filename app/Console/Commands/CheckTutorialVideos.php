<?php

namespace App\Console\Commands;

use App\Exceptions\YouTubeException;
use App\Models\Tutorial;
use App\Services\YouTubeService;
use Illuminate\Console\Command;

class CheckTutorialVideos extends Command
{
    protected $signature = 'tutorials:check-videos';

    protected $description = 'Check YouTube availability for every tutorial, including drafts and history';

    public function handle(YouTubeService $youtube): int
    {
        $checked = 0;
        $unavailable = 0;
        $failed = 0;

        Tutorial::chunkById(50, function ($tutorials) use ($youtube, &$checked, &$unavailable, &$failed): void {
            try {
                $videos = $youtube->videos($tutorials->pluck('youtube_video_id')->all());
            } catch (YouTubeException $exception) {
                $failed += $tutorials->count();
                $this->warn($exception->getMessage().' Existing health information was preserved.');

                return;
            }

            foreach ($tutorials as $tutorial) {
                $available = $videos[$tutorial->youtube_video_id]['available'] ?? false;
                // Do not overwrite health for a video an admin changed during the request.
                $updated = Tutorial::whereKey($tutorial->id)
                    ->where('youtube_video_id', $tutorial->youtube_video_id)
                    ->update(['health_status' => $available ? 'available' : 'unavailable', 'last_checked_at' => now()]);
                $checked += $updated;
                $unavailable += $updated && ! $available ? 1 : 0;
            }
        });

        $this->info("Checked: {$checked}. Unavailable: {$unavailable}. Not checked: {$failed}.");

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }
}
