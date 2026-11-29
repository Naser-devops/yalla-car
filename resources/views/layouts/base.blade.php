<!doctype html>
<html lang="ar" dir="rtl" data-theme="light" data-lang-base="{{ asset('assets/lang') }}" style="--yc-hero-image: url('{{ asset('assets/images/hero-bg.jpg') }}')">
    <head>
        <meta charset="utf-8">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="color-scheme" content="light dark">
        <title data-i18n="@yield('titleKey')">
        @yield('title', 'Yalla Car')
        </title>
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;500;600;700;800;900&amp;display=swap">
        <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @stack('styles')
        @stack('scripts')
    </head>
    <body>
        <a class="skip-link" href="#main-content" data-i18n="ui.skip">انتقل إلى المحتوى</a>
        @include('components.interface-status')
        @if($errors->any())<div class="container panel" role="alert"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
        @yield('body')

    </body>
</html>
