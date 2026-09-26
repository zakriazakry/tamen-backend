<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Services\NotificationService;
use App\Support\ApiResponse;
use Illuminate\Http\Request;

class SettingController extends Controller
{
    public function __construct(private NotificationService $notify) {}

    public function index(Request $request)
    {
        return ApiResponse::success($this->payload());
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'settings' => ['required', 'array'],
            'settings.*' => ['nullable'],
        ]);

        $before = [];
        $after = [];

        foreach ($validated['settings'] as $key => $value) {
            if (! array_key_exists($key, Setting::DEFINITIONS)) {
                continue;
            }

            $definition = Setting::DEFINITIONS[$key];

            $value = match ($definition['type']) {
                'int' => $value === null || $value === '' ? null : (int) $value,
                'float' => $value === null || $value === '' ? null : (float) $value,
                'bool' => filter_var($value, FILTER_VALIDATE_BOOLEAN),
                default => $value === null ? null : (string) $value,
            };

            $before[$key] = Setting::get($key);
            Setting::put($key, $value, $request->user('admin')->id);
            $after[$key] = Setting::get($key);
        }

        $this->notify->audit('settings.updated', null, $before, $after);

        return ApiResponse::success($this->payload(), 'تم حفظ الإعدادات');
    }

    /**
     * Merge stored values over the canonical defaults so the UI can render
     * every setting even before it was ever saved.
     */
    private function payload(): array
    {
        $stored = Setting::query()->pluck('value', 'key')->all();

        $items = [];

        foreach (Setting::DEFINITIONS as $key => $definition) {
            $items[] = [
                'key' => $key,
                'label_ar' => $definition['label_ar'],
                'type' => $definition['type'],
                'group' => $definition['group'],
                'value' => array_key_exists($key, $stored)
                    ? Setting::get($key)
                    : $definition['default'],
            ];
        }

        return ['settings' => $items];
    }
}
