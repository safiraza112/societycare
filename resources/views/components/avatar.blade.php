@props(['user', 'size' => null])
@php
    $tone = match ($user?->role?->value) {
        'admin' => '',
        'staff' => 'tone-indigo',
        default => 'tone-emerald',
    };
@endphp
<span {{ $attributes->merge(['class' => trim('avatar '.$size.' '.$tone)]) }} title="{{ $user?->name }}">{{ $user?->initials() ?? '—' }}</span>
