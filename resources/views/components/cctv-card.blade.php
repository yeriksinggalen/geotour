@props([
    'camera',
    'showDestination' => false,
    'canDelete' => false,
])

<article class="bg-white rounded-2xl border border-slate-200 overflow-hidden shadow-xs flex flex-col">
    <div class="relative h-48 bg-slate-950">
        @if($camera->provider === 'youtube_embed' && $camera->youtubeEmbedUrl())
            <iframe
                src="{{ $camera->youtubeEmbedUrl() }}"
                title="Live CCTV {{ $camera->name }}"
                allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                loading="lazy"
                allowfullscreen
                class="w-full h-full border-0"
            ></iframe>
        @elseif($camera->provider === 'hls_stream')
            <video
                data-hls-src="{{ route('cctv.hls', $camera) }}"
                controls
                autoplay
                muted
                playsinline
                preload="metadata"
                aria-label="Live Video CCTV {{ $camera->name }}"
                class="w-full h-full object-cover bg-slate-950"
            ></video>
        @else
            <img
                src="{{ route('cctv.snapshot', $camera) }}"
                data-cctv-snapshot="{{ route('cctv.snapshot', $camera) }}"
                alt="Snapshot CCTV {{ $camera->name }}"
                width="640"
                height="360"
                loading="lazy"
                decoding="async"
                class="w-full h-full object-cover"
            >
        @endif

        <span class="pointer-events-none absolute top-2.5 left-2.5 inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full bg-slate-950/80 text-white text-[10px] font-semibold backdrop-blur-xs">
            <span class="h-2 w-2 rounded-full {{ $camera->isLiveVideo() ? 'bg-emerald-400 animate-pulse' : 'bg-amber-400' }}"></span>
            {{ $camera->isLiveVideo() ? 'LIVE VIDEO' : 'SNAPSHOT' }}
        </span>

        @if($camera->source_code)
            <span class="pointer-events-none absolute top-2.5 right-2.5 px-2 py-0.5 rounded-full bg-white/90 text-slate-900 text-[10px] font-mono font-bold">
                {{ $camera->source_code }}
            </span>
        @endif
    </div>

    <div class="p-3.5 flex items-center justify-between gap-2 text-xs bg-white">
        <div class="min-w-0">
            <div class="font-bold text-slate-900 truncate">{{ $camera->name }}</div>
            @if($showDestination && $camera->destination)
                <a href="{{ route('destinations.show', $camera->destination_id) }}" class="text-[#9A4512] hover:underline truncate block">
                    {{ $camera->destination->name }}
                </a>
            @else
                <div class="text-slate-500 truncate">{{ $camera->providerLabel() }}</div>
            @endif
        </div>

        <div class="flex items-center gap-2 shrink-0">
            <a href="{{ $camera->stream_url }}" target="_blank" rel="noopener noreferrer" class="px-2.5 py-1 rounded-lg border border-slate-200 text-slate-600 hover:bg-slate-50 font-medium">
                Sumber &nearr;
            </a>
            @if($canDelete)
                @if($camera->provider === 'youtube_embed' && $camera->channel_id)
                    <form method="POST" action="{{ route('cctv.sync', $camera) }}">
                        @csrf
                        <button type="submit" class="px-2 py-1 rounded-lg border border-emerald-200 bg-emerald-50 text-emerald-800 hover:bg-emerald-100 font-semibold" title="Verifikasi & segarkan link YouTube Live dari kanal resmi">
                            Cek Live
                        </button>
                    </form>
                @endif
                <form method="POST" action="{{ route('cameras.destroy', $camera) }}">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="text-red-700 hover:underline font-semibold">Hapus</button>
                </form>
            @endif
        </div>
    </div>
</article>
