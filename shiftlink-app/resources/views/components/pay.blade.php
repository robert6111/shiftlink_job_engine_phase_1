{{--
    Every rate is rendered through this component so an amount can never be
    printed without its pay basis.
--}}
@props(['amount', 'basis', 'size' => null, 'muted' => 'c-3'])
@php($b = \App\Support\Money::basis($basis))
<span {{ $attributes->merge(['class' => 'tzs']) }}>{{ \App\Support\Money::amount($amount) }}@if($b) <span class="{{ $muted }} fw5">{{ $b->suffix() }}</span>@endif</span>
