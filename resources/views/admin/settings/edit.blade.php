@extends('layouts.admin')

@section('title', __('settings.title'))

@section('content')
    <x-admin.page-header :title="__('settings.title')" :description="__('settings.intro')" />

    <div class="grid gap-6 lg:grid-cols-[220px_1fr]">
        <nav class="admin-card h-fit p-2">
            @foreach($groups as $key => $item)
                <a href="{{ route('admin.settings.edit', $key) }}"
                   class="flex items-center gap-2 rounded-lg px-3 py-2 text-sm {{ $group === $key ? 'bg-stone-900 text-white' : 'text-stone-600 hover:bg-stone-100' }}">
                    <x-icon name="settings" :size="15" /> {{ $item['label'] }}
                </a>
            @endforeach
        </nav>

        <form method="POST" action="{{ route('admin.settings.update', $group) }}" class="admin-card p-6">
            @csrf
            @method('PUT')

            <h2 class="text-lg font-semibold">{{ $definition['label'] }}</h2>

            <div class="mt-5 grid gap-5 sm:grid-cols-2">
                @foreach($definition['fields'] ?? [] as $field)
                    @php($name = str_replace('.', '_', $field['key']))
                    <div class="{{ in_array($field['type'], ['textarea']) ? 'sm:col-span-2' : '' }}">
                        <label class="admin-label" for="{{ $field['key'] }}">{{ $field['label'] }}</label>
                        @if($field['type'] === 'select')
                            <select id="{{ $field['key'] }}" name="{{ $name }}" class="admin-input">
                                @foreach($field['options'] as $value => $label)
                                    <option value="{{ $value }}" @selected(($values[$field['key']] ?? null) == $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        @elseif($field['type'] === 'number')
                            <input id="{{ $field['key'] }}" type="number" step="{{ $field['step'] ?? '1' }}"
                                   min="{{ $field['min'] ?? 0 }}" max="{{ $field['max'] ?? 999999 }}"
                                   name="{{ $name }}" class="admin-input"
                                   value="{{ old($name, $values[$field['key']] ?? '') }}">
                        @else
                            <input id="{{ $field['key'] }}" type="{{ $field['type'] ?? 'text' }}" name="{{ $name }}"
                                   class="admin-input" value="{{ old($name, $values[$field['key']] ?? '') }}"
                                   @if(!empty($field['required'])) required @endif>
                        @endif
                        @if(!empty($field['hint']))
                            <p class="mt-1 text-xs text-stone-500">{{ $field['hint'] }}</p>
                        @endif
                    </div>
                @endforeach

                @foreach($definition['textareas'] ?? [] as $field)
                    @php($name = str_replace('.', '_', $field['key']))
                    <div class="sm:col-span-2">
                        <label class="admin-label" for="{{ $field['key'] }}">{{ $field['label'] }}</label>
                        <textarea id="{{ $field['key'] }}" name="{{ $name }}" rows="{{ $field['rows'] ?? 3 }}"
                                  class="admin-input">{{ old($name, $values[$field['key']] ?? '') }}</textarea>
                        @if(!empty($field['hint']))
                            <p class="mt-1 text-xs text-stone-500">{{ $field['hint'] }}</p>
                        @endif
                    </div>
                @endforeach
            </div>

            @if(!empty($definition['switches']))
                <div class="mt-6 space-y-3 border-t border-stone-200 pt-5">
                    @foreach($definition['switches'] as $switch)
                        @php($switchName = str_replace('.', '_', $switch['key']))
                        <label class="flex items-start gap-3 text-sm">
                            <input type="hidden" name="{{ $switchName }}" value="0">
                            <input type="checkbox" name="{{ $switchName }}" value="1"
                                   @checked((bool) ($values[$switch['key']] ?? false))
                                   class="mt-0.5 rounded border-stone-300 text-stone-900 focus:ring-stone-900">
                            <span>
                                <span class="font-medium">{{ $switch['label'] }}</span>
                                @if(!empty($switch['hint']))
                                    <span class="block text-xs text-stone-500">{{ $switch['hint'] }}</span>
                                @endif
                            </span>
                        </label>
                    @endforeach
                </div>
            @endif

            @if($group === 'currency')
                <p class="mt-5 rounded-lg bg-stone-50 p-3 text-sm">
                    {{ __('admin.format_preview') }}: <strong>{{ money(1234.5) }}</strong>
                </p>
            @endif

            <div class="mt-6">
                <button type="submit" class="admin-btn-primary">{{ __('settings.save') }}</button>
            </div>
        </form>
    </div>
@endsection
