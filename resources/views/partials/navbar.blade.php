<header class="site-header">
    <div class="container header-inner">
        @include('partials.brand')
        <button type="button" class="icon-button menu-toggle" data-menu-toggle aria-controls="primary-navigation" aria-expanded="false" aria-label="Menu"><svg viewBox="0 0 24 24" width="23" height="23" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M3 6h18M3 12h18M3 18h18"/></svg></button>
        <nav class="main-nav" id="primary-navigation" aria-label="Primary"><a href="{{ route('home') }}" @if(request()->routeIs('home')) aria-current="page" @endif><span data-i18n="nav.home">الرئيسية</span></a><a href="{{ route('cars.index') }}" @if(request()->routeIs('cars.index')) aria-current="page" @endif><span data-i18n="nav.cars">السيارات</span></a><a href="{{ route('for-companies') }}" @if(request()->routeIs('for-companies')) aria-current="page" @endif><span data-i18n="nav.companies">للشركات</span></a>@if(auth()->check() && auth()->user()->role->value==='customer')<a href="{{ route('customer.bookings') }}" @if(request()->routeIs('customer.bookings')) aria-current="page" @endif><span data-i18n="nav.bookings">حجوزاتي</span></a>
        @elseif(auth()->check() && auth()->user()->role->value==='company')<a href="{{ route('company.dashboard') }}" data-text-ar="لوحة الشركة" data-text-en="Company dashboard">لوحة الشركة</a>@elseif(auth()->check() && auth()->user()->role->value==='admin')<a href="{{ route('admin.dashboard') }}" data-text-ar="لوحة الإدارة" data-text-en="Admin dashboard">لوحة الإدارة</a>@endif
        <a href="/smart-finder" data-text-ar="اقتراح سيارات" data-text-en="Smart Finder">اقتراح سيارات</a></nav>
        <div class="header-actions">
            @include('partials.preferences')
            @auth
                @if(auth()->user()->role->value === 'customer')
                    <a href="{{ route('customer.profile') }}" class="button outline" data-text-ar="حسابي" data-text-en="My account">حسابي</a>
                @endif
                @include('components.logout')
            @else
                <a href="{{ route('login') }}" class="button outline"><span data-i18n="nav.login">دخول</span></a>
            @endauth
        </div>
    </div>
</header>
