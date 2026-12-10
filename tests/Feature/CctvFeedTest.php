<?php

namespace Tests\Feature;

use App\Models\Destination;
use App\Models\DestinationCamera;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CctvFeedTest extends TestCase
{
    use RefreshDatabase;

    public function test_magma_cctv_snapshot_proxy_returns_jpeg_and_falls_back_gracefully(): void
    {
        $manager = User::factory()->withRole(Role::DESTINATION_MANAGER)->create();
        $dest = Destination::query()->create([
            'code' => 'GT-CCTV-1',
            'name' => 'Kawah Ijen CCTV Test',
            'type' => 'natural',
            'status' => 'active',
            'source' => 'government_gis',
            'created_by' => $manager->id,
        ]);

        $camera = DestinationCamera::query()->create([
            'destination_id' => $dest->id,
            'name' => 'Kawah Utara Ijen',
            'provider' => 'magma_esdm',
            'source_code' => 'IJE',
            'camera_index' => 0,
            'stream_url' => 'https://magma.esdm.go.id/v1/gunung-api/cctv/IJE',
            'is_active' => true,
            'is_featured' => true,
        ]);

        $fakeJpegB64 = base64_encode("\xFF\xD8\xFF\xE0FAKEJPEG");
        $fakeHtml = '<img class="img-fit-cover" src="data:image/jpeg;base64,'.$fakeJpegB64.'" alt=""><div class="card-footer">View Ijen - Kawah Utara</div>';

        Http::fake([
            'magma.esdm.go.id/v1/gunung-api/cctv/IJE' => Http::response($fakeHtml, 200),
            'magma.esdm.go.id/v1/gunung-api/cctv/BRO' => Http::response('', 503),
        ]);

        $this->actingAs($manager)
            ->get(route('cctv.snapshot', $camera))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/jpeg');

        // Offline fallback returns clean SVG placeholder
        $offlineCam = DestinationCamera::query()->create([
            'destination_id' => $dest->id,
            'name' => 'Offline Camera',
            'provider' => 'magma_esdm',
            'source_code' => 'BRO',
            'camera_index' => 0,
            'stream_url' => 'https://magma.esdm.go.id/v1/gunung-api/cctv/BRO',
            'is_active' => true,
        ]);

        $this->actingAs($manager)
            ->get(route('cctv.snapshot', $offlineCam))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/svg+xml');
    }

    public function test_hls_live_video_manifest_and_segment_proxy_work_and_dashboard_shows_live_video(): void
    {
        $manager = User::factory()->withRole(Role::DESTINATION_MANAGER)->create();
        $dest = Destination::query()->create([
            'code' => 'GT-CCTV-HLS',
            'name' => 'Tangkuban Parahu Live Video Test',
            'type' => 'natural',
            'status' => 'active',
            'source' => 'government_gis',
            'created_by' => $manager->id,
        ]);

        $hlsCam = DestinationCamera::query()->create([
            'destination_id' => $dest->id,
            'name' => 'Koridor Lembang SP3 Ledeng HLS',
            'provider' => 'hls_stream',
            'source_code' => 'BDG-LEDENG',
            'camera_index' => 0,
            'stream_url' => 'https://pelindung.bandung.go.id:3443/video/DAHUA/poled.m3u8',
            'is_active' => true,
            'is_featured' => true,
        ]);

        DestinationCamera::query()->create([
            'destination_id' => $dest->id,
            'name' => 'Tangkuban Parahu YouTube Live',
            'provider' => 'youtube_embed',
            'source_code' => 'TKP-BG',
            'camera_index' => 0,
            'stream_url' => 'https://www.youtube.com/watch?v=q_E26GQoZ6U',
            'is_active' => true,
            'is_featured' => true,
        ]);

        Http::fake([
            'pelindung.bandung.go.id:3443/video/DAHUA/poled.m3u8' => Http::response("#EXTM3U\n#EXTINF:10.0,\npoled1.ts\n", 200),
            'pelindung.bandung.go.id:3443/video/DAHUA/poled1.ts' => Http::response("\x47MOCKTSVIDEO", 200, ['Content-Type' => 'video/MP2T']),
        ]);

        $playlistResponse = $this->actingAs($manager)
            ->get(route('cctv.hls', $hlsCam))
            ->assertOk();

        $this->assertStringContainsString('application/vnd.apple.mpegurl', (string) $playlistResponse->headers->get('Content-Type'));
        $playlistResponse->assertSee('#EXTM3U');
        $playlistResponse->assertSee('seg=poled1.ts');

        $this->actingAs($manager)
            ->get(route('cctv.hls-segment', ['camera' => $hlsCam, 'seg' => 'poled1.ts']))
            ->assertOk()
            ->assertHeader('Content-Type', 'video/mp2t');

        // Reject path traversal / arbitrary file segments
        $this->actingAs($manager)
            ->get(route('cctv.hls-segment', ['camera' => $hlsCam, 'seg' => '../../etc/passwd']))
            ->assertNotFound();

        // Dashboard renders Live Video players (both HLS <video> and YouTube Live <iframe>)
        $this->actingAs($manager)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Pantauan CCTV Live Video')
            ->assertSee('Koridor Lembang SP3 Ledeng HLS')
            ->assertSee('youtube-nocookie.com/embed/q_E26GQoZ6U')
            ->assertSee('data-hls-src=', false);
    }

    public function test_camera_management_rbac_and_youtube_normalization(): void
    {
        $analyst = User::factory()->withRole(Role::SPATIAL_ANALYST)->create();
        $maker = User::factory()->withRole(Role::DECISION_MAKER)->create();

        $dest = Destination::query()->create([
            'code' => 'GT-CCTV-2',
            'name' => 'Borobudur CCTV Test',
            'type' => 'heritage',
            'status' => 'active',
            'source' => 'government_gis',
            'created_by' => $analyst->id,
        ]);

        $payload = [
            'name' => 'YouTube Live Koridor',
            'provider' => 'youtube_embed',
            'stream_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
            'is_featured' => 1,
        ];

        $this->actingAs($maker)
            ->post(route('destinations.cameras.store', $dest), $payload)
            ->assertForbidden();

        $this->actingAs($analyst)
            ->post(route('destinations.cameras.store', $dest), $payload)
            ->assertRedirect();

        $cam = $dest->cameras()->firstOrFail();
        $this->assertSame('https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ?rel=0&playsinline=1', $cam->youtubeEmbedUrl());

        $this->actingAs($analyst)
            ->get(route('destinations.show', $dest))
            ->assertOk()
            ->assertSee('youtube-nocookie.com/embed/dQw4w9WgXcQ');

        $this->actingAs($analyst)
            ->delete(route('cameras.destroy', $cam))
            ->assertRedirect();

        $this->assertDatabaseCount('destination_cameras', 0);
    }

    public function test_youtube_live_channel_auto_sync_refreshes_restarted_video_id(): void
    {
        $manager = User::factory()->withRole(Role::DESTINATION_MANAGER)->create();
        $dest = Destination::query()->create([
            'code' => 'GT-SYNC-1',
            'name' => 'Merapi Auto Sync Test',
            'type' => 'natural',
            'status' => 'active',
            'source' => 'government_gis',
            'created_by' => $manager->id,
        ]);

        $cam = DestinationCamera::query()->create([
            'destination_id' => $dest->id,
            'name' => 'Gunung Merapi Live',
            'provider' => 'youtube_embed',
            'source_code' => 'MERAPI-BG',
            'channel_id' => 'UC1btI5t8Ad6dkEjULQvZj5A',
            'camera_index' => 0,
            'stream_url' => 'https://www.youtube.com/watch?v=OldEndedId1',
            'is_active' => true,
            'is_featured' => true,
        ]);

        $channelHtml = '{"videoRenderer":{"videoId":"NewLiveId22","title":{"runs":[{"text":"AKTIVITAS GUNUNGAPI MERAPI - BADAN GEOLOGI"}]}}}';

        Http::fake([
            'www.youtube.com/watch?v=OldEndedId1' => Http::response('<html>"isLive":false</html>', 200),
            'www.youtube.com/channel/UC1btI5t8Ad6dkEjULQvZj5A/streams' => Http::response($channelHtml, 200),
            'www.youtube.com/watch?v=NewLiveId22' => Http::response('<html>"isLive":true</html>', 200),
        ]);

        $this->actingAs($manager)
            ->post(route('cctv.sync', $cam))
            ->assertRedirect();

        $cam->refresh();
        $this->assertSame('https://www.youtube.com/watch?v=NewLiveId22', $cam->stream_url);
        $this->assertNotNull($cam->last_synced_at);
    }
}
