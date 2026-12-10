<?php

namespace App\Console\Commands;

use App\Models\DestinationCamera;
use App\Services\CctvFeedService;
use Illuminate\Console\Command;

class SyncLiveCctvStreams extends Command
{
    protected $signature = 'geotour:sync-live-cctv';

    protected $description = 'Verify active YouTube Live streams and auto-refresh restarted Video IDs from channel_id';

    public function handle(CctvFeedService $feedService): int
    {
        $cameras = DestinationCamera::query()
            ->where('provider', 'youtube_embed')
            ->where('is_active', true)
            ->get();

        $okCount = 0;
        foreach ($cameras as $camera) {
            $synced = $feedService->syncYoutubeLiveStream($camera);
            if ($synced) {
                $okCount++;
                $this->line("[OK] {$camera->name} -> {$camera->stream_url}");
            } else {
                $this->warn("[STALE] {$camera->name} (tidak ditemukan stream live aktif)");
            }
        }

        $this->info("Selesai sinkronisasi {$okCount}/{$cameras->count()} kamera YouTube Live.");

        return self::SUCCESS;
    }
}
