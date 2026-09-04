@if ($paginator->hasPages() || $paginator->total() > 0)
    <div class="f ac jb wrapf g12">
        <span class="fs12-5 c-3">
            Showing {{ $paginator->firstItem() }}&ndash;{{ $paginator->lastItem() }} of {{ $paginator->total() }} {{ $unit ?? Str::plural("record", $paginator->total()) }}
        </span>
        @if ($paginator->hasPages())
            <nav class="f g6" aria-label="Pagination">
                @if ($paginator->onFirstPage())
                    <span class="btn btn-sm btn-outline is-disabled" aria-hidden="true"><x-ic name="chevleft" /></span>
                @else
                    <a class="btn btn-sm btn-outline" href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="Previous page"><x-ic name="chevleft" /></a>
                @endif

                @foreach ($elements as $element)
                    @if (is_string($element))
                        <span class="btn btn-sm btn-outline is-disabled" style="min-width:32px">{{ $element }}</span>
                    @endif
                    @if (is_array($element))
                        @foreach ($element as $page => $url)
                            @if ($page == $paginator->currentPage())
                                <span class="btn btn-sm btn-navy" style="min-width:32px" aria-current="page">{{ $page }}</span>
                            @else
                                <a class="btn btn-sm btn-outline" style="min-width:32px" href="{{ $url }}">{{ $page }}</a>
                            @endif
                        @endforeach
                    @endif
                @endforeach

                @if ($paginator->hasMorePages())
                    <a class="btn btn-sm btn-outline" href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="Next page"><x-ic name="chevron" /></a>
                @else
                    <span class="btn btn-sm btn-outline is-disabled" aria-hidden="true"><x-ic name="chevron" /></span>
                @endif
            </nav>
        @endif
    </div>
@endif
