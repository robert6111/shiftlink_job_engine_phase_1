{{-- An accessible star rating built from radio inputs, so it works without JS. --}}
@props(['name', 'value' => null, 'size' => 'big', 'required' => false, 'label' => null])
@php($id = 'stars-'.\Illuminate\Support\Str::slug($name))
<fieldset class="star-input {{ $size }}" style="border:0;padding:0;margin:0">
    @if($label)<legend class="sr-only">{{ $label }}</legend>@endif
    @for($i = 5; $i >= 1; $i--)
        <input type="radio" id="{{ $id }}-{{ $i }}" name="{{ $name }}" value="{{ $i }}"
               @checked((int) old($name, $value) === $i) @if($required && $i === 1) required @endif>
        <label for="{{ $id }}-{{ $i }}" title="{{ $i }} of 5">
            <span class="sr-only">{{ $i }} {{ Str::plural('star', $i) }}</span>
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m12 2 3.1 6.3 6.9 1-5 4.9 1.2 6.9L12 17.8 5.8 21l1.2-6.9-5-4.9 6.9-1Z"/></svg>
        </label>
    @endfor
</fieldset>
