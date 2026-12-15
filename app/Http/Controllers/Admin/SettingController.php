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

        $all = $this->settings->all();
        $values = [];

        foreach (SettingsSchema::keysFor($group) as $key) {
            if (array_key_exists($key, $all)) {
                $values[$key] = $all[$key];
            }
        }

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
            // PHP turns dots in form field names into underscores.
            $field = str_replace('.', '_', $key);

            if (in_array($key, $switches, true)) {
                $updates[$key] = $request->boolean($field);
                continue;
            }

            if ($request->has($field)) {
                $updates[$key] = $request->input($field);
            }
        }

        $this->settings->setMany($updates);

        \App\Models\ActivityLog::record('settings.updated', __('admin.settings_saved'), null, ['group' => $group]);

        return back()->with('success', __('admin.settings_saved'));
    }
}
