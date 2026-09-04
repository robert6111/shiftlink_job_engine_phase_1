@props(['value' => 0, 'size' => null])
<span class="stars" @if($size) style="font-size:{{ $size }}" @endif>
    @for($i = 1; $i <= 5; $i++)
        <svg viewBox="0 0 24 24" class="{{ $i <= round($value) ? '' : 'off' }}"
             @if($size) style="width:{{ $size }};height:{{ $size }}" @endif>{!! \App\Support\Icons::path('star') !!}</svg>
    @endfor
</span>
