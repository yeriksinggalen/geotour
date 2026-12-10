<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Destination extends Model
{
    protected $fillable = [
        'code',
        'name',
        'type',
        'description',
        'cover_image',
        'status',
        'source',
        'is_simulation',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'is_simulation' => 'boolean',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function spatialFeatures(): HasMany
    {
        return $this->hasMany(SpatialFeature::class);
    }

    public function visitObservations(): HasMany
    {
        return $this->hasMany(VisitObservation::class);
    }

    public function analysisRuns(): HasMany
    {
        return $this->hasMany(AnalysisRun::class);
    }

    public function spatialPlans(): HasMany
    {
        return $this->hasMany(SpatialPlan::class);
    }

    public function monitoringRecords(): HasMany
    {
        return $this->hasMany(MonitoringRecord::class);
    }

    public function cameras(): HasMany
    {
        return $this->hasMany(DestinationCamera::class);
    }

    /**
     * Resolve optimized cover image sources (WebP + fallback JPEG) without external CDN dependencies.
     *
     * @return array{webp: string, webp_srcset: string|null, fallback: string, fallback_srcset: string|null, width: int, height: int}
     */
    public function coverMedia(): array
    {
        if ($this->cover_image && str_starts_with($this->cover_image, 'images/')) {
            $base = preg_replace('/\.(jpg|jpeg|png|webp)$/i', '', $this->cover_image);

            return [
                'webp' => asset($base.'.webp'),
                'webp_srcset' => asset($base.'-640w.webp').' 640w, '.asset($base.'.webp').' 1280w',
                'fallback' => asset($base.'.jpg'),
                'fallback_srcset' => asset($base.'-640w.jpg').' 640w, '.asset($base.'.jpg').' 1280w',
                'width' => 1280,
                'height' => 853,
            ];
        }

        if ($this->cover_image) {
            $base = preg_replace('/\.(jpg|jpeg|png|webp)$/i', '', ltrim($this->cover_image, '/'));
            $disk = Storage::disk('public');
            $hasWebp = $disk->exists($base.'.webp');
            $has640Webp = $disk->exists($base.'-640w.webp');
            $has640Jpg = $disk->exists($base.'-640w.jpg');

            return [
                'webp' => asset('storage/'.($hasWebp ? $base.'.webp' : ltrim($this->cover_image, '/'))),
                'webp_srcset' => ($hasWebp && $has640Webp)
                    ? asset('storage/'.$base.'-640w.webp').' 640w, '.asset('storage/'.$base.'.webp').' 1280w'
                    : null,
                'fallback' => asset('storage/'.ltrim($this->cover_image, '/')),
                'fallback_srcset' => $has640Jpg
                    ? asset('storage/'.$base.'-640w.jpg').' 640w, '.asset('storage/'.ltrim($this->cover_image, '/')).' 1280w'
                    : null,
                'width' => 1280,
                'height' => 853,
            ];
        }

        $defaultBase = match ($this->type) {
            'ecotourism' => 'images/dest-mangrove',
            'marine' => 'images/dest-karst',
            'cultural' => 'images/dest-cultural',
            'agrotourism' => 'images/dest-agro',
            'heritage' => 'images/dest-heritage',
            'natural' => 'images/dest-ijen',
            default => 'images/geotour-hero',
        };

        return [
            'webp' => asset($defaultBase.'.webp'),
            'webp_srcset' => asset($defaultBase.'-640w.webp').' 640w, '.asset($defaultBase.'.webp').' 1280w',
            'fallback' => asset($defaultBase.'.jpg'),
            'fallback_srcset' => asset($defaultBase.'-640w.jpg').' 640w, '.asset($defaultBase.'.jpg').' 1280w',
            'width' => 1280,
            'height' => 853,
        ];
    }
}
