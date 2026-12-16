@props(['user' => null, 'size' => 36, 'initials' => null, 'label' => null])
@php
    $size = (int) $size;
    $url = $user?->avatar_url ?? null;
    $text = $initials ?? $user?->initials ?? '';
@endphp
<span {{ $attributes->merge(['class' => 'rt-avatar']) }} style="width:{{ $size }}px;height:{{ $size }}px;font-size:{{ max(11, (int) round($size * 0.36)) }}px" @if ($label) title="{{ $label }}" @endif>
    @if ($url)
        <img src="{{ $url }}" alt="{{ $user?->full_name ?? 'Profile picture' }}">
    @else
        {{ $text }}
    @endif
</span>
