<details class="language-menu" name="hostino-menu">
    <summary aria-label="{{ __('Idioma') }}" title="{{ __('Idioma') }}">
        @include('nav-icon', ['icon'=>'globe']) {{ strtoupper(app()->getLocale()) }}
    </summary>
    <form action="{{ route('language') }}" method="POST">
        @csrf
        <input type="hidden" name="path" value="{{ request()->getRequestUri() }}">
        @foreach(['auto'=>__('Automático'), 'es'=>'Español', 'en'=>'English'] as $code=>$language)
            <button name="language" value="{{ $code }}" aria-pressed="{{ request()->cookie('hostino_language', 'auto') === $code ? 'true' : 'false' }}">
                {{ $language }}
            </button>
        @endforeach
    </form>
</details>
