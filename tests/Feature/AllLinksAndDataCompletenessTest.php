<?php

namespace Tests\Feature;

use App\Models\Destination;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AllLinksAndDataCompletenessTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_50_destinations_have_complete_linked_data_and_detail_pages_work_for_all_roles(): void
    {
        $this->seed(DatabaseSeeder::class);

        $destinations = Destination::query()
            ->withCount(['spatialFeatures', 'visitObservations', 'analysisRuns', 'spatialPlans', 'monitoringRecords'])
            ->get();

        $this->assertSame(50, $destinations->count());

        foreach ($destinations as $dest) {
            $this->assertGreaterThanOrEqual(5, $dest->spatial_features_count, "Destination {$dest->code} missing full spatial features");
            $this->assertGreaterThanOrEqual(4, $dest->visit_observations_count, "Destination {$dest->code} missing visit observations");
            $this->assertGreaterThanOrEqual(1, $dest->analysis_runs_count, "Destination {$dest->code} missing analysis runs");
            $this->assertGreaterThanOrEqual(1, $dest->spatial_plans_count, "Destination {$dest->code} missing spatial plans");
            $this->assertGreaterThanOrEqual(2, $dest->monitoring_records_count, "Destination {$dest->code} missing monitoring records");

            $cover = (string) $dest->cover_image;
            $base = preg_replace('/\.(jpg|jpeg|png|webp)$/i', '', $cover);
            $this->assertFileExists(public_path($cover), "Missing cover JPG for {$dest->code}");
            $this->assertFileExists(public_path($base.'.webp'), "Missing cover WebP for {$dest->code}");
            $this->assertFileExists(public_path($base.'-640w.webp'), "Missing cover 640w WebP for {$dest->code}");
        }

        $roles = [
            User::query()->whereHas('role', fn ($q) => $q->where('name', Role::ADMINISTRATOR))->firstOrFail(),
            User::query()->whereHas('role', fn ($q) => $q->where('name', Role::SPATIAL_ANALYST))->firstOrFail(),
            User::query()->whereHas('role', fn ($q) => $q->where('name', Role::DESTINATION_MANAGER))->firstOrFail(),
            User::query()->whereHas('role', fn ($q) => $q->where('name', Role::DECISION_MAKER))->firstOrFail(),
        ];

        // Verify ALL 50 destination detail pages render HTTP 200 for ALL 4 user roles (200 checks)
        foreach ($roles as $user) {
            foreach ($destinations as $dest) {
                $this->actingAs($user)
                    ->get(route('destinations.show', $dest))
                    ->assertOk()
                    ->assertSee($dest->code);
            }
        }
    }

    public function test_all_internal_navigation_and_page_links_return_200_for_every_role(): void
    {
        $this->seed(DatabaseSeeder::class);

        $usersByRole = [
            Role::ADMINISTRATOR => User::query()->whereHas('role', fn ($q) => $q->where('name', Role::ADMINISTRATOR))->firstOrFail(),
            Role::SPATIAL_ANALYST => User::query()->whereHas('role', fn ($q) => $q->where('name', Role::SPATIAL_ANALYST))->firstOrFail(),
            Role::DESTINATION_MANAGER => User::query()->whereHas('role', fn ($q) => $q->where('name', Role::DESTINATION_MANAGER))->firstOrFail(),
            Role::DECISION_MAKER => User::query()->whereHas('role', fn ($q) => $q->where('name', Role::DECISION_MAKER))->firstOrFail(),
        ];

        $sharedEntryPoints = [
            route('dashboard'),
            route('destinations.index'),
            route('webgis.index'),
            route('analysis.index'),
            route('plans.index'),
            route('monitoring.index'),
            route('reports.index'),
            route('profile.show'),
        ];

        foreach ($usersByRole as $roleName => $user) {
            $pagesToCrawl = $sharedEntryPoints;
            if ($roleName === Role::ADMINISTRATOR) {
                $pagesToCrawl[] = route('admin.users.index');
                $pagesToCrawl[] = route('admin.settings.index');
                $pagesToCrawl[] = route('admin.audit-logs.index');
            }

            $visited = [];
            foreach ($pagesToCrawl as $url) {
                $res = $this->actingAs($user)->get($url);
                $res->assertOk();

                preg_match_all('/href=["\']([^"\']+)["\']/', $res->getContent(), $matches);
                foreach ($matches[1] ?? [] as $href) {
                    $decodedHref = html_entity_decode($href, ENT_QUOTES | ENT_HTML5);
                    if (str_starts_with($decodedHref, '#') || str_starts_with($decodedHref, 'mailto:')) {
                        continue;
                    }

                    $path = parse_url($decodedHref, PHP_URL_PATH) ?: '/';
                    $query = parse_url($decodedHref, PHP_URL_QUERY);
                    $host = parse_url($decodedHref, PHP_URL_HOST);

                    if ($host && ! in_array($host, ['localhost', '127.0.0.1'], true)) {
                        continue;
                    }

                    if (str_starts_with($path, '/build/') || str_starts_with($path, '/images/')) {
                        continue;
                    }

                    $fullTarget = $query ? "{$path}?{$query}" : $path;
                    if (isset($visited[$fullTarget])) {
                        continue;
                    }
                    $visited[$fullTarget] = true;

                    $linkRes = $this->actingAs($user)->get($fullTarget);
                    $this->assertTrue(
                        in_array($linkRes->getStatusCode(), [200, 302], true),
                        "Broken link '{$fullTarget}' for role '{$roleName}' returned HTTP {$linkRes->getStatusCode()}"
                    );
                }
            }

            $this->assertNotEmpty($visited);
        }
    }
}
