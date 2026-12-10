<?php

namespace App\Services;

use App\Http\Controllers\WebGisController;
use App\Models\AnalysisCriterion;
use App\Models\AnalysisResult;
use App\Models\AnalysisRun;
use App\Models\AnalysisScore;
use App\Models\Destination;
use App\Models\Setting;
use App\Models\SpatialFeature;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SpatialAnalysisService
{
    public function __construct(
        private readonly GeoJsonValidator $geoJson,
        private readonly AhpCalculator $ahp,
        private readonly AuditLogger $audit,
    ) {}

    /**
     * Default spatial suitability criteria (normalized sum = 1.0).
     */
    public static function defaultCriteria(): array
    {
        return Setting::getValue('ahp_default_criteria', [
            ['code' => 'ACC', 'name' => 'Aksesibilitas & Jarak Jalan', 'weight' => 0.25, 'scale' => '1-9'],
            ['code' => 'ATR', 'name' => 'Potensi Daya Tarik Wisata', 'weight' => 0.30, 'scale' => '1-9'],
            ['code' => 'ECO', 'name' => 'Sensitivitas Ekologis & Konservasi', 'weight' => 0.20, 'scale' => '1-9'],
            ['code' => 'INF', 'name' => 'Kesiapan Infrastruktur & Fasilitas', 'weight' => 0.15, 'scale' => '1-9'],
            ['code' => 'CAP', 'name' => 'Kapasitas Daya Dukung Ruang', 'weight' => 0.10, 'scale' => '1-9'],
        ]);
    }

    /**
     * Execute spatial accessibility, carrying capacity, and AHP weighted overlay analysis.
     *
     * @throws ValidationException
     */
    public function runAnalysis(Destination $destination, User $analyst, array $input): AnalysisRun
    {
        $features = $destination->spatialFeatures()->where('validation_status', 'valid')->get();
        if ($features->isEmpty()) {
            throw ValidationException::withMessages([
                'destination_id' => 'Destinasi harus memiliki minimal satu fitur spasial yang valid sebelum dianalisis.',
            ]);
        }

        $method = $input['method'] ?? 'ahp_weighted_overlay';
        $criteriaInput = $input['criteria'] ?? self::defaultCriteria();
        $bufferKm = (float) ($input['conservation_buffer_km'] ?? 0.5);
        $areaPerVisitorSqM = (float) ($input['area_per_visitor_sqm'] ?? 25.0);
        $rotationFactor = (float) ($input['rotation_factor'] ?? 2.0);
        $crResult = null;

        if (! empty($input['pairwise_matrix'])) {
            $crResult = $this->ahp->computeFromPairwiseMatrix($input['pairwise_matrix']);
            if (! $crResult['is_consistent']) {
                throw ValidationException::withMessages([
                    'pairwise_matrix' => "Consistency Ratio (CR = {$crResult['cr']}) melebihi batas toleransi 0.10. Harap sesuaikan matriks perbandingan AHP.",
                ]);
            }
            foreach ($criteriaInput as $idx => &$criterion) {
                if (isset($crResult['weights'][$idx])) {
                    $criterion['weight'] = $crResult['weights'][$idx];
                }
            }
            unset($criterion);
        } else {
            $normalized = $this->ahp->normalizeWeights(array_column($criteriaInput, 'weight'));
            foreach ($criteriaInput as $idx => &$criterion) {
                $criterion['weight'] = $normalized[$idx];
            }
            unset($criterion);
        }

        $recentDailyVisitors = (float) ($destination->visitObservations()
            ->orderByDesc('observed_at')
            ->limit(30)
            ->avg('visitor_count') ?? 0);

        $roadFeatures = $features->where('feature_type', 'access_road');
        $conservationFeatures = $features->filter(fn (SpatialFeature $f) => $f->isProtected());

        return DB::transaction(function () use (
            $destination,
            $analyst,
            $features,
            $method,
            $criteriaInput,
            $bufferKm,
            $areaPerVisitorSqM,
            $rotationFactor,
            $crResult,
            $recentDailyVisitors,
            $roadFeatures,
            $conservationFeatures
        ) {
            $hasProtectedFeature = $conservationFeatures->isNotEmpty();

            $run = AnalysisRun::query()->create([
                'destination_id' => $destination->id,
                'created_by' => $analyst->id,
                'method' => $method,
                'parameters_json' => [
                    'conservation_buffer_km' => $bufferKm,
                    'area_per_visitor_sqm' => $areaPerVisitorSqM,
                    'rotation_factor' => $rotationFactor,
                    'ahp_consistency' => $crResult,
                ],
                'status' => 'completed',
                'run_at' => now(),
                'source_snapshot' => [
                    'feature_count' => $features->count(),
                    'visit_observation_count' => $destination->visitObservations()->count(),
                    'avg_daily_visitors' => round($recentDailyVisitors, 2),
                    'is_simulation' => $destination->is_simulation,
                ],
                'restriction_status' => $hasProtectedFeature ? 'conditional' : 'unrestricted',
            ]);

            $createdCriteria = [];
            foreach ($criteriaInput as $c) {
                $createdCriteria[] = AnalysisCriterion::query()->create([
                    'analysis_run_id' => $run->id,
                    'code' => $c['code'],
                    'name' => $c['name'],
                    'weight' => $c['weight'],
                    'scale' => $c['scale'] ?? '1-9',
                ]);
            }

            foreach ($features as $feature) {
                $centroid = $this->geoJson->centroid($feature->geometry_json);
                $roadDistanceKm = $this->nearestDistanceKm($centroid, $roadFeatures, 2.5);
                $conservationDistanceKm = $this->nearestDistanceKm($centroid, $conservationFeatures, 5.0);
                $areaHa = $this->geoJson->estimateAreaHectares($feature->geometry_json);
                $attrs = $feature->attributes_json ?? [];

                // Carrying capacity (RCC/ECC) derived from explicit feature capacity or polygon area
                $capacityValue = isset($attrs['daily_capacity']) && is_numeric($attrs['daily_capacity'])
                    ? (float) $attrs['daily_capacity']
                    : ($areaHa > 0
                        ? round(($areaHa * 10000.0 / max(1.0, $areaPerVisitorSqM)) * $rotationFactor, 2)
                        : 150.0);

                $loadRatio = $capacityValue > 0 ? round($recentDailyVisitors / $capacityValue, 4) : 0.0;

                // Determine restriction status: conservation flags CANNOT be overridden by suitability scores
                $isProhibited = $feature->feature_type === 'conservation_zone'
                    || (bool) ($attrs['is_protected'] ?? false)
                    || ($attrs['restriction_status'] ?? null) === 'prohibited';

                $isConditional = ! $isProhibited && (
                    $feature->feature_type === 'buffer_zone'
                    || ($conservationFeatures->isNotEmpty() && $conservationDistanceKm <= $bufferKm)
                    || $loadRatio >= 1.0
                );

                $restrictionStatus = $isProhibited
                    ? 'prohibited'
                    : ($isConditional ? 'conditional' : 'unrestricted');

                $compositeScore = 0.0;
                foreach ($createdCriteria as $criterion) {
                    $rawScore = $this->scoreCriterionForFeature(
                        $criterion->code,
                        $feature,
                        $roadDistanceKm,
                        $conservationDistanceKm,
                        $loadRatio,
                        $capacityValue
                    );
                    $weightedScore = round($rawScore * $criterion->weight, 4);
                    $compositeScore += $weightedScore;

                    AnalysisScore::query()->create([
                        'analysis_run_id' => $run->id,
                        'criterion_id' => $criterion->id,
                        'feature_id' => $feature->id,
                        'raw_score' => $rawScore,
                        'weighted_score' => $weightedScore,
                    ]);
                }

                $compositeScore = round($compositeScore, 4);

                // Classification respects conservation restriction and capacity thresholds
                $classification = match (true) {
                    $restrictionStatus === 'prohibited' => 'protected',
                    $loadRatio > 1.0 => 'over_capacity',
                    $compositeScore >= 7.0 => 'high_suitability',
                    $compositeScore >= 4.5 => 'moderate_suitability',
                    default => 'low_suitability',
                };

                AnalysisResult::query()->create([
                    'analysis_run_id' => $run->id,
                    'feature_id' => $feature->id,
                    'composite_score' => $compositeScore,
                    'capacity_value' => $capacityValue,
                    'visitor_load_ratio' => $loadRatio,
                    'classification' => $classification,
                    'restriction_status' => $restrictionStatus,
                    'result_json' => [
                        'nearest_road_km' => round($roadDistanceKm, 3),
                        'nearest_conservation_km' => round($conservationDistanceKm, 3),
                        'area_ha' => round($areaHa, 2),
                        'conservation_override_guard' => $restrictionStatus === 'prohibited',
                    ],
                ]);
            }

            $this->audit->log($analyst, 'analysis.run', 'analysis_run', $run->id, [
                'destination_id' => $destination->id,
                'method' => $method,
                'features_analyzed' => $features->count(),
            ]);

            WebGisController::invalidateCache();

            WebGisController::invalidateCache();

            return $run->load(['criteria', 'results.feature']);
        });
    }

    private function nearestDistanceKm(?array $centroid, iterable $targets, float $fallbackKm): float
    {
        if (! $centroid) {
            return $fallbackKm;
        }

        $min = null;
        foreach ($targets as $target) {
            $targetCentroid = $this->geoJson->centroid($target->geometry_json);
            if (! $targetCentroid) {
                continue;
            }
            $dist = $this->geoJson->haversineKm(
                $centroid['lat'],
                $centroid['lng'],
                $targetCentroid['lat'],
                $targetCentroid['lng']
            );
            $min = $min === null ? $dist : min($min, $dist);
        }

        return $min ?? $fallbackKm;
    }

    private function scoreCriterionForFeature(
        string $code,
        SpatialFeature $feature,
        float $roadDistanceKm,
        float $conservationDistanceKm,
        float $loadRatio,
        float $capacityValue
    ): float {
        $attrs = $feature->attributes_json ?? [];

        return match (strtoupper($code)) {
            'ACC' => match (true) {
                $roadDistanceKm <= 0.5 => 9.0,
                $roadDistanceKm <= 1.5 => 7.5,
                $roadDistanceKm <= 3.0 => 5.5,
                default => 3.0,
            },
            'ATR' => (float) ($attrs['attraction_rating'] ?? match ($feature->feature_type) {
                'attraction_point' => 8.5,
                'boundary' => 7.0,
                'facility' => 6.5,
                default => 5.0,
            }),
            'ECO' => $feature->isProtected()
                ? 2.0
                : ($conservationDistanceKm >= 1.5 ? 8.0 : 5.5),
            'INF' => (float) ($attrs['infrastructure_rating'] ?? match ($feature->feature_type) {
                'facility', 'access_road' => 8.0,
                'attraction_point' => 6.5,
                default => 5.5,
            }),
            'CAP' => match (true) {
                $loadRatio <= 0.5 => 9.0,
                $loadRatio <= 0.85 => 7.0,
                $loadRatio <= 1.0 => 5.0,
                default => 2.5,
            },
            default => (float) ($attrs['custom_score'] ?? 6.0),
        };
    }
}
