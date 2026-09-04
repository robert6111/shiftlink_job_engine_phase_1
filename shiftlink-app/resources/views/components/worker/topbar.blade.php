@props(['title', 'back' => null, 'right' => null, 'steps' => null, 'current' => null])
<div style="background:#fff;flex:none">
    <x-partials.statusbar dark />
    <div class="w-topbar" @if($steps) style="border-bottom:0" @endif>
        @if($back)
            <a class="bk" href="{{ $back }}" aria-label="Back"><x-ic name="chevleft" /></a>
        @endif
        <h1>{{ $title }}</h1>
        @if($right){!! $right !!}@endif
        {{ $slot ?? '' }}
    </div>
    @if($steps)
        <div style="padding:0 16px 12px">
            <div class="progress-steps">
                @foreach($steps as $i => $step)
                    <i class="{{ $step['done'] || $i <= $current ? 'on' : '' }}"></i>
                @endforeach
            </div>
        </div>
    @endif
</div>
