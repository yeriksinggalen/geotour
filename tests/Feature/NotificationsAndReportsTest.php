<?php

namespace Tests\Feature;

use App\Models\Destination;
use App\Models\MonitoringRecord;
use App\Models\Role;
use App\Models\User;
use App\Models\VisitObservation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotificationsAndReportsTest extends TestCase
{
    use RefreshDatabase;

    public function test_notifications_mark_read_persists_and_reduces_badge_count(): void
    {
        $analyst = User::factory()->withRole(Role::SPATIAL_ANALYST)->create();
        $dest = Destination::query()->create([
            'code' => 'GT-NOTIF-1',
            'name' => 'Notif Dest Test',
            'type' => 'natural',
            'status' => 'active',
            'source' => 'field_survey',
            'created_by' => $analyst->id,
        ]);

        $this->actingAs($analyst)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Notifikasi sistem (1)', false)
            ->assertSee("dest-unanalyzed:{$dest->id}");

        $this->actingAs($analyst)
            ->post(route('notifications.read'), [
                'notification_keys' => ["dest-unanalyzed:{$dest->id}"],
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('notification_reads', [
            'user_id' => $analyst->id,
            'notification_key' => "dest-unanalyzed:{$dest->id}",
        ]);

        $this->actingAs($analyst)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Notifikasi sistem (0)', false)
            ->assertSee('Semua notifikasi sudah dibaca');
    }

    public function test_reports_render_visitor_trend_and_carrying_capacity_charts(): void
    {
        $manager = User::factory()->withRole(Role::DESTINATION_MANAGER)->create();
        $dest = Destination::query()->create([
            'code' => 'GT-CHART-1',
            'name' => 'Bromo Chart Test',
            'type' => 'natural',
            'status' => 'active',
            'source' => 'government_gis',
            'created_by' => $manager->id,
        ]);

        VisitObservation::query()->create([
            'destination_id' => $dest->id,
            'observed_at' => now()->subDays(12),
            'visitor_count' => 850,
            'period_type' => 'daily',
            'source' => 'gate_ticketing',
            'recorded_by' => $manager->id,
        ]);

        VisitObservation::query()->create([
            'destination_id' => $dest->id,
            'observed_at' => now()->subDays(3),
            'visitor_count' => 1120,
            'period_type' => 'daily',
            'source' => 'sensor_counter',
            'recorded_by' => $manager->id,
        ]);

        MonitoringRecord::query()->create([
            'destination_id' => $dest->id,
            'indicator' => 'Okupansi Gerbang Harian',
            'value' => 1100,
            'threshold' => 1000,
            'unit' => 'orang/hari',
            'status' => 'exceeded',
            'observed_at' => now()->subDays(2),
            'evidence_ref' => 'MON-CHART-1',
            'recorded_by' => $manager->id,
        ]);

        // Dashboard renders 30-day chart + workflow guide card
        $this->actingAs($manager)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Tren Kunjungan Wisatawan (30 Hari Terakhir)')
            ->assertSee('Beban Daya Dukung Destinasi')
            ->assertSee('Panduan Alur Pengambilan Keputusan, Tanggung Jawab Peran')
            ->assertSee('Dimulai dari: Spatial Analyst');

        // Plans workspace renders full workflow card & status meanings
        $this->actingAs($manager)
            ->get(route('plans.index'))
            ->assertOk()
            ->assertSee('Alur Pengambilan Keputusan')
            ->assertSee('Tanggung Jawab Masing-Masing Peran')
            ->assertSee('Makna Setiap Status di Sistem')
            ->assertSee('returned')
            ->assertSee('prohibited');

        // Reports page renders 30-day chart + visual destination evidence & proof
        $this->actingAs($manager)
            ->get(route('reports.index'))
            ->assertOk()
            ->assertSee('Tren Kunjungan Wisatawan (30 Hari Terakhir)')
            ->assertSee('Beban Daya Dukung Destinasi')
            ->assertSee('110% batas')
            ->assertSee('Bukti Visual Destinasi')
            ->assertSee('MON-CHART-1');
    }
}
