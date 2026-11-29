@extends('layouts.base')
@section('body')
    @include('partials.navbar')
    @include('components.flash-notice')
    <main id="main-content" class="auth-shell container">
        @yield('content')
    </main>
    @include('partials.footer')
@endsection
