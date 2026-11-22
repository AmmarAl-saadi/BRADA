@props(['name' => 'arrow-right', 'size' => 20, 'stroke' => 1.5])

@php
    $paths = [
        'search' => '<circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>',
        'bag' => '<path d="M6 7h12l1 13H5L6 7Z"/><path d="M9 7V5a3 3 0 0 1 6 0v2"/>',
        'heart' => '<path d="M12 20s-7-4.35-7-9a4 4 0 0 1 7-2.65A4 4 0 0 1 19 11c0 4.65-7 9-7 9Z"/>',
        'user' => '<circle cx="12" cy="8" r="3.5"/><path d="M5 20c1.5-3.5 4-5 7-5s5.5 1.5 7 5"/>',
        'menu' => '<path d="M4 7h16M4 12h16M4 17h16"/>',
        'close' => '<path d="m6 6 12 12M18 6 6 18"/>',
        'chevron-down' => '<path d="m6 9 6 6 6-6"/>',
        'chevron-right' => '<path d="m9 6 6 6-6 6"/>',
        'chevron-left' => '<path d="m15 6-6 6 6 6"/>',
        'arrow-right' => '<path d="M4 12h15m0 0-5-5m5 5-5 5"/>',
        'plus' => '<path d="M12 5v14M5 12h14"/>',
        'minus' => '<path d="M5 12h14"/>',
        'trash' => '<path d="M4 7h16M9 7V4h6v3M6 7l1 13h10l1-13"/>',
        'check' => '<path d="m5 13 4 4L19 7"/>',
        'star' => '<path d="m12 4 2.4 4.9 5.4.8-3.9 3.8.9 5.4-4.8-2.6-4.8 2.6.9-5.4L4.2 9.7l5.4-.8L12 4Z"/>',
        'truck' => '<path d="M3 16V6h11v10M14 9h4l3 3v4h-3"/><circle cx="7" cy="18" r="1.6"/><circle cx="17" cy="18" r="1.6"/>',
        'refresh' => '<path d="M20 11a8 8 0 1 0-2.3 5.7M20 5v6h-6"/>',
        'shield' => '<path d="M12 3l7 3v6c0 4.5-3 7.5-7 9-4-1.5-7-4.5-7-9V6l7-3Z"/><path d="m9 12 2 2 4-4"/>',
        'mail' => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/>',
        'phone' => '<path d="M5 4h4l2 5-3 2a12 12 0 0 0 5 5l2-3 5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2Z"/>',
        'pin' => '<path d="M12 21s7-6.2 7-11a7 7 0 1 0-14 0c0 4.8 7 11 7 11Z"/><circle cx="12" cy="10" r="2.5"/>',
        'instagram' => '<rect x="4" y="4" width="16" height="16" rx="4"/><circle cx="12" cy="12" r="3.4"/><circle cx="17" cy="7" r=".8" fill="currentColor" stroke="none"/>',
        'facebook' => '<path d="M15 4h-2a4 4 0 0 0-4 4v3H6v4h3v5h4v-5h3l1-4h-4V8a1 1 0 0 1 1-1h3V4Z"/>',
        'grid' => '<rect x="4" y="4" width="7" height="7" rx="1"/><rect x="13" y="4" width="7" height="7" rx="1"/><rect x="4" y="13" width="7" height="7" rx="1"/><rect x="13" y="13" width="7" height="7" rx="1"/>',
        'layout' => '<rect x="3" y="4" width="18" height="16" rx="2"/><path d="M3 9h18M9 9v11"/>',
        'home' => '<path d="M4 11l8-7 8 7v9H4v-9Z"/><path d="M10 20v-6h4v6"/>',
        'receipt' => '<path d="M6 3h12v18l-3-2-3 2-3-2-3 2V3Z"/><path d="M9 8h6M9 12h6"/>',
        'share' => '<circle cx="18" cy="6" r="2.5"/><circle cx="6" cy="12" r="2.5"/><circle cx="18" cy="18" r="2.5"/><path d="m8.2 10.8 7.6-3.6M8.2 13.2l7.6 3.6"/>',
        'sliders' => '<path d="M4 7h10M18 7h2M4 17h4M12 17h8"/><circle cx="16" cy="7" r="2"/><circle cx="10" cy="17" r="2"/>',
        'chart' => '<path d="M4 19V5M4 19h16M8 15v-4M12 15V8M16 15v-6"/>',
        'box' => '<path d="M3 8l9-4 9 4-9 4-9-4Z"/><path d="M3 8v8l9 4 9-4V8"/><path d="M12 12v8"/>',
        'tag' => '<path d="M4 4h7l9 9-7 7-9-9V4Z"/><circle cx="8" cy="8" r="1.3"/>',
        'users' => '<circle cx="9" cy="9" r="3"/><path d="M3 19c.8-3 3-4.5 6-4.5S14.2 16 15 19"/><path d="M16 6.5a3 3 0 0 1 0 5.8M18 14c2 .5 3.2 2.2 3.5 5"/>',
        'settings' => '<circle cx="12" cy="12" r="3"/><path d="M19 12a7 7 0 0 0-.2-1.6l2-1.4-2-3.4-2.3 1a7 7 0 0 0-2.8-1.6L13.4 3h-4l-.3 2A7 7 0 0 0 6.3 6.6l-2.3-1-2 3.4 2 1.4A7 7 0 0 0 4 12c0 .5.1 1.1.2 1.6l-2 1.4 2 3.4 2.3-1a7 7 0 0 0 2.8 1.6l.3 2h4l.3-2a7 7 0 0 0 2.8-1.6l2.3 1 2-3.4-2-1.4c.1-.5.2-1.1.2-1.6Z"/>',
        'image' => '<rect x="3" y="5" width="18" height="14" rx="2"/><circle cx="8.5" cy="10" r="1.5"/><path d="m4 17 5-4 4 3 3-2 4 3"/>',
        'document' => '<path d="M6 3h8l4 4v14H6V3Z"/><path d="M14 3v4h4M9 12h6M9 16h6"/>',
        'sparkles' => '<path d="M12 4l1.6 4.4L18 10l-4.4 1.6L12 16l-1.6-4.4L6 10l4.4-1.6L12 4Z"/><path d="M18 16l.8 2.2L21 19l-2.2.8L18 22l-.8-2.2L15 19l2.2-.8L18 16Z"/>',
        'gift' => '<rect x="4" y="9" width="16" height="11" rx="1"/><path d="M4 13h16M12 9v11M12 9C9 9 7 7.8 7 6s1.5-2.5 3-1.8S12 9 12 9Zm0 0c3 0 5-1.2 5-3s-1.5-2.5-3-1.8S12 9 12 9Z"/>',
        'eye' => '<path d="M2 12s3.5-6 10-6 10 6 10 6-3.5 6-10 6S2 12 2 12Z"/><circle cx="12" cy="12" r="2.8"/>',
        'logout' => '<path d="M14 8V5H5v14h9v-3M10 12h11m0 0-3-3m3 3-3 3"/>',
        'edit' => '<path d="M4 20h4l11-11-4-4L4 16v4Z"/><path d="m14 5 4 4"/>',
        'external' => '<path d="M14 4h6v6M20 4 10 14M18 14v6H4V6h6"/>',
        'filter' => '<path d="M3 5h18l-7 8v6l-4 2v-8L3 5Z"/>',
        'clock' => '<circle cx="12" cy="12" r="8"/><path d="M12 8v4l3 2"/>',
        'info' => '<circle cx="12" cy="12" r="8"/><path d="M12 11v5M12 8h.01"/>',
    ];

    $path = $paths[$name] ?? $paths['info'];
@endphp

<svg {{ $attributes->merge(['class' => 'shrink-0', 'width' => $size, 'height' => $size]) }}
     viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="{{ $stroke }}"
     stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
    {!! $path !!}
</svg>
