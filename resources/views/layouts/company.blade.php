@extends('layouts.base')
@section('body')
    @include('partials.workspace-topbar')
    @include('components.flash-notice')
    <div class="workspace container">
        @include('partials.company-sidebar')
        <main class="workspace-main" id="main-content">
            @yield('content')
        </main>
    </div>
@endsection
