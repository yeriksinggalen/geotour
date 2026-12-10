<?php

namespace Database\Seeders;

use App\Models\Destination;
use App\Models\DestinationCamera;
use App\Models\Role;
use App\Models\Setting;
use App\Models\SpatialFeature;
use App\Models\SpatialPlan;
use App\Models\User;
use App\Models\VisitObservation;
use App\Services\AuditLogger;
use App\Services\DssPlanService;
use App\Services\MonitoringService;
use App\Services\SpatialAnalysisService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            Role::ADMINISTRATOR => ['Administrator', 'Mengelola pengguna, peran, data master, dan konfigurasi sistem'],
            Role::SPATIAL_ANALYST => ['Spatial Analyst', 'Mengelola data spasial, menjalankan analisis AHP & daya dukung, serta peta tematik'],
            Role::DESTINATION_MANAGER => ['Destination Manager', 'Mengelola inventaris destinasi, menyusun rencana tata ruang, dan pemantauan'],
            Role::DECISION_MAKER => ['Decision Maker', 'Meninjau rekomendasi spasial dan menetapkan persetujuan rencana'],
        ];

        $roleModels = [];
        foreach ($roles as $name => [$display, $desc]) {
            $roleModels[$name] = Role::query()->updateOrCreate(
                ['name' => $name],
                ['display_name' => $display, 'description' => $desc]
            );
        }

        $admin = User::query()->updateOrCreate(
            ['email' => 'admin@geotour.test'],
            [
                'role_id' => $roleModels[Role::ADMINISTRATOR]->id,
                'name' => 'Raka Pratama (Admin)',
                'password' => Hash::make('password'),
                'is_active' => true,
            ]
        );

        $analyst = User::query()->updateOrCreate(
            ['email' => 'analyst@geotour.test'],
            [
                'role_id' => $roleModels[Role::SPATIAL_ANALYST]->id,
                'name' => 'Sinta Wulandari (Spatial Analyst)',
                'password' => Hash::make('password'),
                'is_active' => true,
            ]
        );

        $manager = User::query()->updateOrCreate(
            ['email' => 'manager@geotour.test'],
            [
                'role_id' => $roleModels[Role::DESTINATION_MANAGER]->id,
                'name' => 'Bima Sakti (Destination Manager)',
                'password' => Hash::make('password'),
                'is_active' => true,
            ]
        );

        $maker = User::query()->updateOrCreate(
            ['email' => 'maker@geotour.test'],
            [
                'role_id' => $roleModels[Role::DECISION_MAKER]->id,
                'name' => 'Dewi Kartika (Decision Maker)',
                'password' => Hash::make('password'),
                'is_active' => true,
            ]
        );

        Setting::query()->updateOrCreate(
            ['key' => 'ahp_default_criteria'],
            [
                'value_json' => SpatialAnalysisService::defaultCriteria(),
                'updated_by' => $admin->id,
            ]
        );

        Setting::query()->updateOrCreate(
            ['key' => 'carrying_capacity_defaults'],
            [
                'value_json' => [
                    'area_per_visitor_sqm' => 25,
                    'rotation_factor' => 2.0,
                    'conservation_buffer_km' => 0.5,
                    'warning_ratio' => 0.85,
                ],
                'updated_by' => $admin->id,
            ]
        );

        Setting::query()->updateOrCreate(
            ['key' => 'map_default_center'],
            [
                'value_json' => [
                    'lat' => -2.5,
                    'lng' => 118.0,
                    'zoom' => 5,
                ],
                'updated_by' => $admin->id,
            ]
        );

        if (Destination::query()->exists()) {
            return;
        }

        $analysisService = app(SpatialAnalysisService::class);
        $dssService = app(DssPlanService::class);
        $monitoringService = app(MonitoringService::class);
        $auditLogger = app(AuditLogger::class);

        $auditLogger->log($admin, 'settings.updated', 'setting', null, ['keys' => ['ahp_default_criteria', 'carrying_capacity_defaults', 'map_default_center']]);
        $auditLogger->log($manager, 'auth.login', 'user', $manager->id, ['role' => Role::DESTINATION_MANAGER]);
        $auditLogger->log(null, 'auth.login_failed', 'user', null, ['email' => 'probe@external.test', 'reason' => 'invalid_credentials']);

        $catalog = $this->destinationCatalog();
        $methods = ['ahp_weighted_overlay', 'combined_dss', 'carrying_capacity', 'accessibility_buffer'];
        $indicators = [
            ['Kepadatan Pengunjung Harian', 'orang/hari', 500],
            ['Indeks Kekeruhan Perairan', 'NTU', 25],
            ['Erosi Jalur Wisata', 'cm/bulan', 8],
            ['Volume Sampah Terkumpul', 'kg/hari', 250],
            ['Indeks Tutupan Vegetasi Alami', '%', 85],
            ['Kebisingan Zona Inti', 'dBA', 55],
        ];

        foreach ($catalog as $idx => $item) {
            [$code, $name, $type, $status, $source, $isSim, $cover, $lng, $lat, $capacity, $avgVisitors, $hasConservation, $desc] = $item;

            $dest = Destination::query()->create([
                'code' => $code,
                'name' => $name,
                'type' => $type,
                'description' => $desc,
                'cover_image' => $cover,
                'status' => $status,
                'source' => $source,
                'is_simulation' => $isSim,
                'created_by' => ($idx % 3 === 0) ? $analyst->id : $manager->id,
            ]);

            $crs = $isSim ? 'LOCAL:SIMULATION' : 'EPSG:4326';

            // 1. Boundary polygon
            SpatialFeature::query()->create([
                'destination_id' => $dest->id,
                'name' => "Zona Pemanfaatan {$name}",
                'feature_type' => 'boundary',
                'geometry_json' => [
                    'type' => 'Polygon',
                    'coordinates' => [[
                        [$lng - 0.012, $lat - 0.010],
                        [$lng + 0.012, $lat - 0.010],
                        [$lng + 0.012, $lat + 0.010],
                        [$lng - 0.012, $lat + 0.010],
                        [$lng - 0.012, $lat - 0.010],
                    ]],
                ],
                'attributes_json' => [
                    'daily_capacity' => (int) round($capacity * 1.6),
                    'attraction_rating' => 6.8 + (($idx % 5) * 0.4),
                    'infrastructure_rating' => 6.2 + (($idx % 4) * 0.5),
                ],
                'source' => $source,
                'crs' => $crs,
                'validation_status' => 'valid',
            ]);

            // 2. Main attraction point
            $attraction = SpatialFeature::query()->create([
                'destination_id' => $dest->id,
                'name' => "Titik Utama {$name}",
                'feature_type' => 'attraction_point',
                'geometry_json' => ['type' => 'Point', 'coordinates' => [$lng, $lat]],
                'attributes_json' => [
                    'daily_capacity' => $capacity,
                    'attraction_rating' => min(9.0, 6.5 + (($idx % 6) * 0.45)),
                    'infrastructure_rating' => 6.0 + (($idx % 5) * 0.5),
                ],
                'source' => $source,
                'crs' => $crs,
                'validation_status' => 'valid',
            ]);

            // 3. Access road
            SpatialFeature::query()->create([
                'destination_id' => $dest->id,
                'name' => "Koridor Akses {$name}",
                'feature_type' => 'access_road',
                'geometry_json' => [
                    'type' => 'LineString',
                    'coordinates' => [
                        [$lng - 0.018, $lat - 0.014],
                        [$lng - 0.008, $lat - 0.005],
                        [$lng - 0.001, $lat - 0.001],
                    ],
                ],
                'attributes_json' => [
                    'daily_capacity' => (int) round($capacity * 2.1),
                    'infrastructure_rating' => 7.0 + (($idx % 4) * 0.5),
                ],
                'source' => $source,
                'crs' => $crs,
                'validation_status' => 'valid',
            ]);

            // 4. Facility (present on all 50 destinations for complete GIS layers)
            SpatialFeature::query()->create([
                'destination_id' => $dest->id,
                'name' => "Pusat Informasi & Layanan {$code}",
                'feature_type' => 'facility',
                'geometry_json' => ['type' => 'Point', 'coordinates' => [$lng - 0.004, $lat - 0.003]],
                'attributes_json' => [
                    'daily_capacity' => (int) round($capacity * 0.9),
                    'infrastructure_rating' => 7.5,
                ],
                'source' => $source,
                'crs' => $crs,
                'validation_status' => 'valid',
            ]);

            // 5. Conservation or Buffer Zone (present on all 50 destinations)
            $isBuffer = ! $hasConservation || ($idx % 5 === 4);
            $conservation = SpatialFeature::query()->create([
                'destination_id' => $dest->id,
                'name' => ($isBuffer ? 'Zona Penyangga ' : 'Zona Inti Konservasi ').$name,
                'feature_type' => $isBuffer ? 'buffer_zone' : 'conservation_zone',
                'geometry_json' => [
                    'type' => 'Polygon',
                    'coordinates' => [[
                        [$lng + 0.006, $lat - 0.008],
                        [$lng + 0.018, $lat - 0.008],
                        [$lng + 0.018, $lat + 0.006],
                        [$lng + 0.006, $lat + 0.006],
                        [$lng + 0.006, $lat - 0.008],
                    ]],
                ],
                'attributes_json' => [
                    'is_protected' => true,
                    'restriction_status' => $isBuffer ? 'conditional' : 'prohibited',
                    'daily_capacity' => max(30, (int) round($capacity * 0.15)),
                ],
                'source' => 'government_gis',
                'crs' => $crs,
                'validation_status' => 'valid',
            ]);

            // Visit observations (10 varied points across the last 30 days with realistic peaks & dips)
            $periods = ['daily', 'daily', 'daily', 'weekly', 'daily', 'monthly', 'daily', 'weekly', 'daily', 'seasonal'];
            $dayOffsets = [29, 26, 23, 20, 17, 14, 11, 8, 4, 0];
            for ($v = 0; $v < count($dayOffsets); $v++) {
                $offset = max(0, min(29, $dayOffsets[$v] + (($idx + $v) % 3) - 1));
                $obsDate = now()->subDays($offset);
                $isWeekend = in_array($obsDate->dayOfWeekIso, [6, 7], true);
                $wave = 0.72 + (0.28 * sin(($offset * 0.42) + ($idx * 0.35))) + ($isWeekend ? 0.24 : 0.0);
                $variance = max(0.45, round($wave, 3));

                VisitObservation::query()->create([
                    'destination_id' => $dest->id,
                    'observed_at' => $obsDate->toDateString(),
                    'visitor_count' => (int) round($avgVisitors * $variance),
                    'period_type' => $periods[$v],
                    'source' => $isSim ? 'simulation' : (($v % 2 === 0) ? 'gate_ticketing' : 'sensor_counter'),
                    'recorded_by' => ($v % 2 === 0) ? $manager->id : $analyst->id,
                ]);
            }

            // Run Spatial & AHP Analysis on ALL 50 destinations
            $run = $analysisService->runAnalysis($dest, $analyst, [
                'method' => $methods[$idx % count($methods)],
                'conservation_buffer_km' => 0.4 + (($idx % 4) * 0.15),
            ]);

            // Create Spatial Plans & Actions on ALL 50 destinations
            $plan = SpatialPlan::query()->create([
                'destination_id' => $dest->id,
                'analysis_run_id' => $run->id,
                'created_by' => $manager->id,
                'title' => "Rencana Tata Ruang & Kuota {$name}",
                'version' => 1,
                'status' => 'draft',
                'summary' => "Pengaturan zonasi kunjungan dan mitigasi beban ruang berbasis hasil analisis #{$run->id}.",
            ]);

            $dssService->addAction($plan, [
                'feature_id' => $attraction->id,
                'action' => "Terapkan kuota reservasi maksimal {$capacity} pengunjung/hari pada {$attraction->name}",
                'priority' => $avgVisitors > $capacity ? 'high' : 'medium',
                'restriction_status' => 'conditional',
                'target_date' => now()->addDays(30 + ($idx % 45))->toDateString(),
                'rationale' => 'Menjaga rasio beban kunjungan tetap berada di bawah kapasitas efektif.',
            ], $manager);

            $dssService->addAction($plan, [
                'feature_id' => $conservation->id,
                'action' => "Pengawasan batas dan perlindungan ekosistem pada {$conservation->name}",
                'priority' => 'high',
                'restriction_status' => $isBuffer ? 'conditional' : 'prohibited',
                'target_date' => now()->addDays(21)->toDateString(),
                'rationale' => 'Mandat perlindungan zona konservasi tidak dapat digantikan oleh skor kesesuaian.',
            ], $manager);

            // Distribute plan lifecycle across all 50 destinations:
            // 0..21 approved (22), 22..33 submitted (12), 34..41 returned+v2 (8), 42..45 rejected (4), 46..49 draft (4)
            if ($idx < 46) {
                $dssService->submitPlan($plan, $manager);
            }

            if ($idx < 22) {
                $dssService->recordDecision($plan, $maker, 'approve', 'Disetujui sesuai parameter daya dukung dan perlindungan zona inti.');
            } elseif ($idx >= 34 && $idx < 42) {
                $dssService->recordDecision($plan, $maker, 'return', 'Lengkapi jadwal mitigasi puncak kunjungan sebelum finalisasi.');
            } elseif ($idx >= 42 && $idx < 46) {
                $dssService->recordDecision($plan, $maker, 'reject', 'Ditolak sementara menunggu pembaruan data batas kawasan.');
            }

            // Monitoring records (2 per destination = 100 varied records across normal, warning, exceeded)
            for ($m = 0; $m < 2; $m++) {
                $ind = $indicators[($idx + ($m * 2)) % count($indicators)];
                $threshold = $ind[0] === 'Kepadatan Pengunjung Harian' ? $capacity : $ind[2];
                $ratioTarget = match (($idx + $m) % 5) {
                    0 => 1.14, // exceeded
                    1 => 0.90, // warning
                    2 => 0.65, // normal
                    3 => 1.06, // exceeded
                    default => 0.52, // normal
                };
                $observedVal = round($threshold * $ratioTarget, 1);

                $dayAgo = ($idx * 3 + ($m * 11)) % 29;
                $hourAgo = ($idx + $m) % 18;
                $monitoringService->record($dest, (($idx + $m) % 2 === 0) ? $manager : $analyst, [
                    'spatial_plan_id' => $plan->id,
                    'indicator' => $ind[0],
                    'value' => $observedVal,
                    'unit' => $ind[1],
                    'threshold' => $threshold,
                    'observed_at' => now()->subDays($dayAgo)->subHours($hourAgo),
                    'evidence_ref' => "MON-{$code}-".($m + 1),
                    'notes' => $ratioTarget >= 1.0
                        ? 'Nilai observasi melampaui ambang batas; direkomendasikan evaluasi ulang kapasitas.'
                        : 'Pemantauan berkala indikator destinasi dalam kondisi terkendali.',
                ]);
            }
        }

        $this->seedCctvCameras();
    }

    private function seedCctvCameras(): void
    {
        // Verified active 24/7 live video streams (YouTube Live embeds with channel_id + Diskominfo HLS .m3u8 streams)
        $cameras = [
            ['GT-BRM-04', 'Gunung Bromo Live (Badan Geologi PVMBG)', 'youtube_embed', 'BROMO-BG', 'UC1btI5t8Ad6dkEjULQvZj5A', 'https://www.youtube.com/watch?v=UAftAOHzoZA', true],
            ['GT-BRM-04', 'Gunung Semeru Live (Badan Geologi PVMBG)', 'youtube_embed', 'SEMERU-BG', 'UC1btI5t8Ad6dkEjULQvZj5A', 'https://www.youtube.com/watch?v=PUN9KM_B0aQ', false],
            ['GT-MRP-23', 'CCTV Bunker Kaliurang (BPBD Sleman)', 'youtube_embed', 'SLM-KALIURANG', 'UCVrmqL-y5rFlB9mOecZZgxA', 'https://www.youtube.com/watch?v=9l_9N8j2edw', true],
            ['GT-MRP-23', 'Gunung Merapi Live (Badan Geologi PVMBG)', 'youtube_embed', 'MERAPI-BG', 'UC1btI5t8Ad6dkEjULQvZj5A', 'https://www.youtube.com/watch?v=QDAXZ9hTzVA', false],
            ['GT-MRP-23', 'CCTV Bukit Turgo Merapi (BPBD Sleman)', 'youtube_embed', 'SLM-TURGO', 'UCVrmqL-y5rFlB9mOecZZgxA', 'https://www.youtube.com/watch?v=shzZ8LJ2RTU', false],
            ['GT-MRP-23', 'Live Merapi Multi-Sisi (Induk Frekom_86)', 'youtube_embed', 'FREKOM-86', 'UCUQnHReiTd5_HLXJLOiUObw', 'https://www.youtube.com/watch?v=8X7gHBhD1Tw', false],
            ['GT-TKP-19', 'Tangkuban Parahu Live (Badan Geologi PVMBG)', 'youtube_embed', 'TKP-BG', 'UC1btI5t8Ad6dkEjULQvZj5A', 'https://www.youtube.com/watch?v=q_E26GQoZ6U', true],
            ['GT-TKP-19', 'Koridor Lembang SP3 Ledeng (Dishub Bandung HLS)', 'hls_stream', 'BDG-LEDENG', null, 'https://pelindung.bandung.go.id:3443/video/DAHUA/poled.m3u8', false],
            ['GT-TKP-19', 'Koridor Braga Heritage (Diskominfo Bandung HLS)', 'hls_stream', 'BDG-BRAGA', null, 'https://pelindung.bandung.go.id:3443/video/HIKSVISION/braga.m3u8', false],
            ['GT-CWD-18', 'Koridor Kopo-Ciwidey (Diskominfo Bandung HLS)', 'hls_stream', 'BDG-KOPO', null, 'https://pelindung.bandung.go.id:3443/video/HIKSVISION/Koposebrangmikomall.m3u8', true],
            ['GT-GKD-24', 'CCTV Pantai Sadeng Gunungkidul (JITV Pemda DIY)', 'youtube_embed', 'DIY-SADENG', 'UCrWSGmkE4HciRa7VmSdnxZQ', 'https://www.youtube.com/watch?v=stAbnKENiFE', true],
            ['GT-PRB-05', 'CCTV Plaza Malioboro 24/7 (JITV Pemda DIY)', 'youtube_embed', 'DIY-MALIOBORO', 'UCrWSGmkE4HciRa7VmSdnxZQ', 'https://www.youtube.com/watch?v=fKyV0v9b7-g', false],
            ['GT-PRB-05', 'CCTV Titik Nol KM Yogyakarta (JITV Pemda DIY)', 'youtube_embed', 'DIY-NOLKM', 'UCrWSGmkE4HciRa7VmSdnxZQ', 'https://www.youtube.com/watch?v=IDH4z0eIUco', false],
            ['GT-KRK-14', 'Anak Krakatau Live (Badan Geologi PVMBG)', 'youtube_embed', 'KRA-BG', 'UC1btI5t8Ad6dkEjULQvZj5A', 'https://www.youtube.com/watch?v=wOzauKgA87E', false],
            ['GT-TSW-25', 'Semeru Lumajang Live Cam B 4K (afarTV)', 'youtube_embed', 'SMR-4K', 'UCaG0IHN1RMOZ4-U3wDXAkwA', 'https://www.youtube.com/watch?v=XfJhlj2kx8o', false],
            ['GT-BRD-06', 'Koridor Borobudur Palbapang (Dishub Kab. Magelang)', 'youtube_embed', 'MGL-PALBAPANG', 'UCs0qha28uWUM3qQGw4V5-vg', 'https://www.youtube.com/watch?v=EQy4vbcV-rA', false],
            ['GT-BRD-06', 'Koridor Magelang Gulon (ATCS Kab. Magelang)', 'youtube_embed', 'MGL-GULON', 'UCCYRwYO_XVeDgWfZCRvm8Bg', 'https://www.youtube.com/watch?v=4V4wP7phOrM', false],
            ['GT-KNT-30', 'Kaldera Gunung Batur Kintamani Live (Arkaluna Bali)', 'youtube_embed', 'BALI-KINTAMANI', 'UCA1Vu6JMj3Qbi95jozQh8rQ', 'https://www.youtube.com/watch?v=onXhMdHEx54', true],
            ['GT-NSP-29', 'Selat Bali & Bukit Jimbaran 4K Live (Bali Webcam)', 'youtube_embed', 'BALI-SOUTH', 'UCjc3XanPPTV1Ar1ec6ElXTg', 'https://www.youtube.com/watch?v=L1duJDAqbJY', false],
        ];

        $destMap = Destination::query()->pluck('id', 'code');
        foreach ($cameras as [$code, $camName, $provider, $sourceCode, $channelId, $streamUrl, $featured]) {
            $destId = $destMap[$code] ?? null;
            if (! $destId) {
                continue;
            }

            DestinationCamera::query()->create([
                'destination_id' => $destId,
                'name' => $camName,
                'provider' => $provider,
                'source_code' => $sourceCode,
                'channel_id' => $channelId,
                'camera_index' => 0,
                'stream_url' => $streamUrl,
                'is_active' => true,
                'is_featured' => $featured,
            ]);
        }
    }

    /**
     * 50 varied Indonesian destinations spanning 6 types, real coordinates, and 5 simulation scenarios.
     *
     * @return array<int, array<int, mixed>>
     */
    private function destinationCatalog(): array
    {
        return [
            ['GT-IJN-01', 'Kawasan Geowisata Kawah Ijen', 'natural', 'active', 'government_gis', false, 'images/destinations/gt-ijn-01.jpg', 114.2422, -8.0587, 550, 740, true, 'Destinasi vulkanik unggulan dengan fenomena api biru dan danau asam kawah.'],
            ['GT-MNG-02', 'Ekowisata Mangrove Wonorejo', 'ecotourism', 'active', 'field_survey', false, 'images/destinations/gt-mng-02.jpg', 112.8235, -7.3095, 500, 390, true, 'Koridor pesisir mangrove dengan jalur tracking kayu dan zona inti habitat burung.'],
            ['GT-SIM-03', 'Simulasi Zona Karst Nusantara', 'marine', 'active', 'simulation', true, 'images/dest-karst.jpg', 113.0500, -8.3200, 300, 210, true, 'Skenario simulasi perencanaan spasial gugusan pulau karst bahari.'],
            ['GT-BRM-04', 'Taman Nasional Bromo Tengger Semeru', 'natural', 'active', 'government_gis', false, 'images/destinations/gt-brm-04.jpg', 112.9530, -7.9425, 950, 1180, true, 'Kaldera vulkanik aktif dengan titik pandang matahari terbit dan lautan pasir.'],
            ['GT-PRB-05', 'Kompleks Candi Prambanan', 'cultural', 'active', 'government_gis', false, 'images/destinations/gt-prb-05.jpg', 110.4915, -7.7520, 1200, 980, true, 'Situs budaya Hindu abad ke-9 dengan tata ruang zona inti dan zona penyangga.'],
            ['GT-BRD-06', 'Kawasan Candi Borobudur', 'heritage', 'active', 'government_gis', false, 'images/destinations/gt-brd-06.jpg', 110.2038, -7.6079, 1200, 1340, true, 'Monumen warisan dunia dengan pembatasan kuota naik struktur candi.'],
            ['GT-JTL-07', 'Agrowisata Subak Jatiluwih', 'agrotourism', 'active', 'field_survey', false, 'images/destinations/gt-jtl-07.jpg', 115.1310, -8.3688, 650, 510, true, 'Lanskap terasering padi irigasi tradisional Subak yang dilindungi.'],
            ['GT-WYG-08', 'Gugusan Karst Wayag Raja Ampat', 'marine', 'active', 'satellite', false, 'images/destinations/gt-wyg-08.jpg', 130.0365, 0.1750, 220, 175, true, 'Laguna karst tropis dengan terumbu karang bernilai konservasi tinggi.'],
            ['GT-TOB-09', 'Geopark Kaldera Danau Toba', 'natural', 'active', 'government_gis', false, 'images/destinations/gt-tob-09.jpg', 98.8310, 2.6150, 1100, 820, true, 'Kaldera tekto-vulkanik terbesar di Indonesia dengan desa budaya Batak.'],
            ['GT-KMD-10', 'Pulau Padar Taman Nasional Komodo', 'marine', 'active', 'government_gis', false, 'images/destinations/gt-kmd-10.jpg', 119.5830, -8.6470, 450, 560, true, 'Lanskap perbukitan savana dan tiga teluk ikonik di koridor konservasi Komodo.'],
            ['GT-SBG-11', 'Cagar Bahari Pulau Rubiah Sabang', 'marine', 'active', 'field_survey', false, 'images/destinations/gt-sbg-11.jpg', 95.2580, 5.8825, 320, 240, true, 'Taman laut ujung barat Nusantara dengan taman karang dangkal.'],
            ['GT-SNK-12', 'Lembah Ngarai Sianok Bukittinggi', 'natural', 'active', 'field_survey', false, 'images/destinations/gt-snk-12.jpg', 100.3620, -0.3080, 700, 490, false, 'Ngarai curam tektonik dengan jalur wisata alam dan panorama tebing.'],
            ['GT-BLT-13', 'Geosite Tanjung Kelayang Belitung', 'marine', 'active', 'government_gis', false, 'images/destinations/gt-blt-13.jpg', 107.6690, -2.5560, 600, 430, true, 'Formasi batuan granit raksasa pesisir dan wisata island hopping.'],
            ['GT-KRK-14', 'Cagar Alam Krakatau & Sebesi', 'natural', 'restricted', 'satellite', false, 'images/destinations/gt-krk-14.jpg', 105.4230, -6.1020, 180, 110, true, 'Kawasan vulkanik laut dengan pembatasan radius bahaya erupsi.'],
            ['GT-UJK-15', 'Ekowisata Taman Nasional Ujung Kulon', 'ecotourism', 'restricted', 'government_gis', false, 'images/destinations/gt-ujk-15.jpg', 105.3350, -6.7740, 200, 140, true, 'Habitat terlindungi badak jawa dengan akses wisata minat khusus terbatas.'],
            ['GT-KTS-16', 'Kota Tua & Pelabuhan Sunda Kelapa', 'heritage', 'active', 'government_gis', false, 'images/destinations/gt-kts-16.jpg', 106.8133, -6.1352, 1500, 1120, false, 'Koridor bangunan kolonial bersejarah dan museum maritim Jakarta.'],
            ['GT-SRP-17', 'Taman Nasional Laut Kepulauan Seribu', 'marine', 'active', 'field_survey', false, 'images/destinations/gt-srp-17.jpg', 106.5780, -5.6540, 650, 580, true, 'Gugus pulau karang dan rehabilitasi mangrove pesisir utara Jawa.'],
            ['GT-CWD-18', 'Agrowisata Perkebunan Teh Ciwidey', 'agrotourism', 'active', 'field_survey', false, 'images/destinations/gt-cwd-18.jpg', 107.4020, -7.1470, 900, 760, false, 'Hamparan perkebunan teh dataran tinggi dan wisata edukasi panen.'],
            ['GT-TKP-19', 'Kawah Ratu Tangkuban Parahu', 'natural', 'active', 'government_gis', false, 'images/destinations/gt-tkp-19.jpg', 107.6098, -6.7596, 850, 920, true, 'Kawah gunung api mudah diakses dengan pemantauan gas belerang aktif.'],
            ['GT-PGN-20', 'Cagar Alam & Pantai Pangandaran', 'ecotourism', 'active', 'field_survey', false, 'images/destinations/gt-pgn-20.jpg', 108.6560, -7.7050, 800, 640, true, 'Semenanjung cagar alam pesisir dengan jalur hutan pantai dan goa.'],
            ['GT-DNG-21', 'Dataran Tinggi Dieng & Telaga Warna', 'cultural', 'active', 'government_gis', false, 'images/destinations/gt-dng-21.jpg', 109.9140, -7.2060, 750, 830, true, 'Kompleks candi kuno dataran tinggi dan telaga vulkanik.'],
            ['GT-KRM-22', 'Taman Nasional Karimunjawa', 'marine', 'active', 'satellite', false, 'images/destinations/gt-krm-22.jpg', 110.4400, -5.8500, 480, 420, true, 'Kepulauan konservasi terumbu karang dan mangrove pesisir utara Jawa.'],
            ['GT-MRP-23', 'Ekowisata Lereng Merapi Kaliurang', 'natural', 'active', 'field_survey', false, 'images/destinations/gt-mrp-23.jpg', 110.4270, -7.5960, 700, 530, true, 'Koridor wisata alam lereng gunung berapi dengan zona rawan bencana.'],
            ['GT-GKD-24', 'Geopark Karst Gunung Sewu', 'natural', 'active', 'government_gis', false, 'images/destinations/gt-gkd-24.jpg', 110.6300, -8.1200, 620, 480, true, 'Bentang alam karst batu gamping dengan goa vertikal dan pantai selatan.'],
            ['GT-TSW-25', 'Air Terjun Tumpak Sewu Lumajang', 'natural', 'active', 'field_survey', false, 'images/destinations/gt-tsw-25.jpg', 112.9175, -8.2300, 500, 540, true, 'Air terjun bertingkat berbentuk tirai dengan akses jalur tebing curam.'],
            ['GT-BLR-26', 'Savana Bekol Taman Nasional Baluran', 'ecotourism', 'active', 'government_gis', false, 'images/destinations/gt-blr-26.jpg', 114.3870, -7.8350, 550, 410, true, 'Ekosistem savana kering dan mangrove pesisir ujung timur Jawa.'],
            ['GT-ALP-27', 'Hutan Konservasi Alas Purwo', 'ecotourism', 'restricted', 'government_gis', false, 'images/destinations/gt-alp-27.jpg', 114.4320, -8.6650, 320, 210, true, 'Kawasan hutan dataran rendah, padang penggembalaan, dan pantai penyu.'],
            ['GT-MNJ-28', 'Zona Selam Pulau Menjangan Bali Barat', 'marine', 'active', 'field_survey', false, 'images/destinations/gt-mnj-28.jpg', 114.5130, -8.0980, 260, 235, true, 'Dinding terumbu karang terlindungi di Taman Nasional Bali Barat.'],
            ['GT-NSP-29', 'Pesisir & Tebing Nusa Penida', 'marine', 'active', 'satellite', false, 'images/destinations/gt-nsp-29.jpg', 115.5444, -8.7278, 800, 960, true, 'Pulau karst lepas pantai dengan lonjakan kunjungan titik pandang tebing.'],
            ['GT-KNT-30', 'Kaldera Batur Kintamani', 'natural', 'active', 'government_gis', false, 'images/destinations/gt-knt-30.jpg', 115.3750, -8.2420, 950, 780, false, 'Danau kaldera dan jalur pendakian gunung api aktif di Bali utara.'],
            ['GT-RNJ-31', 'Geopark Rinjani & Segara Anak', 'natural', 'active', 'government_gis', false, 'images/destinations/gt-rnj-31.jpg', 116.4570, -8.4110, 420, 390, true, 'Jalur pendakian alpine dan danau kawah dengan kuota harian pendaki.'],
            ['GT-GLI-32', 'Taman Wisata Perairan Gili Matra', 'marine', 'active', 'field_survey', false, 'images/destinations/gt-gli-32.jpg', 116.0400, -8.3500, 700, 790, true, 'Tiga pulau kecil bebas kendaraan bermotor dengan zona terumbu karang.'],
            ['GT-KLM-33', 'Danau Tiga Warna Kelimutu', 'natural', 'active', 'government_gis', false, 'images/destinations/gt-klm-33.jpg', 121.8140, -8.7650, 450, 340, true, 'Tiga danau kawah vulkanik berbeda warna di Taman Nasional Kelimutu.'],
            ['GT-LBJ-34', 'Koridor Pesisir Labuan Bajo', 'marine', 'active', 'field_survey', false, 'images/destinations/gt-lbj-34.jpg', 119.8870, -8.4960, 900, 740, false, 'Gerbang maritim wisata bahari Flores dan dermaga wisata terpadu.'],
            ['GT-TJP-35', 'Ekowisata Sungai Sekonyer Tanjung Puting', 'ecotourism', 'restricted', 'government_gis', false, 'images/destinations/gt-tjp-35.jpg', 111.9160, -2.8640, 240, 195, true, 'Koridor sungai rawa gambut habitat orangutan Kalimantan Tengah.'],
            ['GT-DRW-36', 'Kepulauan Konservasi Derawan', 'marine', 'active', 'satellite', false, 'images/destinations/gt-drw-36.jpg', 118.2430, 2.2830, 380, 310, true, 'Atol pesisir Kalimantan Timur dengan danau ubur-ubur dan habitat penyu.'],
            ['GT-SNT-37', 'Danau Sentarum Kapuas Hulu', 'ecotourism', 'draft', 'satellite', false, 'images/destinations/gt-snt-37.jpg', 112.1100, 0.8550, 260, 120, true, 'Lahan basah musiman rawa air tawar di pedalaman Kalimantan Barat.'],
            ['GT-BNK-38', 'Taman Nasional Laut Bunaken', 'marine', 'active', 'government_gis', false, 'images/destinations/gt-bnk-38.jpg', 124.7560, 1.6220, 420, 360, true, 'Terumbu karang dinding vertikal dan mangrove pesisir Sulawesi Utara.'],
            ['GT-WKT-39', 'Taman Nasional Kepulauan Wakatobi', 'marine', 'active', 'government_gis', false, 'images/destinations/gt-wkt-39.jpg', 123.5950, -5.3180, 400, 290, true, 'Segitiga karang dunia dengan zona pemanfaatan tradisional dan inti.'],
            ['GT-TRJ-40', 'Desa Adat Kete Kesu Tana Toraja', 'cultural', 'active', 'field_survey', false, 'images/destinations/gt-trj-40.jpg', 119.9080, -2.9960, 550, 420, false, 'Kawasan permukiman Tongkonan dan situs pemakaman tebing batu budaya.'],
            ['GT-BTM-41', 'Karst & Air Terjun Bantimurung', 'natural', 'active', 'field_survey', false, 'images/destinations/gt-btm-41.jpg', 119.6830, -5.0160, 750, 610, true, 'Menara karst Maros-Pangkep dan habitat kupu-kupu endemik Sulawesi.'],
            ['GT-RTM-42', 'Benteng Fort Rotterdam Makassar', 'heritage', 'active', 'government_gis', false, 'images/destinations/gt-rtm-42.jpg', 119.4050, -5.1340, 800, 590, false, 'Benteng maritim abad ke-17 pusat sejarah dan museum budaya Sulawesi Selatan.'],
            ['GT-MRT-43', 'Pesisir Sejarah Pulau Morotai', 'heritage', 'draft', 'field_survey', false, 'images/destinations/gt-mrt-43.jpg', 128.3160, 2.0550, 350, 140, false, 'Pulau bersejarah Perang Dunia II dengan terumbu karang dan situs peninggalan.'],
            ['GT-BND-44', 'Benteng Belgica & Kepulauan Banda', 'heritage', 'active', 'government_gis', false, 'images/destinations/gt-bnd-44.jpg', 129.9010, -4.5250, 320, 240, true, 'Pusat sejarah jalur rempah Nusantara dengan benteng kolonial dan gunung api.'],
            ['GT-ORA-45', 'Teluk Sawai & Pantai Ora Seram', 'ecotourism', 'active', 'field_survey', false, 'images/destinations/gt-ora-45.jpg', 129.1700, -2.9660, 260, 205, true, 'Teluk pesisir dengan tebing karst dan air jernih di Pulau Seram.'],
            ['GT-CDM-46', 'Teluk Cenderawasih Nabire', 'marine', 'restricted', 'satellite', false, 'images/destinations/gt-cdm-46.jpg', 135.4200, -3.1500, 220, 165, true, 'Habitat hiu paus perairan tenang dengan aturan interaksi ketat.'],
            ['GT-BLM-47', 'Lembah Baliem Wamena', 'cultural', 'draft', 'field_survey', false, 'images/destinations/gt-blm-47.jpg', 138.9500, -4.0830, 300, 130, false, 'Lembah pegunungan tengah Papua dengan agrokultur dan festival budaya.'],
            ['GT-MSL-48', 'Laguna Karst Misool Selatan', 'marine', 'active', 'satellite', false, 'images/destinations/gt-msl-48.jpg', 130.4050, -2.0120, 200, 155, true, 'Kawasan konservasi laut dengan gugusan karst dan situs cap tangan prasejarah.'],
            ['GT-SIM-49', 'Simulasi Koridor Agro-Ekowisata Jawa', 'agrotourism', 'draft', 'simulation', true, 'images/dest-agro.jpg', 111.5200, -7.6500, 450, 310, true, 'Model simulasi keterpaduan jalur kebun edukasi dan zona penyangga DAS.'],
            ['GT-SIM-50', 'Simulasi Sabuk Hijau Pesisir Timur', 'ecotourism', 'inactive', 'simulation', true, 'images/dest-mangrove.jpg', 112.9800, -7.4500, 380, 190, true, 'Dataset simulasi pemulihan sabuk hijau mangrove dan jalur wisata kayu.'],
        ];
    }
}
