<?php

namespace Tests\Feature;

use App\Models\Destination;
use App\Models\Role;
use App\Models\SpatialFeature;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProductionHardeningTest extends TestCase
{
    use RefreshDatabase;

    public function test_security_headers_csp_and_health_check_are_present(): void
    {
        $response = $this->get('/login');

        $response->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=(self)')
            ->assertHeader('Content-Security-Policy');

        $this->get('/up')->assertOk();
    }

    public function test_login_page_and_destinations_render_optimized_webp_pictures(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('geotour-hero.webp')
            ->assertSee('fetchpriority="high"', false);

        $manager = User::factory()->withRole(Role::DESTINATION_MANAGER)->create();
        $dest = Destination::query()->create([
            'code' => 'GT-IMG-01',
            'name' => 'Pantai Visual Test',
            'type' => 'marine',
            'cover_image' => 'images/dest-karst.jpg',
            'status' => 'active',
            'source' => 'field_survey',
            'created_by' => $manager->id,
        ]);

        $this->actingAs($manager)
            ->get(route('destinations.show', $dest))
            ->assertOk()
            ->assertSee('dest-karst.webp')
            ->assertSee('fetchpriority="high"', false);
    }

    public function test_destination_cover_image_is_auto_optimized_to_webp_variants(): void
    {
        Storage::fake('public');
        $manager = User::factory()->withRole(Role::DESTINATION_MANAGER)->create();

        $file = UploadedFile::fake()->image('cover.jpg', 1200, 800);

        $this->actingAs($manager)->post(route('destinations.store'), [
            'code' => 'GT-UPL-01',
            'name' => 'Bukit Panorama',
            'type' => 'natural',
            'status' => 'active',
            'source' => 'field_survey',
            'cover_image' => $file,
        ])->assertRedirect();

        $dest = Destination::query()->where('code', 'GT-UPL-01')->firstOrFail();
        $this->assertNotNull($dest->cover_image);
        Storage::disk('public')->assertExists($dest->cover_image);

        $base = preg_replace('/\.(jpg|jpeg|png|webp)$/i', '', $dest->cover_image);
        Storage::disk('public')->assertExists($base.'.webp');
        Storage::disk('public')->assertExists($base.'-640w.webp');
    }

    public function test_user_can_update_profile_and_password_with_audit_log(): void
    {
        $user = User::factory()->withRole(Role::SPATIAL_ANALYST)->create([
            'password' => Hash::make('OldPass123'),
        ]);

        $this->actingAs($user)
            ->get(route('profile.show'))
            ->assertOk()
            ->assertSee($user->email);

        $this->actingAs($user)
            ->put(route('profile.update'), ['name' => 'Analis Terverifikasi'])
            ->assertRedirect();

        $this->assertSame('Analis Terverifikasi', $user->fresh()->name);

        $this->actingAs($user)
            ->put(route('profile.password'), [
                'current_password' => 'OldPass123',
                'password' => 'NewPass999',
                'password_confirmation' => 'NewPass999',
            ])
            ->assertRedirect();

        $this->assertTrue(Hash::check('NewPass999', $user->fresh()->password));
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $user->id,
            'action' => 'auth.password_changed',
        ]);
    }

    public function test_csv_export_neutralizes_formula_injection_and_supports_webgis_bbox(): void
    {
        $manager = User::factory()->withRole(Role::DESTINATION_MANAGER)->create();

        $destInside = Destination::query()->create([
            'code' => 'GT-CSV-1',
            'name' => '=HYPERLINK("http://evil.test","Klik")',
            'type' => 'natural',
            'status' => 'active',
            'source' => 'field_survey',
            'created_by' => $manager->id,
        ]);

        $destOutside = Destination::query()->create([
            'code' => 'GT-BBOX-2',
            'name' => 'Papua Far East',
            'type' => 'marine',
            'status' => 'active',
            'source' => 'field_survey',
            'created_by' => $manager->id,
        ]);

        SpatialFeature::query()->create([
            'destination_id' => $destInside->id,
            'name' => 'Java Point',
            'feature_type' => 'attraction_point',
            'geometry_json' => ['type' => 'Point', 'coordinates' => [114.24, -8.05]],
            'source' => 'field_survey',
            'crs' => 'EPSG:4326',
            'validation_status' => 'valid',
        ]);

        SpatialFeature::query()->create([
            'destination_id' => $destOutside->id,
            'name' => 'Papua Point',
            'feature_type' => 'attraction_point',
            'geometry_json' => ['type' => 'Point', 'coordinates' => [138.95, -4.08]],
            'source' => 'field_survey',
            'crs' => 'EPSG:4326',
            'validation_status' => 'valid',
        ]);

        // BBox around East Java only
        $this->actingAs($manager)
            ->getJson(route('webgis.geojson', ['bbox' => '112.0,-9.0,115.0,-7.0']))
            ->assertOk()
            ->assertJsonCount(1, 'features')
            ->assertJsonPath('features.0.properties.name', 'Java Point');

        $csvRes = $this->actingAs($manager)
            ->get(route('reports.export', ['dataset' => 'monitoring']))
            ->assertOk();

        // Check formula injection neutralization in monitoring export if formula indicator exists
        $destInside->monitoringRecords()->create([
            'recorded_by' => $manager->id,
            'indicator' => '=1+1',
            'value' => 10,
            'unit' => 'unit',
            'threshold' => 20,
            'observed_at' => now(),
            'status' => 'normal',
        ]);

        $csvOutput = $this->actingAs($manager)
            ->get(route('reports.export', ['dataset' => 'monitoring']))
            ->streamedContent();

        $this->assertStringContainsString("'=1+1", $csvOutput);
        $this->assertStringContainsString("'=HYPERLINK", $csvOutput);
        $this->assertNotNull($csvRes);
    }

    public function test_role_specific_notifications_and_layouts_render_for_all_four_roles(): void
    {
        $admin = User::factory()->withRole(Role::ADMINISTRATOR)->create();
        $analyst = User::factory()->withRole(Role::SPATIAL_ANALYST)->create();
        $manager = User::factory()->withRole(Role::DESTINATION_MANAGER)->create();
        $maker = User::factory()->withRole(Role::DECISION_MAKER)->create();

        // Unanalyzed destination for Spatial Analyst notification
        $dest = Destination::query()->create([
            'code' => 'GT-QA-01',
            'name' => 'Destinasi QA',
            'type' => 'natural',
            'status' => 'active',
            'source' => 'field_survey',
            'created_by' => $manager->id,
        ]);

        // Returned draft revision for Destination Manager notification
        $run = $dest->analysisRuns()->create([
            'created_by' => $analyst->id,
            'method' => 'ahp_weighted_overlay',
            'status' => 'completed',
        ]);

        $parentPlan = $dest->spatialPlans()->create([
            'analysis_run_id' => $run->id,
            'created_by' => $manager->id,
            'title' => 'Rencana QA',
            'version' => 1,
            'status' => 'returned',
        ]);

        $dest->spatialPlans()->create([
            'analysis_run_id' => $run->id,
            'created_by' => $manager->id,
            'title' => 'Rencana QA',
            'version' => 2,
            'status' => 'draft',
            'parent_plan_id' => $parentPlan->id,
        ]);

        // Submitted plan for Decision Maker notification
        $dest->spatialPlans()->create([
            'analysis_run_id' => $run->id,
            'created_by' => $manager->id,
            'title' => 'Rencana Siap Putus',
            'version' => 1,
            'status' => 'submitted',
            'submitted_at' => now(),
        ]);

        // Exceeded monitoring alert
        $dest->monitoringRecords()->create([
            'recorded_by' => $manager->id,
            'indicator' => 'Kepadatan QA',
            'value' => 120,
            'unit' => 'orang',
            'threshold' => 100,
            'observed_at' => now(),
            'status' => 'exceeded',
        ]);

        // Inactive user for Admin notification
        User::factory()->withRole(Role::DESTINATION_MANAGER)->inactive()->create();

        $this->actingAs($maker)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Menunggu Keputusan Anda')
            ->assertSee('Rencana Siap Putus');

        $this->actingAs($manager)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Revisi Draft Dikembalikan')
            ->assertSee('Tindak Lanjut Ambang Batas');

        $this->actingAs($analyst)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Perlu Evaluasi Ulang Spasial');

        $this->actingAs($admin)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Status Sistem &amp; Operasional', false)
            ->assertSee('1 akun pengguna nonaktif');
    }

    public function test_login_rate_limiter_blocks_excessive_attempts(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->post('/login', [
                'email' => 'brute@geotour.test',
                'password' => 'wrong-password',
            ])->assertRedirect();
        }

        $this->post('/login', [
            'email' => 'brute@geotour.test',
            'password' => 'wrong-password',
        ])->assertStatus(429);
    }
}
