<?php

namespace App\Services;

use Illuminate\Validation\ValidationException;

class GeoJsonValidator
{
    public const VALID_TYPES = [
        'Point',
        'LineString',
        'Polygon',
        'MultiPoint',
        'MultiLineString',
        'MultiPolygon',
    ];

    public const VALID_CRS = [
        'EPSG:4326',
        'EPSG:3857',
        'LOCAL:SIMULATION',
    ];

    /**
     * Validate GeoJSON geometry structure, coordinates, and CRS consistency.
     *
     * @throws ValidationException
     */
    public function validate(array $geometry, string $crs = 'EPSG:4326', bool $isSimulation = false): array
    {
        if (! in_array($crs, self::VALID_CRS, true)) {
            throw ValidationException::withMessages([
                'crs' => "CRS '{$crs}' tidak didukung. Gunakan EPSG:4326, EPSG:3857, atau LOCAL:SIMULATION.",
            ]);
        }

        if ($isSimulation && $crs === 'EPSG:4326') {
            // Simulation features can still use EPSG:4326 coordinates for map preview or LOCAL:SIMULATION,
            // but we record explicit CRS without implying real-world survey authority.
        }

        $type = $geometry['type'] ?? null;
        if (! is_string($type) || ! in_array($type, self::VALID_TYPES, true)) {
            throw ValidationException::withMessages([
                'geometry_json' => 'Tipe GeoJSON harus berupa Point, LineString, Polygon, MultiPoint, MultiLineString, atau MultiPolygon.',
            ]);
        }

        $coordinates = $geometry['coordinates'] ?? null;
        if (! is_array($coordinates) || $coordinates === []) {
            throw ValidationException::withMessages([
                'geometry_json' => 'Koordinat GeoJSON tidak boleh kosong.',
            ]);
        }

        $checkWgs84 = ($crs === 'EPSG:4326');
        $this->validateCoordinatesByType($type, $coordinates, $checkWgs84);

        return [
            'type' => $type,
            'coordinates' => $coordinates,
        ];
    }

    private function validateCoordinatesByType(string $type, array $coords, bool $checkWgs84): void
    {
        match ($type) {
            'Point' => $this->assertPosition($coords, $checkWgs84),
            'MultiPoint', 'LineString' => $this->assertPositionList($coords, $type === 'LineString' ? 2 : 1, $checkWgs84),
            'MultiLineString' => $this->assertNested($coords, fn ($ring) => $this->assertPositionList($ring, 2, $checkWgs84)),
            'Polygon' => $this->assertPolygonRings($coords, $checkWgs84),
            'MultiPolygon' => $this->assertNested($coords, fn ($poly) => $this->assertPolygonRings($poly, $checkWgs84)),
        };
    }

    private function assertNested(array $items, callable $callback): void
    {
        if ($items === []) {
            throw ValidationException::withMessages(['geometry_json' => 'Struktur koordinat GeoJSON tidak valid.']);
        }
        foreach ($items as $item) {
            if (! is_array($item)) {
                throw ValidationException::withMessages(['geometry_json' => 'Struktur koordinat GeoJSON tidak valid.']);
            }
            $callback($item);
        }
    }

    private function assertPolygonRings(array $rings, bool $checkWgs84): void
    {
        if ($rings === []) {
            throw ValidationException::withMessages(['geometry_json' => 'Polygon harus memiliki minimal satu ring.']);
        }

        foreach ($rings as $ring) {
            if (! is_array($ring)) {
                throw ValidationException::withMessages(['geometry_json' => 'Ring Polygon tidak valid.']);
            }
            $this->assertPositionList($ring, 4, $checkWgs84);
            $first = $ring[0];
            $last = $ring[count($ring) - 1];
            if ((float) $first[0] !== (float) $last[0] || (float) $first[1] !== (float) $last[1]) {
                throw ValidationException::withMessages([
                    'geometry_json' => 'Ring Polygon harus tertutup (koordinat awal dan akhir harus sama).',
                ]);
            }
        }
    }

