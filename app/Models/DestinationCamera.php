<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DestinationCamera extends Model
{
    protected $fillable = [
        'destination_id',
        'name',
        'provider',
        'source_code',
        'channel_id',
        'camera_index',
        'stream_url',
        'is_active',
        'is_featured',
        'last_synced_at',
    ];

    protected function casts(): array
    {
        return [
            'camera_index' => 'integer',
            'is_active' => 'boolean',
            'is_featured' => 'boolean',
            'last_synced_at' => 'datetime',
        ];
    }

    public function destination(): BelongsTo
    {
        return $this->belongsTo(Destination::class);
    }

    public function youtubeEmbedUrl(): ?string
    {
        if ($this->provider !== 'youtube_embed') {
            return null;
        }

        if (preg_match('~(?:youtube\.com/(?:watch\?v=|embed/|live/)|youtu\.be/)([A-Za-z0-9_-]{11})~', $this->stream_url, $m)) {
            return 'https://www.youtube-nocookie.com/embed/'.$m[1].'?rel=0&playsinline=1';
        }

        return null;
    }

    public function isLiveVideo(): bool
    {
        return in_array($this->provider, ['youtube_embed', 'hls_stream'], true);
    }

    public function providerLabel(): string
    {
        return match ($this->provider) {
            'youtube_embed' => 'YouTube Live Video',
            'hls_stream' => 'Video Live HLS (.m3u8)',
            'magma_esdm' => 'MAGMA PVMBG Snapshot',
            'snapshot_url' => 'Snapshot HTTPS',
            default => strtoupper(str_replace('_', ' ', $this->provider)),
        };
    }
}
