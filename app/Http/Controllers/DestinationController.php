<?php

namespace App\Http\Controllers;

use App\Models\Destination;
use App\Models\SpatialFeature;
use App\Models\VisitObservation;
use App\Services\AuditLogger;
use App\Services\CctvFeedService;
use App\Services\GeoJsonValidator;
use App\Services\ImageOptimizer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DestinationController extends Controller
{
    public function __construct(
        private readonly GeoJsonValidator $geoJson,
        private readonly AuditLogger $audit,
        private readonly ImageOptimizer $images,
    ) {}

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $type = $request->query('type');

        $destinations = Destination::query()
            ->withCount(['spatialFeatures', 'analysisRuns', 'spatialPlans', 'monitoringRecords'])
            ->when($search !== '', fn ($q) => $q->where(function ($sub) use ($search) {
                $sub->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%");
            }))
            ->when($type, fn ($q) => $q->where('type', $type))
            ->latest()
            ->paginate(9)
            ->withQueryString();

        return view('destinations.index', compact('destinations', 'search', 'type'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:40', 'unique:destinations,code'],
            'name' => ['required', 'string', 'max:160'],
            'type' => ['required', Rule::in(['natural', 'cultural', 'ecotourism', 'marine', 'agrotourism', 'heritage'])],
            'description' => ['nullable', 'string'],
            'cover_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
            'status' => ['required', Rule::in(['active', 'inactive', 'restricted', 'draft'])],
            'source' => ['required', 'string', 'max:60'],
            'is_simulation' => ['nullable', 'boolean'],
        ]);

        $coverPath = null;
        if ($request->hasFile('cover_image')) {
            $coverPath = $this->images->storeDestinationCover($request->file('cover_image'));
        }

        $destination = Destination::query()->create([
            'code' => $validated['code'],
            'name' => $validated['name'],
            'type' => $validated['type'],
            'description' => $validated['description'] ?? null,
            'cover_image' => $coverPath,
            'status' => $validated['status'],
            'source' => $validated['source'],
            'is_simulation' => $request->boolean('is_simulation'),
            'created_by' => $request->user()->id,
        ]);

        WebGisController::invalidateCache();

        $this->audit->log($request->user(), 'destination.created', 'destination', $destination->id, [
            'code' => $destination->code,
            'is_simulation' => $destination->is_simulation,
        ]);

        return redirect()
            ->route('destinations.show', $destination)
            ->with('status', "Destinasi '{$destination->name}' berhasil ditambahkan.");
    }

    public function show(Destination $destination): View
    {
        $destination->load([
            'creator',
            'spatialFeatures' => fn ($q) => $q->latest(),
            'visitObservations' => fn ($q) => $q->with('recorder')->latest('observed_at')->limit(15),
            'analysisRuns' => fn ($q) => $q->with('creator')->latest('run_at')->limit(5),
            'spatialPlans' => fn ($q) => $q->with(['decision', 'creator'])->latest()->limit(5),
            'monitoringRecords' => fn ($q) => $q->with('recorder')->latest('observed_at')->limit(10),
            'cameras' => fn ($q) => $q->orderByDesc('is_featured')->orderBy('id'),
        ]);

        $referenceFeature = $destination->spatialFeatures->firstWhere('feature_type', 'attraction_point')
            ?? $destination->spatialFeatures->first();

        $pickerCenter = ($referenceFeature ? $this->geoJson->centroid($referenceFeature->geometry_json) : null)
            ?? ['lat' => -7.95, 'lng' => 113.55];

        $magmaStations = CctvFeedService::MAGMA_STATIONS;

        return view('destinations.show', compact('destination', 'pickerCenter', 'magmaStations'));
    }

    public function update(Request $request, Destination $destination): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'type' => ['required', Rule::in(['natural', 'cultural', 'ecotourism', 'marine', 'agrotourism', 'heritage'])],
            'description' => ['nullable', 'string'],
            'cover_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
            'status' => ['required', Rule::in(['active', 'inactive', 'restricted', 'draft'])],
            'source' => ['required', 'string', 'max:60'],
            'is_simulation' => ['nullable', 'boolean'],
        ]);

        $coverPath = $destination->cover_image;
        if ($request->hasFile('cover_image')) {
            $this->images->deleteDestinationCover($coverPath);
            $coverPath = $this->images->storeDestinationCover($request->file('cover_image'));
        }

        $destination->update([
            'name' => $validated['name'],
            'type' => $validated['type'],
            'description' => $validated['description'] ?? null,
            'cover_image' => $coverPath,
            'status' => $validated['status'],
            'source' => $validated['source'],
            'is_simulation' => $request->boolean('is_simulation'),
        ]);

        WebGisController::invalidateCache();

        $this->audit->log($request->user(), 'destination.updated', 'destination', $destination->id, [
            'status' => $destination->status,
        ]);

        return back()->with('status', 'Data destinasi berhasil diperbarui.');
    }

    public function storeFeature(Request $request, Destination $destination): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'feature_type' => ['required', Rule::in(['boundary', 'attraction_point', 'access_road', 'facility', 'conservation_zone', 'buffer_zone'])],
            'geometry_raw' => ['required', 'string'],
            'crs' => ['required', Rule::in(GeoJsonValidator::VALID_CRS)],
            'source' => ['required', 'string', 'max:60'],
            'daily_capacity' => ['nullable', 'numeric', 'min:1'],
            'attraction_rating' => ['nullable', 'numeric', 'min:1', 'max:9'],
            'infrastructure_rating' => ['nullable', 'numeric', 'min:1', 'max:9'],
            'is_protected' => ['nullable', 'boolean'],
        ]);

        $decoded = json_decode($validated['geometry_raw'], true);
        if (! is_array($decoded)) {
            return back()->withErrors(['geometry_raw' => 'Format JSON geometri GeoJSON tidak valid.'])->withInput();
        }

        $geometry = $this->geoJson->validate($decoded, $validated['crs'], $destination->is_simulation);

        $isProtected = $request->boolean('is_protected')
            || in_array($validated['feature_type'], ['conservation_zone', 'buffer_zone'], true);

        $attributes = array_filter([
            'daily_capacity' => $validated['daily_capacity'] ?? null,
            'attraction_rating' => $validated['attraction_rating'] ?? null,
            'infrastructure_rating' => $validated['infrastructure_rating'] ?? null,
            'is_protected' => $isProtected,
            'restriction_status' => $validated['feature_type'] === 'conservation_zone' ? 'prohibited' : ($isProtected ? 'conditional' : 'unrestricted'),
        ], fn ($v) => $v !== null);

        $feature = SpatialFeature::query()->create([
            'destination_id' => $destination->id,
            'name' => $validated['name'],
            'feature_type' => $validated['feature_type'],
            'geometry_json' => $geometry,
            'attributes_json' => $attributes,
            'source' => $validated['source'],
            'crs' => $validated['crs'],
            'validation_status' => 'valid',
        ]);

        WebGisController::invalidateCache();
        Cache::forget('dashboard:summary');

        $this->audit->log($request->user(), 'spatial_feature.created', 'spatial_feature', $feature->id, [
            'destination_id' => $destination->id,
            'feature_type' => $feature->feature_type,
        ]);

        return back()->with('status', "Fitur spasial '{$feature->name}' berhasil divalidasi dan disimpan.");
    }

    public function destroyFeature(Request $request, SpatialFeature $feature): RedirectResponse
    {
        $destinationId = $feature->destination_id;
        $featureName = $feature->name;
        $featureId = $feature->id;

        $feature->delete();
        WebGisController::invalidateCache();

        $this->audit->log($request->user(), 'spatial_feature.deleted', 'spatial_feature', $featureId, [
            'destination_id' => $destinationId,
            'name' => $featureName,
        ]);

        return back()->with('status', "Fitur spasial '{$featureName}' berhasil dihapus.");
    }

    public function storeVisit(Request $request, Destination $destination): RedirectResponse
    {
        $validated = $request->validate([
            'observed_at' => ['required', 'date'],
            'visitor_count' => ['required', 'integer', 'min:0'],
            'period_type' => ['required', Rule::in(['daily', 'weekly', 'monthly', 'seasonal'])],
            'source' => ['required', 'string', 'max:60'],
        ]);

        $visit = VisitObservation::query()->create([
            ...$validated,
            'destination_id' => $destination->id,
            'recorded_by' => $request->user()->id,
        ]);

        Cache::forget('dashboard:summary');

        $this->audit->log($request->user(), 'visit_observation.created', 'visit_observation', $visit->id, [
            'destination_id' => $destination->id,
            'visitor_count' => $visit->visitor_count,
        ]);

        return back()->with('status', 'Observasi kunjungan berhasil dicatat.');
    }
}
