@extends('layout')

@section('title')
    @yield('trust-title') · Hostino
@endsection

@section('content')
    <article class="trust-page">
        <h1>@yield('trust-title')</h1>
        @yield('trust-body')
    </article>
@endsection
