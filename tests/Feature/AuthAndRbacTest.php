<?php

namespace Tests\Feature;

use App\Models\AnalysisRun;
use App\Models\Destination;
use App\Models\Role;
use App\Models\SpatialFeature;
use App\Models\SpatialPlan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthAndRbacTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $analyst;

    private User $manager;

    private User $maker;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->withRole(Role::ADMINISTRATOR)->create(['password' => Hash::make('password')]);
        $this->analyst = User::factory()->withRole(Role::SPATIAL_ANALYST)->create(['password' => Hash::make('password')]);
        $this->manager = User::factory()->withRole(Role::DESTINATION_MANAGER)->create(['password' => Hash::make('password')]);
        $this->maker = User::factory()->withRole(Role::DECISION_MAKER)->create(['password' => Hash::make('password')]);
    }

    public function test_active_user_can_login_and_inactive_user_is_blocked(): void
    {
        $this->post('/login', [
            'email' => $this->admin->email,
            'password' => 'password',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($this->admin);
        $this->post('/logout')->assertRedirect(route('login'));

        $inactive = User::factory()->withRole(Role::SPATIAL_ANALYST)->inactive()->create([
            'password' => Hash::make('password'),
        ]);

        $this->post('/login', [
            'email' => $inactive->email,
            'password' => 'password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_all_four_roles_can_access_shared_routes(): void
    {
        foreach ([$this->admin, $this->analyst, $this->manager, $this->maker] as $user) {
            $this->actingAs($user)->get(route('dashboard'))->assertOk();
            $this->actingAs($user)->get(route('webgis.index'))->assertOk();
            $this->actingAs($user)->get(route('webgis.geojson'))->assertOk();
            $this->actingAs($user)->get(route('reports.index'))->assertOk();
        }
    }

    public function test_admin_routes_are_restricted_to_administrator(): void
    {
        $this->actingAs($this->admin)->get(route('admin.users.index'))->assertOk();
        $this->actingAs($this->admin)->get(route('admin.settings.index'))->assertOk();
        $this->actingAs($this->admin)->get(route('admin.audit-logs.index'))->assertOk();

        foreach ([$this->analyst, $this->manager, $this->maker] as $user) {
            $this->actingAs($user)->get(route('admin.users.index'))->assertForbidden();
            $this->actingAs($user)->get(route('admin.settings.index'))->assertForbidden();
            $this->actingAs($user)->get(route('admin.audit-logs.index'))->assertForbidden();
        }
    }

    public function test_analysis_execution_is_restricted_to_spatial_analyst(): void
    {
        $dest = Destination::query()->create([
            'code' => 'GT-T1',
            'name' => 'Test Destination',
            'type' => 'natural',
            'status' => 'active',
            'source' => 'field_survey',
            'created_by' => $this->manager->id,
        ]);

        SpatialFeature::query()->create([
            'destination_id' => $dest->id,
            'name' => 'Point 1',
            'feature_type' => 'attraction_point',
            'geometry_json' => ['type' => 'Point', 'coordinates' => [114.24, -8.05]],
            'source' => 'field_survey',
            'crs' => 'EPSG:4326',
            'validation_status' => 'valid',
        ]);

        $payload = [
            'destination_id' => $dest->id,
            'method' => 'ahp_weighted_overlay',
            'conservation_buffer_km' => 0.5,
            'area_per_visitor_sqm' => 25,
            'rotation_factor' => 2.0,
            'criteria' => [
                ['code' => 'ACC', 'name' => 'Akses', 'weight' => 0.5],
                ['code' => 'ATR', 'name' => 'Atraksi', 'weight' => 0.5],
            ],
        ];

        foreach ([$this->admin, $this->manager, $this->maker] as $user) {
            $this->actingAs($user)->post(route('analysis.run'), $payload)->assertForbidden();
        }

        $this->actingAs($this->analyst)->post(route('analysis.run'), $payload)->assertRedirect();
    }

    public function test_plan_approval_is_exclusively_restricted_to_decision_maker(): void
    {
        $dest = Destination::query()->create([
            'code' => 'GT-T2',
            'name' => 'Test Dest 2',
            'type' => 'ecotourism',
            'status' => 'active',
            'source' => 'field_survey',
            'created_by' => $this->manager->id,
        ]);

        $run = AnalysisRun::query()->create([
            'destination_id' => $dest->id,
            'created_by' => $this->analyst->id,
            'method' => 'ahp_weighted_overlay',
            'status' => 'completed',
        ]);

        $plan = SpatialPlan::query()->create([
            'destination_id' => $dest->id,
            'analysis_run_id' => $run->id,
            'created_by' => $this->manager->id,
            'title' => 'Rencana Uji',
            'version' => 1,
            'status' => 'submitted',
            'submitted_at' => now(),
        ]);

        foreach ([$this->admin, $this->analyst, $this->manager] as $nonMaker) {
            $this->actingAs($nonMaker)
                ->post(route('plans.decide', $plan), ['outcome' => 'approve'])
                ->assertForbidden();
        }

        $this->actingAs($this->maker)
            ->post(route('plans.decide', $plan), ['outcome' => 'approve', 'remarks' => 'OK'])
            ->assertRedirect();

        $this->assertDatabaseHas('decisions', [
            'spatial_plan_id' => $plan->id,
            'outcome' => 'approve',
            'decided_by' => $this->maker->id,
        ]);
    }
}
