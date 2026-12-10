<?php

namespace App\Http\Controllers;

use App\Models\Destination;
use App\Models\DestinationCamera;
use App\Services\AuditLogger;
use App\Services\CctvFeedService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

class CctvController extends Controller
{
    public function __construct(
        private readonly CctvFeedService $feedService,
        private readonly AuditLogger $audit,
    ) {}

    public function snapshot(DestinationCamera $camera): Response
    {
        $result = $this->feedService->fetchSnapshot($camera);

        if ($result['ok'] && $result['binary'] !== null) {
            return response($result['binary'], 200, [
                'Content-Type' => $result['mime'],
                'Cache-Control' => 'private, max-age=30',
            ]);
        }

        // Clean SVG fallback if external CCTV source is temporarily unreachable
        $title = htmlspecialchars($camera->name, ENT_QUOTES, 'UTF-8');
        $svg = <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" width="640" height="360" viewBox="0 0 640 360">
  <rect width="640" height="360" fill="#0F172A"/>
  <circle cx="320" cy="155" r="24" fill="#334155"/>
  <text x="320" y="210" fill="#E2E8F0" font-family="sans-serif" font-size="16" font-weight="bold" text-anchor="middle">{$title}</text>
  <text x="320" y="236" fill="#94A3B8" font-family="sans-serif" font-size="13" text-anchor="middle">Feed CCTV sementara offline / tidak tersedia</text>
</svg>
SVG;

        return response($svg, 200, [
            'Content-Type' => 'image/svg+xml',
            'Cache-Control' => 'no-store',
        ]);
    }

    public function hlsPlaylist(DestinationCamera $camera): Response
    {
        $playlist = $this->feedService->fetchHlsPlaylist($camera);
        abort_if($playlist === null, 502, 'Stream HLS sementara tidak tersedia.');

        return response($playlist, 200, [
            'Content-Type' => 'application/vnd.apple.mpegurl',
            'Cache-Control' => 'no-store',
        ]);
    }

    public function hlsSegment(Request $request, DestinationCamera $camera): Response
    {
        $segment = (string) $request->query('seg', '');
        $result = $this->feedService->fetchHlsSegment($camera, $segment);
        abort_if(! $result['ok'] || $result['binary'] === null, 404);

        return response($result['binary'], 200, [
            'Content-Type' => $result['mime'],
            'Cache-Control' => 'private, max-age=10',
        ]);
    }

    public function store(Request $request, Destination $destination): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'provider' => ['required', Rule::in(['youtube_embed', 'hls_stream', 'magma_esdm', 'snapshot_url'])],
            'source_code' => ['nullable', 'string', 'max:24'],
            'channel_id' => ['nullable', 'string', 'max:48'],
            'camera_index' => ['nullable', 'integer', 'min:0', 'max:10'],
            'stream_url' => ['nullable', 'url', 'max:500'],
            'is_featured' => ['nullable', 'boolean'],
        ]);

        if ($validated['provider'] === 'magma_esdm') {
            $code = strtoupper((string) ($validated['source_code'] ?? ''));
            if (! array_key_exists($code, CctvFeedService::MAGMA_STATIONS)) {
                return back()->withErrors(['source_code' => 'Kode stasiun MAGMA tidak valid.'])->withInput();
            }
            $streamUrl = "https://magma.esdm.go.id/v1/gunung-api/cctv/{$code}";
        } else {
            if (empty($validated['stream_url'])) {
                return back()->withErrors(['stream_url' => 'URL stream / snapshot wajib diisi untuk provider ini.'])->withInput();
            }

            $streamUrl = $validated['stream_url'];
            if ($validated['provider'] === 'hls_stream' && ! str_contains(strtolower($streamUrl), '.m3u8')) {
                return back()->withErrors(['stream_url' => 'Stream HLS wajib menggunakan URL HTTPS berakhiran .m3u8.'])->withInput();
            }

            if ($validated['provider'] === 'youtube_embed' && ! preg_match('~(?:youtube\.com/(?:watch\?v=|embed/|live/)|youtu\.be/)[A-Za-z0-9_-]{11}~', $streamUrl)) {
                return back()->withErrors(['stream_url' => 'URL YouTube Live tidak valid (gunakan link watch?v=, live/, atau youtu.be/).'])->withInput();
            }

            $code = strtoupper((string) ($validated['source_code'] ?? '')) ?: null;
        }

        $camera = DestinationCamera::query()->create([
            'destination_id' => $destination->id,
            'name' => $validated['name'],
            'provider' => $validated['provider'],
            'source_code' => $code,
            'channel_id' => $validated['channel_id'] ?? null,
            'camera_index' => (int) ($validated['camera_index'] ?? 0),
            'stream_url' => $streamUrl,
            'is_active' => true,
            'is_featured' => $request->boolean('is_featured'),
        ]);

        $this->audit->log($request->user(), 'cctv.created', 'destination_camera', $camera->id, [
            'destination_id' => $destination->id,
            'provider' => $camera->provider,
        ]);

        return back()->with('status', "Kamera CCTV '{$camera->name}' berhasil dihubungkan.");
    }

    public function sync(Request $request, DestinationCamera $camera): RedirectResponse
    {
        $ok = $this->feedService->syncYoutubeLiveStream($camera);

        $this->audit->log($request->user(), 'cctv.synced', 'destination_camera', $camera->id, [
            'ok' => $ok,
            'stream_url' => $camera->stream_url,
        ]);

        return back()->with(
            $ok ? 'status' : 'error',
            $ok
                ? "Stream live kamera '{$camera->name}' terverifikasi aktif."
                : "Stream live aktif untuk '{$camera->name}' belum ditemukan saat ini."
        );
    }

    public function destroy(Request $request, DestinationCamera $camera): RedirectResponse
    {
        $id = $camera->id;
        $name = $camera->name;
        $camera->delete();

        $this->audit->log($request->user(), 'cctv.deleted', 'destination_camera', $id, [
            'name' => $name,
        ]);

        return back()->with('status', "Kamera CCTV '{$name}' berhasil dihapus.");
    }
}
