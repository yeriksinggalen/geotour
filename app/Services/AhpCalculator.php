<?php

namespace App\Services;

use Illuminate\Validation\ValidationException;

class AhpCalculator
{
    /**
     * Saaty Random Index (RI) for matrix sizes 1..8.
     */
    private const RANDOM_INDEX = [
        1 => 0.00,
        2 => 0.00,
        3 => 0.58,
        4 => 0.90,
        5 => 1.12,
        6 => 1.24,
        7 => 1.32,
        8 => 1.41,
    ];

    /**
     * Compute AHP weights, lambda_max, CI, and CR from a square pairwise comparison matrix.
     *
     * @param  array<int, array<int, float>>  $matrix
     * @return array{weights: array<int, float>, lambda_max: float, ci: float, cr: float, is_consistent: bool}
     *
     * @throws ValidationException
     */
    public function computeFromPairwiseMatrix(array $matrix): array
    {
        $n = count($matrix);
        if ($n < 2 || $n > 8) {
            throw ValidationException::withMessages([
                'matrix' => 'Matriks perbandingan berpasangan AHP harus berukuran 2x2 hingga 8x8.',
            ]);
        }

        foreach ($matrix as $i => $row) {
            if (! is_array($row) || count($row) !== $n) {
                throw ValidationException::withMessages([
                    'matrix' => 'Matriks AHP harus berbentuk persegi (N x N).',
                ]);
            }
            foreach ($row as $j => $val) {
                if (! is_numeric($val) || (float) $val <= 0) {
                    throw ValidationException::withMessages([
                        'matrix' => 'Nilai matriks AHP harus bilangan positif.',
                    ]);
                }
            }
        }

        $colSums = array_fill(0, $n, 0.0);
        for ($j = 0; $j < $n; $j++) {
            for ($i = 0; $i < $n; $i++) {
                $colSums[$j] += (float) $matrix[$i][$j];
            }
        }

        $weights = array_fill(0, $n, 0.0);
        for ($i = 0; $i < $n; $i++) {
            $rowSum = 0.0;
            for ($j = 0; $j < $n; $j++) {
                $rowSum += ((float) $matrix[$i][$j]) / $colSums[$j];
            }
            $weights[$i] = round($rowSum / $n, 6);
        }

        // Normalize rounding drift so weights sum cleanly to 1.0
        $weightSum = array_sum($weights);
        if ($weightSum > 0) {
            $weights = array_map(fn (float $w) => round($w / $weightSum, 6), $weights);
        }

        // Weighted sum vector A * w
        $lambdaMax = 0.0;
        for ($i = 0; $i < $n; $i++) {
            $aw = 0.0;
            for ($j = 0; $j < $n; $j++) {
                $aw += ((float) $matrix[$i][$j]) * $weights[$j];
            }
            $lambdaMax += $aw / max($weights[$i], 1e-9);
        }
        $lambdaMax = round($lambdaMax / $n, 6);

        $ci = $n > 1 ? round(($lambdaMax - $n) / ($n - 1), 6) : 0.0;
        $ri = self::RANDOM_INDEX[$n] ?? 1.41;
        $cr = $ri > 0 ? round(max(0.0, $ci) / $ri, 6) : 0.0;

        return [
            'weights' => $weights,
            'lambda_max' => $lambdaMax,
            'ci' => $ci,
            'cr' => $cr,
            'is_consistent' => $cr <= 0.10,
        ];
    }

    /**
     * Normalize custom weights to sum to 1.0.
     *
     * @param  array<int, float>  $weights
     * @return array<int, float>
     */
    public function normalizeWeights(array $weights): array
    {
        $total = array_sum(array_map('floatval', $weights));
        if ($total <= 0) {
            $count = max(1, count($weights));

            return array_fill(0, count($weights), round(1.0 / $count, 4));
        }

        return array_map(fn ($w) => round(((float) $w) / $total, 4), $weights);
    }
}
