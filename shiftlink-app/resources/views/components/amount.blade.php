{{-- A total or cost. Only used where the surrounding label says so. --}}
@props(['value'])
<span {{ $attributes->merge(['class' => 'tzs']) }}>{{ \App\Support\Money::amount($value) }}</span>