    private function assertPositionList(array $list, int $minCount, bool $checkWgs84): void
    {
        if (count($list) < $minCount) {
            throw ValidationException::withMessages([
                'geometry_json' => "Geometri memerlukan minimal {$minCount} titik koordinat.",
            ]);
        }
        foreach ($list as $pos) {
            if (! is_array($pos)) {
                throw ValidationException::withMessages(['geometry_json' => 'Format titik koordinat GeoJSON tidak valid.']);
            }
            $this->assertPosition($pos, $checkWgs84);
        }
    }

    private function assertPosition(array $pos, bool $checkWgs84): void
    {
        if (count($pos) < 2 || ! is_numeric($pos[0]) || ! is_numeric($pos[1])) {
            throw ValidationException::withMessages([
                'geometry_json' => 'Setiap titik koordinat harus berupa [longitude, latitude] numerik.',
            ]);
        }

        $lng = (float) $pos[0];
        $lat = (float) $pos[1];

        if ($checkWgs84 && ($lng < -180.0 || $lng > 180.0 || $lat < -90.0 || $lat > 90.0)) {
            throw ValidationException::withMessages([
                'geometry_json' => 'Koordinat EPSG:4326 di luar rentang valid (longitude -180..180, latitude -90..90).',
            ]);
        }
    }

    /**
     * Compute a representative [lat, lng] centroid for spatial calculations.
     */
    public function centroid(array $geometry): ?array
    {
        $points = [];
        $this->collectPoints($geometry['coordinates'] ?? [], $points);

        if ($points === []) {
            return null;
        }

        $sumLng = 0.0;
        $sumLat = 0.0;
        foreach ($points as $p) {
            $sumLng += $p[0];
            $sumLat += $p[1];
        }

        $count = count($points);

        return [
            'lat' => $sumLat / $count,
            'lng' => $sumLng / $count,
        ];
    }

    private function collectPoints(mixed $node, array &$points): void
    {
        if (! is_array($node) || $node === []) {
            return;
        }

        if (isset($node[0], $node[1]) && is_numeric($node[0]) && is_numeric($node[1])) {
            $points[] = [(float) $node[0], (float) $node[1]];

            return;
        }

        foreach ($node as $child) {
            $this->collectPoints($child, $points);
        }
    }

    public function haversineKm(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $earthRadiusKm = 6371.0;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);

        $a = sin($dLat / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

        return 2 * $earthRadiusKm * asin(min(1.0, sqrt($a)));
    }

    /**
     * Approximate area in hectares for Polygon/MultiPolygon using equirectangular projection.
     */
    public function estimateAreaHectares(array $geometry): float
    {
        $type = $geometry['type'] ?? '';
        $coords = $geometry['coordinates'] ?? [];

        if ($type === 'Polygon' && isset($coords[0])) {
            return $this->ringAreaHa($coords[0]);
        }

        if ($type === 'MultiPolygon') {
            $total = 0.0;
            foreach ($coords as $poly) {
                if (isset($poly[0])) {
                    $total += $this->ringAreaHa($poly[0]);
                }
            }

            return $total;
        }

        return 0.0;
    }

    private function ringAreaHa(array $ring): float
    {
        if (count($ring) < 4) {
            return 0.0;
        }

        $avgLat = array_sum(array_map(fn ($p) => (float) $p[1], $ring)) / count($ring);
        $metersPerDegLat = 111320.0;
        $metersPerDegLng = 111320.0 * max(0.01, cos(deg2rad($avgLat)));

        $areaSqM = 0.0;
        $n = count($ring);
        for ($i = 0; $i < $n - 1; $i++) {
            $x1 = (float) $ring[$i][0] * $metersPerDegLng;
            $y1 = (float) $ring[$i][1] * $metersPerDegLat;
            $x2 = (float) $ring[$i + 1][0] * $metersPerDegLng;
            $y2 = (float) $ring[$i + 1][1] * $metersPerDegLat;
            $areaSqM += ($x1 * $y2) - ($x2 * $y1);
        }

        return abs($areaSqM) / 2.0 / 10000.0;
    }
}
