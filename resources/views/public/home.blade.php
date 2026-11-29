@extends('layouts.public')
@section('title', 'يلا كار | Yalla Car')
@section('titleKey', 'page.home')
@section('content')
    <section class="hero">
        <div class="container hero-inner">
            <p data-i18n="home.eyebrow" class="eyebrow">تأجير السيارات في الأردن</p>
            <h1 data-i18n="home.head">استأجر سيارتك بكل سهولة وثقة</h1>
            <p data-i18n="home.sub" class="hero-sub">قارن خيارات التأجير حسب موقعك وميزانيتك، وتعرّف على الشروط قبل الحجز.</p>
            @include('partials.search-form')
        </div>
    </section>
    <section class="container section-space">
        <h2 data-i18n="home.categories">اختر فئة السيارة</h2>
        <div class="categories-grid"><a class="category-card context-link" href="{{ route('cars.index') }}?type=economy"><svg aria-hidden="true" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" viewbox="0 0 24 24">
            <path d="M19 17h2c.6 0 1-.4 1-1v-3c0-.9-.7-1.7-1.5-1.9C18.7 10.6 16 10 16 10s-1.3-1.4-2.2-2.3c-.5-.4-1.1-.7-1.8-.7H5c-.6 0-1.1.4-1.4.9l-1.4 2.9A3.7 3.7 0 0 0 2 12v4c0 .6.4 1 1 1h2"></path>
            <circle cx="7" cy="17" r="2"></circle>
            <path d="M9 17h6"></path>
            <circle cx="17" cy="17" r="2"></circle>
            </svg><span data-i18n="category.economy">اقتصادية</span></a><a class="category-card context-link" href="{{ route('cars.index') }}?type=family"><svg aria-hidden="true" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" viewbox="0 0 24 24">
            <path d="M19 17h2c.6 0 1-.4 1-1v-3c0-.9-.7-1.7-1.5-1.9C18.7 10.6 16 10 16 10s-1.3-1.4-2.2-2.3c-.5-.4-1.1-.7-1.8-.7H5c-.6 0-1.1.4-1.4.9l-1.4 2.9A3.7 3.7 0 0 0 2 12v4c0 .6.4 1 1 1h2"></path>
            <circle cx="7" cy="17" r="2"></circle>
            <path d="M9 17h6"></path>
            <circle cx="17" cy="17" r="2"></circle>
            <path d="M12 7V5M9 7V5M15 7V5"></path>
            </svg><span data-i18n="category.family">عائلية</span></a><a class="category-card context-link" href="{{ route('cars.index') }}?type=suv"><svg aria-hidden="true" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" viewbox="0 0 24 24">
            <path d="M19 17h2c.6 0 1-.4 1-1v-3c0-.9-.7-1.7-1.5-1.9C18.7 10.6 16 10 16 10s-1.3-1.4-2.2-2.3c-.5-.4-1.1-.7-1.8-.7H5c-.6 0-1.1.4-1.4.9l-1.4 2.9A3.7 3.7 0 0 0 2 12v4c0 .6.4 1 1 1h2"></path>
            <circle cx="7" cy="17" r="2"></circle>
            <path d="M9 17h6"></path>
            <circle cx="17" cy="17" r="2"></circle>
            <path d="M3 9h2l1-3h12l1 3h2"></path>
            </svg><span data-i18n="category.suv">متعددة الاستخدامات</span></a><a class="category-card context-link" href="{{ route('cars.index') }}?type=luxury"><svg aria-hidden="true" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" viewbox="0 0 24 24">
            <path d="M19 17h2c.6 0 1-.4 1-1v-3c0-.9-.7-1.7-1.5-1.9C18.7 10.6 16 10 16 10s-1.3-1.4-2.2-2.3c-.5-.4-1.1-.7-1.8-.7H5c-.6 0-1.1.4-1.4.9l-1.4 2.9A3.7 3.7 0 0 0 2 12v4c0 .6.4 1 1 1h2"></path>
            <circle cx="7" cy="17" r="2"></circle>
            <path d="M9 17h6"></path>
            <circle cx="17" cy="17" r="2"></circle>
            <path d="M12 4l1.5 2h2L14 8l.5 2-2.5-1-2.5 1 .5-2L8 6h2z"></path>
            </svg><span data-i18n="category.luxury">فاخرة</span></a>
        </div>
        <div class="section-head">
            <h2 data-i18n="home.available">السيارات المتاحة</h2><a href="{{ route('cars.index') }}" class="text-button context-link"><span data-i18n="home.all">عرض السيارات</span></a>
            </div>
            <div class="inventory-preview">
                @forelse($cars as $car)
                @include('components.vehicle-card', ['compare'=>false])
                @empty
                    <section class="empty-state"><strong data-i18n="home.empty">لا توجد عروض منشورة</strong><p data-i18n="home.empty.desc">لا توجد سيارات منشورة حالياً. يرجى العودة لاحقاً.</p></section>
                @endforelse
            </div>
        </section>
        <section class="container section-space">
            <h2 data-i18n="home.why">لماذا يلا كار؟</h2>
            <div class="feature-grid">
                <article class="panel feature-card">
                    <div class="feature-icon"><svg class="ui-icon" aria-hidden="true"><use href="{{ asset('assets/images/icons.svg') }}#price"></use></svg></div><h3 data-i18n="price.title">سعر واضح</h3>
                    <p data-i18n="price.text">اعرف التكلفة والوديعة والتأمين قبل الحجز.</p>
                </article>
                <article class="panel feature-card">
                    <div class="feature-icon"><svg class="ui-icon" aria-hidden="true"><use href="{{ asset('assets/images/icons.svg') }}#shield"></use></svg></div><h3 data-i18n="trust.title">ثقة وتوثيق</h3>
                    <p data-i18n="trust.text">تصميم يركز على وضوح شروط الشركات وحالة السيارة.</p>
                </article>
                <article class="panel feature-card">
                    <div class="feature-icon"><svg class="ui-icon" aria-hidden="true"><use href="{{ asset('assets/images/icons.svg') }}#compare"></use></svg></div><h3 data-i18n="choice.title">اختيار أسهل</h3>
                    <p data-i18n="choice.text">قارن السيارات حسب احتياجات الرحلة.</p>
                </article>
            </div>
        </section>
        <section class="container section-space" id="how-it-works">
            <h2 data-i18n="home.how">كيف يعمل؟</h2>
            <div class="feature-grid">
                <article class="panel feature-card">
                    <div class="feature-icon"><svg class="ui-icon" aria-hidden="true"><use href="{{ asset('assets/images/icons.svg') }}#search"></use></svg></div><h3 data-i18n="how.find.title">1. ابحث</h3>
                    <p data-i18n="how.find.text">اختر المدينة وفترة التأجير.</p>
                </article>
                <article class="panel feature-card">
                    <div class="feature-icon"><svg class="ui-icon" aria-hidden="true"><use href="{{ asset('assets/images/icons.svg') }}#compare"></use></svg></div><h3 data-i18n="how.compare.title">2. قارن</h3>
                    <p data-i18n="how.compare.text">راجع السيارة والتكلفة والشروط.</p>
                </article>
                <article class="panel feature-card">
                    <div class="feature-icon"><svg class="ui-icon" aria-hidden="true"><use href="{{ asset('assets/images/icons.svg') }}#calendar"></use></svg></div><h3 data-i18n="how.book.title">3. احجز</h3>
                    <p data-i18n="how.book.text">أرسل طلبك، وانتظر موافقة الشركة، ثم أكمل الدفع.</p>
                </article>
            </div>
        </section>
        <section class="container section-space">
            <div class="company-cta">
                <h2 data-i18n="home.company">هل تدير شركة تأجير؟</h2>
                <p data-i18n="home.companydesc">قدّم طلب شركتك، وارفع المستندات المطلوبة، وأدر أسطولك بعد الموافقة.</p><a href="{{ route('for-companies') }}" class="button primary"><span data-i18n="home.companylink">انضم كشركة</span></a>
                </div>
            </section>
        @endsection
