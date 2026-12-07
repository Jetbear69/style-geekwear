@if ($paginator->hasPages())
    <nav role="navigation" aria-label="Pagination Navigation" class="flex items-center gap-1">
        {{-- Previous Page Link --}}
        @if ($paginator->onFirstPage())
            <span class="w-7 h-7 rounded-lg border border-[#E5E7EB] bg-white text-gray-300 flex items-center justify-center text-xs" aria-disabled="true">
                <x-lucide-chevron-left class="w-4 h-4"/>
            </span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" rel="prev" data-pagination-link class="w-7 h-7 rounded-lg border border-[#E5E7EB] bg-white text-gray-500 flex items-center justify-center text-xs hover:bg-[#F3F4F6] transition">
                <x-lucide-chevron-left class="w-4 h-4"/>
            </a>
        @endif

        {{-- Pagination Elements --}}
        @foreach ($elements as $element)
            {{-- "Three Dots" Separator --}}
            @if (is_string($element))
                <span class="w-7 h-7 rounded-lg text-gray-400 flex items-center justify-center text-xs" aria-disabled="true">{{ $element }}</span>
            @endif

            {{-- Array Of Links --}}
            @if (is_array($element))
                @foreach ($element as $page => $url)
                    @if ($page == $paginator->currentPage())
                        <span class="w-7 h-7 rounded-lg bg-purple-100 text-purple-600 flex items-center justify-center text-xs font-semibold" aria-current="page">{{ $page }}</span>
                    @else
                        <a href="{{ $url }}" data-pagination-link class="w-7 h-7 rounded-lg border border-[#E5E7EB] bg-white text-gray-500 flex items-center justify-center text-xs hover:bg-[#F3F4F6] transition">{{ $page }}</a>
                    @endif
                @endforeach
            @endif
        @endforeach

        {{-- Next Page Link --}}
        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" rel="next" data-pagination-link class="w-7 h-7 rounded-lg border border-[#E5E7EB] bg-white text-gray-500 flex items-center justify-center text-xs hover:bg-[#F3F4F6] transition">
                <x-lucide-chevron-right class="w-4 h-4"/>
            </a>
        @else
            <span class="w-7 h-7 rounded-lg border border-[#E5E7EB] bg-white text-gray-300 flex items-center justify-center text-xs" aria-disabled="true">
                <x-lucide-chevron-right class="w-4 h-4"/>
            </span>
        @endif
    </nav>
@else
    <div class="flex items-center gap-1">
        <span class="w-7 h-7 rounded-lg bg-purple-100 text-purple-600 flex items-center justify-center text-xs font-semibold">1</span>
    </div>
@endif
