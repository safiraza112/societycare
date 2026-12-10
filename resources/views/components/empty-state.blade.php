@props(['title', 'text' => null, 'variant' => 'inbox'])
<div {{ $attributes->merge(['class' => 'empty-state']) }}>
    @if ($variant === 'search')
        <svg viewBox="0 0 160 120" fill="none" aria-hidden="true">
            <rect x="18" y="22" width="96" height="74" rx="8" fill="#F8FAFC" stroke="#E2E8F0" stroke-width="1.5"/>
            <rect x="30" y="36" width="52" height="6" rx="3" fill="#E2E8F0"/>
            <rect x="30" y="50" width="70" height="6" rx="3" fill="#EEF2F6"/>
            <rect x="30" y="64" width="40" height="6" rx="3" fill="#EEF2F6"/>
            <circle cx="112" cy="78" r="20" fill="#fff" stroke="#146C43" stroke-width="2"/>
            <path d="m126 92 14 14" stroke="#146C43" stroke-width="3" stroke-linecap="round"/>
            <path d="M105 78h14" stroke="#94A3B8" stroke-width="2" stroke-linecap="round"/>
        </svg>
    @elseif ($variant === 'tasks')
        <svg viewBox="0 0 160 120" fill="none" aria-hidden="true">
            <rect x="34" y="16" width="92" height="92" rx="10" fill="#F8FAFC" stroke="#E2E8F0" stroke-width="1.5"/>
            <rect x="62" y="10" width="36" height="14" rx="5" fill="#fff" stroke="#CBD5E1" stroke-width="1.5"/>
            <circle cx="56" cy="48" r="7" fill="#DCFCE7" stroke="#146C43" stroke-width="1.5"/>
            <path d="m53 48 2.2 2.2L59.5 46" stroke="#146C43" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>
            <rect x="70" y="45" width="40" height="6" rx="3" fill="#E2E8F0"/>
            <circle cx="56" cy="72" r="7" fill="#DCFCE7" stroke="#146C43" stroke-width="1.5"/>
            <path d="m53 72 2.2 2.2L59.5 70" stroke="#146C43" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>
            <rect x="70" y="69" width="30" height="6" rx="3" fill="#E2E8F0"/>
            <rect x="70" y="88" width="20" height="6" rx="3" fill="#EEF2F6"/>
        </svg>
    @elseif ($variant === 'bell')
        <svg viewBox="0 0 160 120" fill="none" aria-hidden="true">
            <circle cx="80" cy="60" r="44" fill="#F8FAFC" stroke="#E2E8F0" stroke-width="1.5"/>
            <path d="M64 70V56a16 16 0 0 1 32 0v14l5 6H59z" fill="#fff" stroke="#146C43" stroke-width="2" stroke-linejoin="round"/>
            <path d="M74 82a6 6 0 0 0 12 0" stroke="#146C43" stroke-width="2" stroke-linecap="round"/>
            <circle cx="98" cy="44" r="5" fill="#DCFCE7" stroke="#146C43" stroke-width="1.5"/>
        </svg>
    @else
        <svg viewBox="0 0 160 120" fill="none" aria-hidden="true">
            <path d="M24 62 44 26h72l20 36v32a6 6 0 0 1-6 6H30a6 6 0 0 1-6-6z" fill="#F8FAFC" stroke="#E2E8F0" stroke-width="1.5" stroke-linejoin="round"/>
            <path d="M24 62h32l6 12h36l6-12h32" stroke="#CBD5E1" stroke-width="1.5" stroke-linejoin="round"/>
            <rect x="58" y="38" width="44" height="6" rx="3" fill="#E2E8F0"/>
            <rect x="66" y="50" width="28" height="5" rx="2.5" fill="#EEF2F6"/>
            <circle cx="122" cy="30" r="12" fill="#DCFCE7" stroke="#146C43" stroke-width="1.5"/>
            <path d="M122 25v10M117 30h10" stroke="#146C43" stroke-width="1.8" stroke-linecap="round"/>
        </svg>
    @endif
    <h3>{{ $title }}</h3>
    @if ($text)<p>{{ $text }}</p>@endif
    {{ $slot }}
</div>
