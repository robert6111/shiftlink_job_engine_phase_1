@props(['pct' => 0, 'size' => 54, 'stroke' => 5])
@php
    $r = ($size - $stroke) / 2;
    $c = 2 * M_PI * $r;
    $pct = max(0, min(100, (int) round($pct)));
@endphp
<div class="score-ring" style="width:{{ $size }}px;height:{{ $size }}px">
    <svg viewBox="0 0 {{ $size }} {{ $size }}" style="width:{{ $size }}px;height:{{ $size }}px">
        <circle cx="{{ $size / 2 }}" cy="{{ $size / 2 }}" r="{{ $r }}" fill="none" stroke="#E4EAF1" stroke-width="{{ $stroke }}"/>
        <circle cx="{{ $size / 2 }}" cy="{{ $size / 2 }}" r="{{ $r }}" fill="none" stroke="#0C807B" stroke-width="{{ $stroke }}"
                stroke-linecap="round" stroke-dasharray="{{ number_format($c * $pct / 100, 1, '.', '') }} {{ number_format($c, 1, '.', '') }}"
                transform="rotate(-90 {{ $size / 2 }} {{ $size / 2 }})"/>
    </svg>
    <div class="v">{{ $pct }}%</div>
</div>
