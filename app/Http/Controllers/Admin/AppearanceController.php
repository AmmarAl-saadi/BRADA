<?php

namespace App\Http\Controllers\Admin;

use App\Services\MediaService;
use App\Services\SettingService;
use App\Services\ThemeService;
use Illuminate\Http\Request;

class AppearanceController
{
    public const EDITABLE = [
        'primary', 'primary_fg', 'secondary', 'secondary_fg', 'accent', 'accent_fg',
        'bg', 'text', 'muted', 'border', 'canvas',
    ];

    public function __construct(protected SettingService $settings) {}

    public function index()
    {
        $draft = $this->settings->get('branding.draft');

        return view('admin.appearance.index', [
            'presets' => ThemeService::PRESETS,
            'colors' => ThemeService::COLORS,
            'fonts' => ThemeService::FONTS,
            'values' => $draft ?: app(ThemeService::class)->values() + [
                'radius' => $this->settings->get('branding.radius'),
                'font_heading' => $this->settings->get('branding.font_heading'),
                'font_body' => $this->settings->get('branding.font_body'),
                'button_style' => $this->settings->get('branding.button_style'),
                'header_layout' => $this->settings->get('branding.header_layout'),
            ],
            'site' => $this->settings->group('site'),
            'hasDraft' => $draft !== null,
            'publishedAt' => $this->settings->get('theme.published_at'),
        ]);
    }

    public function update(Request $request, MediaService $media)
    {
        $data = $request->validate([
            'primary' => ['required', 'string', 'max:9'],
            'primary_fg' => ['required', 'string', 'max:9'],
            'secondary' => ['required', 'string', 'max:9'],
            'secondary_fg' => ['required', 'string', 'max:9'],
            'accent' => ['required', 'string', 'max:9'],
            'accent_fg' => ['required', 'string', 'max:9'],
            'bg' => ['required', 'string', 'max:9'],
            'text' => ['required', 'string', 'max:9'],
            'muted' => ['required', 'string', 'max:9'],
            'border' => ['required', 'string', 'max:9'],
            'canvas' => ['required', 'string', 'max:9'],
            'radius' => ['required', 'string', 'max:12'],
            'font_heading' => ['required', 'string', 'max:60'],
            'font_body' => ['required', 'string', 'max:60'],
            'button_style' => ['required', 'in:square,rounded,pill'],
            'header_layout' => ['required', 'in:left,center'],
            'site_name' => ['required', 'string', 'max:80'],
            'tagline' => ['nullable', 'string', 'max:120'],
            'logo' => ['nullable', 'image', 'max:4096'],
            'logo_dark' => ['nullable', 'image', 'max:4096'],
            'favicon' => ['nullable', 'image', 'max:1024'],
        ]);

        $branding = collect(self::EDITABLE)
            ->mapWithKeys(fn ($key) => [$key => $data[$key]])
            ->merge(collect(['radius', 'font_heading', 'font_body', 'button_style', 'header_layout'])
                ->mapWithKeys(fn ($key) => [$key => $data[$key]]))
            ->all();

        $site = [
            'site.name' => $data['site_name'],
            'site.tagline' => $data['tagline'] ?? null,
        ];

        foreach (['logo', 'logo_dark', 'favicon'] as $field) {
            if ($request->hasFile($field)) {
                $site['site.'.$field] = $media->upload($request->file($field), $data['site_name'])->path;
            }
        }

        $this->settings->set('branding.draft', $branding);
        $this->settings->setMany($site);

        \App\Models\ActivityLog::record('appearance.draft', __('admin.appearance_draft_saved'));

        return back()->with('success', __('admin.appearance_draft_saved'));
    }

    public function publish()
    {
        $draft = $this->settings->get('branding.draft');

        if (! $draft) {
            return back()->with('warning', __('admin.appearance_no_draft'));
        }

        $values = [];

        foreach ($draft as $key => $value) {
            $values['branding.'.$key] = $value;
        }

        $values['theme.published_at'] = now()->toDateTimeString();
        $this->settings->setMany($values);
        $this->settings->set('branding.draft', null);

        \App\Models\ActivityLog::record('appearance.published', __('admin.appearance_published'));

        return back()->with('success', __('admin.appearance_published'));
    }

    public function preset(Request $request)
    {
        $data = $request->validate(['preset' => ['required', 'string']]);
        $preset = ThemeService::PRESETS[$data['preset']] ?? null;

        abort_unless($preset, 404);

        $this->settings->set('branding.draft', $preset['values']);

        return back()->with('success', __('admin.preset_applied'));
    }

    public function reset()
    {
        $defaults = app(SettingService::class)->defaults();

        $this->settings->set('branding.draft', collect(self::EDITABLE)
            ->mapWithKeys(fn ($key) => [$key => $defaults['branding.'.$key]])
            ->all());

        return back()->with('success', __('admin.appearance_reset'));
    }
}
