<header class="site-header">
    <div class="container header-inner">
        @include('partials.brand')
        <div class="header-actions">
            @include('partials.preferences')
            @auth @include('components.logout') @endauth
            <a href="{{ route('home') }}" class="button outline"><span data-i18n="nav.home">الرئيسية</span></a>
        </div>
    </div>
</header>
