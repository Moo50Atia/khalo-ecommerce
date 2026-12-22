<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\StoreSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class StoreSettingsController extends Controller
{
    public function index()
    {
        $settings = StoreSetting::query()->orderBy('group')->orderBy('key')->get();

        return response()->json(['settings' => $settings]);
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

        return response()->json(['message' => 'Store settings updated.']);
    }
}
