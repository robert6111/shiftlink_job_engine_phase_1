@props(['tone' => 'b-neutral', 'icon' => null, 'dot' => false, 'lg' => false])
<span {{ $attributes->merge(['class' => 'badge '.$tone.($lg ? ' badge-lg' : '')]) }}>
    @if($dot)<span class="dot"></span>@endif
    @if($icon)<x-ic :name="$icon" />@endif
    {{ $slot }}
</span>
