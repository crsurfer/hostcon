@extends('console-layout')

@section('main-class', 'dns-console')

@section('content')
    <div>
        <div class="dns-body">
            @if (session('dns_status'))<p class="dns-notice" role="status">{{ session('dns_status') }}</p>@endif
            @foreach ($errors->all() as $error)<p class="dns-notice" role="alert">{{ $error }}</p>@endforeach
            @yield('dns-content')
        </div>
    </div>
@endsection
