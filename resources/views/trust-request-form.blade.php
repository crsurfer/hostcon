@if (session('trust_reference'))
    <p role="status">{{ __('Recibimos tu mensaje. Guardá esta referencia:') }} <strong>{{ session('trust_reference') }}</strong>.</p>
@else
    @if ($errors->any())
        <ul role="alert">
            @foreach ($errors->all() as $error)
                <li>{{ __($error) }}</li>
            @endforeach
        </ul>
    @endif
    <form class="trust-form" method="POST" action="{{ route($action) }}">
        @csrf
        <label>{{ __('Correo de contacto') }}
            <input type="email" name="email" autocomplete="email" required maxlength="254">
        </label>
        <label>{{ $messageLabel }}
            <textarea name="message" required minlength="15" maxlength="3500" rows="6"></textarea>
        </label>
        <button class="button" type="submit">{{ __('Enviar mensaje') }}</button>
    </form>
@endif
