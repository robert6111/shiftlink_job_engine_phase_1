@props(['items'])
<nav class="side-nav" aria-label="Sections">
    @foreach($items as $item)
        @if($item['type'] === 'group')
            <div class="grp">{{ $item['label'] }}</div>
        @else
            <a href="{{ $item['url'] }}" class="{{ $item['active'] ? 'on' : '' }}" @if($item['active']) aria-current="page" @endif>
                <x-ic :name="$item['icon']" />
                <span>{!! $item['label'] !!}</span>
                @if($item['count'])<span class="pill{{ $item['active'] ? '' : ' q' }}">{{ $item['count'] }}</span>@endif
            </a>
        @endif
    @endforeach
</nav>
