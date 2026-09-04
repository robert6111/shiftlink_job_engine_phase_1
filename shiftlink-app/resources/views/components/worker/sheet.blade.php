{{-- A bottom sheet inside the worker device frame. Closed until opened. --}}
@props(['id', 'title' => null, 'sub' => null])
<div class="w-overlay" id="{{ $id }}" role="dialog" aria-modal="true"
     @if($title) aria-labelledby="{{ $id }}-title" @endif>
    <span style="position:absolute;inset:0" data-close aria-hidden="true"></span>
    <div class="w-sheet" style="max-height:88%;overflow-y:auto">
        <div class="grab"></div>
        @if($title)
            <div class="f ac jb mb14 g10">
                <div>
                    <h3 id="{{ $id }}-title" style="font-size:15.5px">{!! $title !!}</h3>
                    @if($sub)<div class="fs12 c-3 mt2">{!! $sub !!}</div>@endif
                </div>
                <button class="btn-icon" type="button" data-close aria-label="Close" style="border-radius:50%;flex:none"><x-ic name="x" /></button>
            </div>
        @endif
        {{ $slot }}
    </div>
</div>
