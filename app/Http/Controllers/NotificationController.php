<?php

namespace App\Http\Controllers;

use App\Models\NotificationRead;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function markRead(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'notification_keys' => ['nullable', 'array', 'max:50'],
            'notification_keys.*' => ['string', 'max:120'],
            'notification_key' => ['nullable', 'string', 'max:120'],
        ]);

        $keys = collect($validated['notification_keys'] ?? []);
        if (! empty($validated['notification_key'])) {
            $keys->push($validated['notification_key']);
        }

        $now = now();
        $rows = $keys
            ->filter()
            ->unique()
            ->map(fn (string $key): array => [
                'user_id' => $request->user()->id,
                'notification_key' => $key,
                'read_at' => $now,
            ])
            ->values()
            ->all();

        if ($rows !== []) {
            NotificationRead::query()->upsert($rows, ['user_id', 'notification_key'], ['read_at']);
        }

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'marked' => count($rows)]);
        }

        return back()->with('status', 'Notifikasi ditandai sudah dibaca.');
    }
}
