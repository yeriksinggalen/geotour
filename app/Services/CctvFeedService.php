<?php

namespace App\Services;

use App\Models\DestinationCamera;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class CctvFeedService
{
    public const MAGMA_STATIONS = [
        'IJE' => 'Gunung Ijen (Jawa Timur)',
        'BRO' => 'Gunung Bromo (Jawa Timur)',
        'SMR' => 'Gunung Semeru (Jawa Timur)',
        'DIE' => 'Dataran Tinggi Dieng (Jawa Tengah)',
        'KRA' => 'Anak Krakatau (Selat Sunda)',
        'PAP' => 'Gunung Papandayan (Jawa Barat)',
        'MAR' => 'Gunung Marapi (Sumatera Barat)',
        'SIN' => 'Gunung Sinabung (Sumatera Utara)',
        'DEM' => 'Gunung Dempo (Sumatera Selatan)',
        'KER' => 'Gunung Kerinci (Jambi)',
        'AWU' => 'Gunung Awu (Sulawesi Utara)',
        'IBU' => 'Gunung Ibu (Maluku Utara)',
    ];

    /**
     * Fetch binary image snapshot for a camera (cached briefly for production efficiency).
     *
     * @return array{ok: bool, binary: string|null, mime: string, label: string|null}
     */
    public function fetchSnapshot(DestinationCamera $camera): array
    {
        if (! $camera->is_active) {
            return ['ok' => false, 'binary' => null, 'mime' => 'image/svg+xml', 'label' => 'Nonaktif'];
        }

        if ($camera->provider === 'magma_esdm' && $camera->source_code) {
            return $this->fetchMagmaSnapshot($camera->source_code, $camera->camera_index);
        }

        if ($camera->provider === 'snapshot_url') {
            return $this->fetchDirectSnapshot($camera->stream_url);
        }

        return ['ok' => false, 'binary' => null, 'mime' => 'image/svg+xml', 'label' => 'Stream embed'];
    }

    /**
     * Fetch and parse official MAGMA ESDM CCTV page snapshots (cached 45 seconds).
     *
     * @return array{ok: bool, binary: string|null, mime: string, label: string|null}
     */
    public function fetchMagmaSnapshot(string $code, int $index = 0): array
    {
        $code = strtoupper(preg_replace('/[^A-Z0-9]/i', '', $code));
        if ($code === '') {
            return ['ok' => false, 'binary' => null, 'mime' => 'image/svg+xml', 'label' => null];
        }

        $cards = Cache::remember("cctv:magma:{$code}", now()->addSeconds(45), function () use ($code) {
            try {
                $response = Http::timeout(8)
                    ->withUserAgent('GeoTourApp/1.0')
                    ->get("https://magma.esdm.go.id/v1/gunung-api/cctv/{$code}");

                if (! $response->successful()) {
                    return [];
                }

                $html = $response->body();
                preg_match_all(
                    '/<img\s+class="img-fit-cover"\s+src="data:image\/jpeg;base64,([^"]+)"[^>]*>.*?<div\s+class="card-footer[^"]*">(.*?)<\/div>/s',
                    $html,
                    $matches,
                    PREG_SET_ORDER
                );

                $parsed = [];
                foreach ($matches as $m) {
                    $label = trim(preg_replace('/\s+/', ' ', strip_tags($m[2])));
                    $parsed[] = [
                        'b64' => $m[1],
                        'label' => $label,
                    ];
                }

                return $parsed;
            } catch (\Throwable) {
                return [];
            }
        });

        $selected = $cards[$index] ?? $cards[0] ?? null;
        if (! $selected || empty($selected['b64'])) {
            return ['ok' => false, 'binary' => null, 'mime' => 'image/svg+xml', 'label' => null];
        }

        $binary = base64_decode($selected['b64'], true);
        if ($binary === false) {
            return ['ok' => false, 'binary' => null, 'mime' => 'image/svg+xml', 'label' => null];
        }

        return [
            'ok' => true,
            'binary' => $binary,
            'mime' => 'image/jpeg',
            'label' => $selected['label'] ?? null,
        ];
    }

    /**
     * Proxy an external HTTPS .m3u8 HLS playlist and rewrite segment URIs to same-origin endpoints.
     */
    public function fetchHlsPlaylist(DestinationCamera $camera): ?string
    {
        if (! $camera->is_active || $camera->provider !== 'hls_stream' || ! $this->isPublicHttpsUrl($camera->stream_url)) {
            return null;
        }

        try {
            $response = Http::timeout(8)
                ->withUserAgent('GeoTourApp/1.0')
                ->get($camera->stream_url);

            if (! $response->successful()) {
                return null;
            }

            $body = $response->body();
            if (! str_contains($body, '#EXTM3U')) {
                return null;
            }

            $lines = preg_split('/\r\n|\r|\n/', $body) ?: [];
            $rewritten = [];
            foreach ($lines as $line) {
                $trimmed = trim($line);
                if ($trimmed === '' || str_starts_with($trimmed, '#')) {
                    $rewritten[] = $line;

                    continue;
                }

                // Strip any query string when referencing relative TS segment filename
                $segName = ltrim(basename(strtok($trimmed, '?') ?: $trimmed), '/');
                if (preg_match('/^[A-Za-z0-9._-]+$/', $segName) === 1 && ! str_contains($segName, '..')) {
                    $rewritten[] = route('cctv.hls-segment', ['camera' => $camera->id, 'seg' => $segName]);
                }
            }

            return implode("\n", $rewritten)."\n";
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Proxy a single HLS MPEG-TS / fMP4 segment relative to the camera's .m3u8 base path.
     *
     * @return array{ok: bool, binary: string|null, mime: string}
     */
    public function fetchHlsSegment(DestinationCamera $camera, string $segment): array
    {
        if (
            ! $camera->is_active
            || $camera->provider !== 'hls_stream'
            || ! $this->isPublicHttpsUrl($camera->stream_url)
            || preg_match('/^[A-Za-z0-9._-]+\.(?:ts|m4s|mp4)$/i', $segment) !== 1
            || str_contains($segment, '..')
        ) {
            return ['ok' => false, 'binary' => null, 'mime' => 'application/octet-stream'];
        }

        $baseDir = substr($camera->stream_url, 0, (int) strrpos($camera->stream_url, '/') + 1);
        $segmentUrl = $baseDir.$segment;

        try {
            $response = Http::timeout(10)
                ->withUserAgent('GeoTourApp/1.0')
                ->get($segmentUrl);

            if (! $response->successful()) {
                return ['ok' => false, 'binary' => null, 'mime' => 'application/octet-stream'];
            }

            return [
                'ok' => true,
                'binary' => $response->body(),
                'mime' => str_ends_with(strtolower($segment), '.ts') ? 'video/mp2t' : 'video/mp4',
            ];
        } catch (\Throwable) {
            return ['ok' => false, 'binary' => null, 'mime' => 'application/octet-stream'];
        }
    }

    private function isPublicHttpsUrl(string $url): bool
    {
        if (! str_starts_with($url, 'https://')) {
            return false;
        }

        $host = parse_url($url, PHP_URL_HOST);
        if (! $host || in_array(strtolower($host), ['localhost', '127.0.0.1', '::1'], true)) {
            return false;
        }

        if (filter_var($host, FILTER_VALIDATE_IP)) {
            return filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false;
        }

        $ip = gethostbyname($host);
        if ($ip !== $host) {
            return filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false;
        }

        return app()->runningUnitTests();
    }

    /**
     * Check if a YouTube Live camera's video ID is still actively streaming; if ended and channel_id exists,
     * resolve the channel's active live stream automatically.
     */
    public function syncYoutubeLiveStream(DestinationCamera $camera): bool
    {
        if ($camera->provider !== 'youtube_embed') {
            return false;
        }

        if ($this->isYoutubeVideoLive($camera->stream_url)) {
            $camera->forceFill(['last_synced_at' => now()])->save();

            return true;
        }

        if (! $camera->channel_id || preg_match('/^UC[A-Za-z0-9_-]{22}$/', $camera->channel_id) !== 1) {
            return false;
        }

        try {
            $streamsHtml = Http::timeout(10)
                ->withUserAgent('Mozilla/5.0 (compatible; GeoTourApp/1.0)')
                ->get("https://www.youtube.com/channel/{$camera->channel_id}/streams");

            if (! $streamsHtml->successful()) {
                return false;
            }

            $body = $streamsHtml->body();
            preg_match_all('/"videoRenderer":\s*\{.*?"videoId":"([A-Za-z0-9_-]{11})".*?"title":\{"runs":\[\{"text":"([^"]+)"/s', $body, $matches, PREG_SET_ORDER);

            $keywords = array_filter(
                preg_split('/[^a-z0-9]+/', strtolower($camera->name)) ?: [],
                fn (string $w): bool => strlen($w) >= 4 && ! in_array($w, ['live', 'cctv', 'badan', 'geologi', 'pvmbg', 'bpbd', 'jitv', 'pemda', 'koridor'], true)
            );

            $bestVid = null;
            $bestScore = -1;
            foreach (array_slice($matches, 0, 15) as $m) {
                $candidateUrl = 'https://www.youtube.com/watch?v='.$m[1];
                if (! $this->isYoutubeVideoLive($candidateUrl)) {
                    continue;
                }

                $titleLower = strtolower($m[2]);
                $score = 0;
                foreach ($keywords as $kw) {
                    if (str_contains($titleLower, $kw)) {
                        $score++;
                    }
                }

                if ($score > $bestScore) {
                    $bestScore = $score;
                    $bestVid = $m[1];
                }
            }

            if ($bestVid === null) {
                return false;
            }

            $camera->forceFill([
                'stream_url' => 'https://www.youtube.com/watch?v='.$bestVid,
                'last_synced_at' => now(),
            ])->save();

            return true;
        } catch (\Throwable) {
            return false;
        }
    }

    private function isYoutubeVideoLive(string $url): bool
    {
        if (preg_match('~(?:youtube\.com/(?:watch\?v=|embed/|live/)|youtu\.be/)([A-Za-z0-9_-]{11})~', $url, $m) !== 1) {
            return false;
        }

        try {
            $res = Http::timeout(8)
                ->withUserAgent('Mozilla/5.0 (compatible; GeoTourApp/1.0)')
                ->get('https://www.youtube.com/watch?v='.$m[1]);

            if (! $res->successful()) {
                return false;
            }

            $html = $res->body();

            return str_contains($html, '"isLive":true') || str_contains($html, '"isLiveNow":true');
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * Safely fetch a public HTTPS image snapshot (with SSRF guard blocking private/local IPs).
     *
     * @return array{ok: bool, binary: string|null, mime: string, label: string|null}
     */
    private function fetchDirectSnapshot(string $url): array
    {
        if (! $this->isPublicHttpsUrl($url)) {
            return ['ok' => false, 'binary' => null, 'mime' => 'image/svg+xml', 'label' => null];
        }

        return Cache::remember('cctv:direct:'.md5($url), now()->addSeconds(45), function () use ($url) {
            try {
                $response = Http::timeout(6)->withUserAgent('GeoTourApp/1.0')->get($url);
                $mime = (string) $response->header('Content-Type');
                if (! $response->successful() || ! str_starts_with($mime, 'image/')) {
                    return ['ok' => false, 'binary' => null, 'mime' => 'image/svg+xml', 'label' => null];
                }

                return [
                    'ok' => true,
                    'binary' => $response->body(),
                    'mime' => explode(';', $mime)[0],
                    'label' => null,
                ];
            } catch (\Throwable) {
                return ['ok' => false, 'binary' => null, 'mime' => 'image/svg+xml', 'label' => null];
            }
        });
    }
}
