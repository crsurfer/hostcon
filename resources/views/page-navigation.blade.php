@if($items->hasPages())
    <nav class="dns-actions" aria-label="{{ __('Páginas') }}">
        @if($items->previousPageUrl())<a href="{{ $items->previousPageUrl() }}">← {{ __('Anterior') }}</a>@endif
        <span>{{ $items->currentPage() }} / {{ $items->lastPage() }}</span>
        @if($items->nextPageUrl())<a href="{{ $items->nextPageUrl() }}">{{ __('Siguiente') }} →</a>@endif
    </nav>
@endif
