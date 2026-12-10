<?php

namespace App\Http\Controllers;

use App\Models\AnalysisResult;
use App\Models\Destination;
use App\Models\Setting;
use App\Models\SpatialFeature;
use App\Services\GeoJsonValidator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class WebGisController extends Controller
{
    public function __construct(
        private readonly GeoJsonValidator $geoJson,
    ) {}

    public static function invalidateCache(): void
    {
        $version = (int) Cache::get('webgis:version', 1);
        Cache::forever('webgis:version', $version + 1);
        Cache::forget('dashboard:summary');
    }

    public function index(Request $request): View
    {
        $destinations = Destination::query()->orderBy('name')->get();
        $selectedDestinationId = $request->query('destination_id');
        $mapCenter = Setting::getValue('map_default_center', [
            'lat' => -2.5,
            'lng' => 118.0,
            'zoom' => 5,
        ]);

        return view('webgis.index', compact('destinations', 'selectedDestinationId', 'mapCenter'));
    }

    public function geojson(Request $request): JsonResponse
    {
        $destinationId = (string) $request->query('destination_id', '');
        $layer = (string) $request->query('layer', 'all');
        $thematic = (string) $request->query('thematic', 'suitability');
        $bboxRaw = (string) $request->query('bbox', '');
        $version = (int) Cache::get('webgis:version', 1);

        $bbox = null;
        if ($bboxRaw !== '') {
            $parts = array_map('floatval', explode(',', $bboxRaw));
            if (count($parts) === 4) {
                $bbox = $parts; // [minLng, minLat, maxLng, maxLat]
            }
        }

        $cacheKey = 'webgis:geojson:v'.$version.':'.md5("{$destinationId}|{$layer}|{$thematic}|{$bboxRaw}");

        $payload = Cache::remember($cacheKey, now()->addMinutes(10), function () use ($destinationId, $layer, $thematic, $bbox) {
            $features = SpatialFeature::query()
                ->with(['destination'])
                ->where('validation_status', 'valid')
                ->when($destinationId !== '', fn ($q) => $q->where('destination_id', $destinationId))
                ->when($layer !== '' && $layer !== 'all', fn ($q) => $q->where('feature_type', $layer))
                ->get();

            if ($bbox) {
                [$minLng, $minLat, $maxLng, $maxLat] = $bbox;
                $features = $features->filter(function (SpatialFeature $f) use ($minLng, $minLat, $maxLng, $maxLat) {
                    $c = $this->geoJson->centroid($f->geometry_json);
                    if (! $c) {
                        return false;
                    }

                    return $c['lng'] >= $minLng && $c['lng'] <= $maxLng
                        && $c['lat'] >= $minLat && $c['lat'] <= $maxLat;
                });
            }

            $latestResults = AnalysisResult::query()
                ->whereIn('feature_id', $features->pluck('id'))
                ->orderByDesc('id')
                ->get()
                ->unique('feature_id')
                ->keyBy('feature_id');

            $geoJsonFeatures = $features->map(function (SpatialFeature $feature) use ($latestResults, $thematic) {
                $result = $latestResults->get($feature->id);
                $cover = $feature->destination?->coverMedia();

                return [
                    'type' => 'Feature',
                    'id' => $feature->id,
                    'geometry' => $feature->geometry_json,
                    'properties' => [
                        'feature_id' => $feature->id,
                        'name' => $feature->name ?? ucfirst(str_replace('_', ' ', $feature->feature_type)),
                        'feature_type' => $feature->feature_type,
                        'crs' => $feature->crs,
                        'source' => $feature->source,
                        'destination_id' => $feature->destination_id,
                        'destination_code' => $feature->destination?->code,
                        'destination_name' => $feature->destination?->name,
                        'cover_image' => $cover['webp'] ?? null,
                        'is_simulation' => (bool) $feature->destination?->is_simulation,
                        'is_protected' => $feature->isProtected(),
                        'thematic_mode' => $thematic,
                        'composite_score' => $result?->composite_score,
                        'capacity_value' => $result?->capacity_value,
                        'visitor_load_ratio' => $result?->visitor_load_ratio,
                        'classification' => $result?->classification ?? 'unanalyzed',
                        'restriction_status' => $result?->restriction_status ?? ($feature->isProtected() ? 'prohibited' : 'unrestricted'),
                        'attributes' => $feature->attributes_json ?? [],
                    ],
                ];
            })->values();

            return [
                'type' => 'FeatureCollection',
                'features' => $geoJsonFeatures,
            ];
        });

        return response()->json($payload)->header('Cache-Control', 'private, max-age=60');
    }
}
