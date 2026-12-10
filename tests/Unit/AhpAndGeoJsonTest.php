<?php

namespace Tests\Unit;

use App\Services\AhpCalculator;
use App\Services\GeoJsonValidator;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class AhpAndGeoJsonTest extends TestCase
{
    public function test_ahp_computes_consistent_weights(): void
    {
        $ahp = new AhpCalculator;
        $matrix = [
            [1, 3, 5],
            [1 / 3, 1, 3],
            [1 / 5, 1 / 3, 1],
        ];

        $result = $ahp->computeFromPairwiseMatrix($matrix);

        $this->assertTrue($result['is_consistent']);
        $this->assertLessThanOrEqual(0.10, $result['cr']);
        $this->assertEqualsWithDelta(1.0, array_sum($result['weights']), 0.01);
        $this->assertGreaterThan($result['weights'][1], $result['weights'][0]);
        $this->assertGreaterThan($result['weights'][2], $result['weights'][1]);
    }

    public function test_ahp_flags_inconsistent_matrix(): void
    {
        $ahp = new AhpCalculator;
        // Deliberately inconsistent pairwise cycle: A >> B, B >> C, C >> A
        $matrix = [
            [1, 9, 1 / 9],
            [1 / 9, 1, 9],
            [9, 1 / 9, 1],
        ];

        $result = $ahp->computeFromPairwiseMatrix($matrix);

        $this->assertFalse($result['is_consistent']);
        $this->assertGreaterThan(0.10, $result['cr']);
    }

    public function test_geojson_validator_accepts_valid_point_and_polygon_and_calculates_area(): void
    {
        $validator = new GeoJsonValidator;

        $point = $validator->validate(['type' => 'Point', 'coordinates' => [114.24, -8.05]], 'EPSG:4326');
        $this->assertSame('Point', $point['type']);

        $polygon = $validator->validate([
            'type' => 'Polygon',
            'coordinates' => [[[114.23, -8.07], [114.25, -8.07], [114.25, -8.05], [114.23, -8.05], [114.23, -8.07]]],
        ], 'EPSG:4326');

        $this->assertSame('Polygon', $polygon['type']);
        $this->assertGreaterThan(100, $validator->estimateAreaHectares($polygon));
    }

    public function test_geojson_validator_rejects_unclosed_polygon(): void
    {
        $validator = new GeoJsonValidator;

        $this->expectException(ValidationException::class);

        $validator->validate([
            'type' => 'Polygon',
            'coordinates' => [[[114.23, -8.07], [114.25, -8.07], [114.25, -8.05], [114.23, -8.05]]],
        ], 'EPSG:4326');
    }

    public function test_geojson_validator_rejects_out_of_range_wgs84(): void
    {
        $validator = new GeoJsonValidator;

        $this->expectException(ValidationException::class);

        $validator->validate([
            'type' => 'Point',
            'coordinates' => [200.0, -95.0],
        ], 'EPSG:4326');
    }
}
