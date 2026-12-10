<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Destination;
use App\Models\MonitoringRecord;
use App\Models\Role;
use App\Models\SpatialFeature;
use App\Models\SpatialPlan;
use App\Models\User;
use App\Services\SpatialAnalysisService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GeoTourWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private User $analyst;

    private User $manager;

    private User $maker;

    protected function setUp(): void
    {
        parent::setUp();

        $this->analyst = User::factory()->withRole(Role::SPATIAL_ANALYST)->create();
        $this->manager = User::factory()->withRole(Role::DESTINATION_MANAGER)->create();
        $this->maker = User::factory()->withRole(Role::DECISION_MAKER)->create();
    }

    public function test_end_to_end_spatial_analysis_conservation_guardrail_dss_revision_and_monitoring(): void
    {
        // 1. Create destination & spatial features (including conservation zone)
        $this->actingAs($this->manager)->post(route('destinations.store'), [
            'code' => 'GT-E2E-01',
            'name' => 'Teluk Hijau Conservation',
            'type' => 'ecotourism',
            'status' => 'active',
            'source' => 'field_survey',
        ])->assertRedirect();

        $destination = Destination::query()->where('code', 'GT-E2E-01')->firstOrFail();

        $this->actingAs($this->analyst)->post(route('destinations.features.store', $destination), [
            'name' => 'Zona Pemanfaatan Pantai',
            'feature_type' => 'attraction_point',
            'geometry_json' => null,
            'geometry_raw' => json_encode(['type' => 'Point', 'coordinates' => [113.92, -8.56]]),
            'crs' => 'EPSG:4326',
            'source' => 'field_survey',
            'daily_capacity' => 300,
        ])->assertRedirect();

        $this->actingAs($this->analyst)->post(route('destinations.features.store', $destination), [
            'name' => 'Zona Inti Penyu',
            'feature_type' => 'conservation_zone',
            'geometry_raw' => json_encode([
                'type' => 'Polygon',
                'coordinates' => [[[113.91, -8.57], [113.93, -8.57], [113.93, -8.55], [113.91, -8.55], [113.91, -8.57]]],
            ]),
            'crs' => 'EPSG:4326',
            'source' => 'government_gis',
            'is_protected' => true,
        ])->assertRedirect();

        $attraction = SpatialFeature::query()->where('name', 'Zona Pemanfaatan Pantai')->firstOrFail();
        $conservation = SpatialFeature::query()->where('name', 'Zona Inti Penyu')->firstOrFail();

        // 2. Run spatial & AHP analysis
        $this->actingAs($this->analyst)->post(route('analysis.run'), [
            'destination_id' => $destination->id,
            'method' => 'combined_dss',
            'conservation_buffer_km' => 0.5,
            'area_per_visitor_sqm' => 25,
            'rotation_factor' => 2.0,
            'criteria' => SpatialAnalysisService::defaultCriteria(),
        ])->assertRedirect();

        $run = $destination->analysisRuns()->firstOrFail();

        // Conservation guardrail: conservation_zone must always be prohibited & protected
        $this->assertDatabaseHas('analysis_results', [
            'analysis_run_id' => $run->id,
            'feature_id' => $conservation->id,
            'classification' => 'protected',
            'restriction_status' => 'prohibited',
        ]);

        // WebGIS GeoJSON endpoint returns valid FeatureCollection
        $this->actingAs($this->manager)
            ->getJson(route('webgis.geojson', ['destination_id' => $destination->id]))
            ->assertOk()
            ->assertJsonPath('type', 'FeatureCollection')
            ->assertJsonCount(2, 'features');

        // 3. Create DSS plan & verify conservation guardrail blocks unrestricted action on protected feature
        $this->actingAs($this->manager)->post(route('plans.store'), [
            'destination_id' => $destination->id,
            'analysis_run_id' => $run->id,
            'title' => 'Rencana Zonasi Teluk Hijau',
            'summary' => 'Pembatasan akses area peneluran penyu.',
        ])->assertRedirect();

        $plan = SpatialPlan::query()->where('destination_id', $destination->id)->firstOrFail();

        $this->actingAs($this->manager)->post(route('plans.actions.store', $plan), [
            'feature_id' => $conservation->id,
            'action' => 'Bangun resort komersial',
            'priority' => 'high',
            'restriction_status' => 'unrestricted',
        ])->assertSessionHasErrors('restriction_status');

        // Valid actions: conditional on attraction + prohibited/protection on conservation
        $this->actingAs($this->manager)->post(route('plans.actions.store', $plan), [
            'feature_id' => $attraction->id,
            'action' => 'Atur kuota harian maksimal 250 pengunjung',
            'priority' => 'high',
            'restriction_status' => 'conditional',
        ])->assertRedirect();

        $this->actingAs($this->manager)->post(route('plans.actions.store', $plan), [
            'feature_id' => $conservation->id,
            'action' => 'Tetapkan zona larang bangun & patroli',
            'priority' => 'high',
            'restriction_status' => 'prohibited',
        ])->assertRedirect();

        // Submit plan v1 -> locks revision
        $this->actingAs($this->manager)->post(route('plans.submit', $plan))->assertRedirect();
        $plan->refresh();
        $this->assertSame('submitted', $plan->status);

        // Cannot add action after submitted
        $this->actingAs($this->manager)->post(route('plans.actions.store', $plan), [
            'action' => 'Tambahan ilegal setelah submit',
            'priority' => 'low',
            'restriction_status' => 'conditional',
        ])->assertSessionHasErrors('plan');

        // 4. Decision Maker returns v1 -> immutable decision recorded & v2 draft created
        $this->actingAs($this->maker)->post(route('plans.decide', $plan), [
            'outcome' => 'return',
            'remarks' => 'Tambahkan target tanggal pelaksanaan.',
        ])->assertRedirect();

        $plan->refresh();
        $this->assertSame('returned', $plan->status);

        // Second decision on same revision v1 is rejected (immutable)
        $this->actingAs($this->maker)->post(route('plans.decide', $plan), [
            'outcome' => 'approve',
        ])->assertSessionHasErrors('plan');

        $v2 = SpatialPlan::query()->where('parent_plan_id', $plan->id)->firstOrFail();
        $this->assertSame(2, $v2->version);
        $this->assertSame('draft', $v2->status);
        $this->assertCount(2, $v2->actions);

        // Resubmit v2 and approve
        $this->actingAs($this->manager)->post(route('plans.submit', $v2))->assertRedirect();
        $this->actingAs($this->maker)->post(route('plans.decide', $v2), [
            'outcome' => 'approve',
            'remarks' => 'Revisi lengkap dan patuh konservasi.',
        ])->assertRedirect();

        $v2->refresh();
        $this->assertSame('approved', $v2->status);
        $this->assertNotNull($v2->approved_at);

        // 5. Monitoring threshold evaluation & audit trail verification
        $this->actingAs($this->manager)->post(route('monitoring.store'), [
            'destination_id' => $destination->id,
            'spatial_plan_id' => $v2->id,
            'indicator' => 'Kepadatan Pengunjung Harian',
            'value' => 320,
            'threshold' => 300,
            'unit' => 'orang/hari',
            'observed_at' => now()->format('Y-m-d H:i:s'),
        ])->assertRedirect();

        $this->assertDatabaseHas('monitoring_records', [
            'destination_id' => $destination->id,
            'spatial_plan_id' => $v2->id,
            'status' => 'exceeded',
        ]);

        // 6. Export CSV report & verify audit log exists
        $this->actingAs($this->maker)
            ->get(route('reports.export', ['dataset' => 'plans']))
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');

        $this->assertGreaterThan(0, AuditLog::query()->count());
        $this->assertTrue(MonitoringRecord::query()->where('status', 'exceeded')->exists());
    }
}
