@props(['name' => 'info', 'w' => null])
@php($d = \App\Support\Icons::path($name))
<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"
     {{ $attributes->merge($w ? ['style' => 'width:'.$w.'px;height:'.$w.'px'] : []) }}>{!! $d !!}</svg>
