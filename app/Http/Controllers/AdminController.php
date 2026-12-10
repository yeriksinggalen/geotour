<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Role;
use App\Models\Setting;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\SpatialAnalysisService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class AdminController extends Controller
{
    public function __construct(
        private readonly AuditLogger $audit,
    ) {}

    public function users(): View
    {
        $users = User::query()->with('role')->orderBy('id')->paginate(15);
        $roles = Role::query()->orderBy('id')->get();

        return view('admin.users', compact('users', 'roles'));
    }

    public function storeUser(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'role_id' => ['required', 'exists:roles,id'],
            'password' => ['required', 'string', 'min:8'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $user = User::query()->create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'role_id' => $validated['role_id'],
            'password' => Hash::make($validated['password']),
            'is_active' => $request->boolean('is_active', true),
        ]);

        $this->audit->log($request->user(), 'user.created', 'user', $user->id, [
            'email' => $user->email,
            'role_id' => $user->role_id,
        ]);

        return back()->with('status', "Pengguna '{$user->name}' berhasil ditambahkan.");
    }

    public function updateUser(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'role_id' => ['required', 'exists:roles,id'],
            'is_active' => ['required', 'boolean'],
        ]);

        if ($user->id === $request->user()->id && ! (bool) $validated['is_active']) {
            return back()->withErrors(['user' => 'Administrator tidak dapat menonaktifkan akun sendiri.']);
        }

        $user->update($validated);

        $this->audit->log($request->user(), 'user.updated', 'user', $user->id, [
            'role_id' => $user->role_id,
            'is_active' => $user->is_active,
        ]);

        return back()->with('status', "Peran dan status '{$user->name}' berhasil diperbarui.");
    }

    public function settings(): View
    {
        $ahpCriteria = Setting::getValue('ahp_default_criteria', SpatialAnalysisService::defaultCriteria());
        $capacityDefaults = Setting::getValue('carrying_capacity_defaults', [
            'area_per_visitor_sqm' => 25,
            'rotation_factor' => 2.0,
            'conservation_buffer_km' => 0.5,
            'warning_ratio' => 0.85,
        ]);
        $mapCenter = Setting::getValue('map_default_center', [
            'lat' => -7.95,
            'lng' => 113.55,
            'zoom' => 9,
        ]);

        return view('admin.settings', compact('ahpCriteria', 'capacityDefaults', 'mapCenter'));
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'area_per_visitor_sqm' => ['required', 'numeric', 'min:1', 'max:500'],
            'rotation_factor' => ['required', 'numeric', 'min:0.5', 'max:10'],
            'conservation_buffer_km' => ['required', 'numeric', 'min:0.05', 'max:25'],
            'warning_ratio' => ['required', 'numeric', 'min:0.5', 'max:1.0'],
            'map_lat' => ['required', 'numeric', 'between:-90,90'],
            'map_lng' => ['required', 'numeric', 'between:-180,180'],
            'map_zoom' => ['required', 'integer', 'between:2,18'],
        ]);

        Setting::query()->updateOrCreate(
            ['key' => 'carrying_capacity_defaults'],
            [
                'value_json' => [
                    'area_per_visitor_sqm' => (float) $validated['area_per_visitor_sqm'],
                    'rotation_factor' => (float) $validated['rotation_factor'],
                    'conservation_buffer_km' => (float) $validated['conservation_buffer_km'],
                    'warning_ratio' => (float) $validated['warning_ratio'],
                ],
                'updated_by' => $request->user()->id,
            ]
        );

        Setting::query()->updateOrCreate(
            ['key' => 'map_default_center'],
            [
                'value_json' => [
                    'lat' => (float) $validated['map_lat'],
                    'lng' => (float) $validated['map_lng'],
                    'zoom' => (int) $validated['map_zoom'],
                ],
                'updated_by' => $request->user()->id,
            ]
        );

        $this->audit->log($request->user(), 'settings.updated', 'setting', null, [
            'keys' => ['carrying_capacity_defaults', 'map_default_center'],
        ]);

        return back()->with('status', 'Konfigurasi sistem berhasil disimpan.');
    }

    public function auditLogs(Request $request): View
    {
        $actionFilter = trim((string) $request->query('action', ''));

        $logs = AuditLog::query()
            ->with('user.role')
            ->when($actionFilter !== '', fn ($q) => $q->where('action', 'like', "%{$actionFilter}%"))
            ->latest('occurred_at')
            ->paginate(20)
            ->withQueryString();

        return view('admin.audit-logs', compact('logs', 'actionFilter'));
    }
}
