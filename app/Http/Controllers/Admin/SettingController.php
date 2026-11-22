<?php

namespace App\Http\Controllers\Admin;

use App\Services\SettingService;
use App\Support\SettingsSchema;
use Illuminate\Http\Request;

class SettingController
{
    public function __construct(protected SettingService $settings) {}

    public function edit(string $group)
    {
        $groups = SettingsSchema::groups();

        abort_unless(array_key_exists($group, $groups), 404);

        $values = collect($this->settings->all())
            ->filter(fn ($value, $key) => str_starts_with($key, $group.'.') || $this->belongsToGroup($key, $group))
            ->all();

        return view('admin.settings.edit', [
            'group' => $group,
            'definition' => $groups[$group],
            'groups' => $groups,
            'values' => $values,
        ]);
    }

    public function update(Request $request, string $group)
    {
        $groups = SettingsSchema::groups();
        abort_unless(array_key_exists($group, $groups), 404);

        $keys = SettingsSchema::keysFor($group);
        $switches = collect($groups[$group]['switches'] ?? [])->pluck('key')->all();
        $updates = [];

        foreach ($keys as $key) {
            if (in_array($key, $switches, true)) {
                $updates[$key] = $request->boolean($key);
                continue;
            }

            if ($request->has($key)) {
                $updates[$key] = $request->input($key);
            }
        }

        $this->settings->setMany($updates);

        \App\Models\ActivityLog::record('settings.updated', __('admin.settings_saved'), null, ['group' => $group]);

        return back()->with('success', __('admin.settings_saved'));
    }

    protected function belongsToGroup(string $key, string $group): bool
    {
        // Social links live under the `site` group but have their own screen.
        return $group === 'social' && str_starts_with($key, 'site.socials.');
    }
}
