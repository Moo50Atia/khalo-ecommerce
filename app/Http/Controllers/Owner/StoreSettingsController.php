<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\StoreSetting;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class StoreSettingsController extends Controller
{
    public function index(Request $request)
    {
        $settings = StoreSetting::query()->orderBy('group')->orderBy('key')->get();

        if ($request->expectsJson()) {
            return response()->json(['settings' => $settings]);
        }

        return view('admin.owner.settings.index', compact('settings'));
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'settings' => ['required', 'array'],
            'settings.*.key' => ['required', 'string', 'max:100'],
            'settings.*.value' => ['nullable', 'string', 'max:2000'],
            'settings.*.group' => ['nullable', 'string', 'max:60'],
        ]);

        foreach ($validated['settings'] as $item) {
            StoreSetting::query()->updateOrCreate(
                ['key' => $item['key']],
                [
                    'value' => $item['value'] ?? null,
                    'group' => $item['group'] ?? 'general',
                    'updated_by' => Auth::id(),
                ],
            );
        }

        ActivityLog::query()->create([
            'log_type' => 'store_settings',
            'event' => 'owner_updated_settings',
            'trackable_type' => User::class,
            'trackable_id' => (int) Auth::id(),
            'causer_type' => User::class,
            'causer_id' => Auth::id(),
            'properties' => ['description' => 'Owner updated store settings ('.count($validated['settings']).' keys)'],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Store settings updated.']);
        }

        return redirect()->route('admin.owner.settings.index')->with('success', 'تم حفظ إعدادات المتجر بنجاح.');
    }
}
