@if ($paginator->hasPages())
    <nav class="mui-pagination" role="navigation" aria-label="Navigasi halaman">
        <ul class="mui-pagination-list">
            {{-- Sebelumnya --}}
            @if ($paginator->onFirstPage())
                <li class="mui-page-item disabled" aria-disabled="true">
                    <span class="mui-page-link" aria-hidden="true">
                        <span class="material-icons-outlined">chevron_left</span>
                    </span>
                </li>
            @else
                <li class="mui-page-item">
                    <button type="button" class="mui-page-link" wire:click="previousPage" rel="prev"
                        aria-label="Halaman sebelumnya">
                        <span class="material-icons-outlined">chevron_left</span>
                    </button>
                </li>
            @endif

            {{-- Nomor halaman --}}
            @foreach ($elements as $element)
                @if (is_string($element))
                    <li class="mui-page-item disabled" aria-disabled="true">
                        <span class="mui-page-link mui-page-ellipsis">{{ $element }}</span>
                    </li>
                @endif

                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <li class="mui-page-item active" aria-current="page">
                                <span class="mui-page-link">{{ $page }}</span>
                            </li>
                        @else
                            <li class="mui-page-item">
                                <button type="button" class="mui-page-link" wire:click="gotoPage({{ $page }})"
                                    aria-label="Halaman {{ $page }}">{{ $page }}</button>
                            </li>
                        @endif
                    @endforeach
                @endif
            @endforeach

            {{-- Berikutnya --}}
            @if ($paginator->hasMorePages())
                <li class="mui-page-item">
                    <button type="button" class="mui-page-link" wire:click="nextPage" rel="next"
                        aria-label="Halaman berikutnya">
                        <span class="material-icons-outlined">chevron_right</span>
                    </button>
                </li>
            @else
                <li class="mui-page-item disabled" aria-disabled="true">
                    <span class="mui-page-link" aria-hidden="true">
                        <span class="material-icons-outlined">chevron_right</span>
                    </span>
                </li>
            @endif
        </ul>
    </nav>
@endif
