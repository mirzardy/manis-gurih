{{-- Paginasi HTML polos (Laravel 13 tidak lagi menyediakan view pagination::default). --}}
@if ($paginator->hasPages())
    <nav>
        <p>
            @if ($paginator->onFirstPage())
                &laquo; Sebelumnya
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev">&laquo; Sebelumnya</a>
            @endif

            @foreach ($elements as $element)
                @if (is_string($element))
                    {{ $element }}
                @endif
                @if (is_array($element))
                    @foreach ($element as $halaman => $url)
                        @if ($halaman == $paginator->currentPage())
                            <strong>{{ $halaman }}</strong>
                        @else
                            <a href="{{ $url }}">{{ $halaman }}</a>
                        @endif
                    @endforeach
                @endif
            @endforeach

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next">Berikutnya &raquo;</a>
            @else
                Berikutnya &raquo;
            @endif
        </p>
    </nav>
@endif
