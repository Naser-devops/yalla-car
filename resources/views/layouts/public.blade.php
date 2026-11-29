@extends('layouts.base')
@section('body')
    @include('partials.navbar')
    @include('components.flash-notice')
    <main id="main-content">
        @yield('content')
    </main>
    @include('partials.footer')
@endsection
