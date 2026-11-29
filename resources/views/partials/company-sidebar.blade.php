<aside class="workspace-sidebar">
    <div class="sidebar-heading"><span data-i18n="sidebar.company">لوحة الشركة</span>
    </div>
    <nav aria-label="Workspace"><a href="{{ route('company.dashboard') }}" @if(request()->routeIs('company.dashboard')) aria-current="page" @endif><span data-i18n="workspace.overview">نظرة عامة</span></a><a href="{{ route('company.cars') }}" @if(request()->routeIs('company.cars')) aria-current="page" @endif><span data-i18n="nav.cars">السيارات</span></a><a href="{{ route('company.bookings') }}" @if(request()->routeIs('company.bookings')) aria-current="page" @endif><span data-i18n="workspace.bookings">الحجوزات</span></a><a href="{{ route('company.earnings') }}" @if(request()->routeIs('company.earnings')) aria-current="page" @endif><span data-i18n="workspace.earnings">الإيرادات</span></a>
    </nav>
</aside>
