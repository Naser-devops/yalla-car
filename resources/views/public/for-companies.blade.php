@extends('layouts.public')
@section('title', 'للشركات | Yalla Car')
@section('titleKey', 'page.companies')
@section('content')
    <div class="container page-space">
        <section class="company-hero">
            <p data-i18n="page.companies" class="eyebrow">للشركات</p>
            <h1 data-i18n="companies.head">إدارة أسطولك من مكان واحد</h1>
            <p data-i18n="companies.desc">صُممت يلا كار لتسهيل عرض السيارات وإدارة الحجوزات للشركات المرخصة.</p><a class="button primary" href="{{ route('company.register') }}"><span data-i18n="companies.register">سجّل شركتك</span></a>
            </section>
            <div class="feature-grid">
                <article class="panel feature-card">
                    <div class="feature-icon"><svg class="ui-icon" aria-hidden="true"><use href="{{ asset('assets/images/icons.svg') }}#car"></use></svg>
                    </div>
                    <h3 data-i18n="co.fleet.title">إدارة السيارات</h3>
                    <p data-i18n="co.fleet.title.text">إدارة بيانات السيارات والصور.</p>
                </article>
                <article class="panel feature-card">
                    <div class="feature-icon"><svg class="ui-icon" aria-hidden="true"><use href="{{ asset('assets/images/icons.svg') }}#calendar"></use></svg>
                    </div>
                    <h3 data-i18n="co.book.title">الحجوزات</h3>
                    <p data-i18n="co.book.title.text">متابعة الحجوزات وحالاتها.</p>
                </article>
                <article class="panel feature-card">
                    <div class="feature-icon"><svg class="ui-icon" aria-hidden="true"><use href="{{ asset('assets/images/icons.svg') }}#shield"></use></svg>
                    </div>
                    <h3 data-i18n="co.price.title">الشفافية</h3>
                    <p data-i18n="co.price.title.text">توضيح السعر والشروط للعميل.</p>
                </article>
            </div>
            <section class="panel">
                <h2 data-i18n="co.steps">كيف تنضم؟</h2>
                <div class="feature-grid">
                    <article class="step-card"><strong class="step-num">01</strong>
                        <h3 data-i18n="co.step0">التسجيل</h3>
                        <p data-i18n="co.step0.desc">أكمل معلومات الشركة.</p>
                    </article>
                    <article class="step-card"><strong class="step-num">02</strong>
                        <h3 data-i18n="co.step1">الاعتماد</h3>
                        <p data-i18n="co.step1.desc">قدّم وثائق الترخيص للمراجعة.</p>
                    </article>
                    <article class="step-card"><strong class="step-num">03</strong>
                        <h3 data-i18n="co.step2">إضافة السيارات</h3>
                        <p data-i18n="co.step2.desc">جهّز صور ومواصفات أسطولك.</p>
                    </article>
                </div>
            </section>
            <section class="panel">
                <h2 data-i18n="co.commission">نموذج العمولة</h2>
                <p data-i18n="co.commission.desc">عمولة على الحجوزات المكتملة؛ النسبة المقترحة 8–12% وتخضع للاتفاق قبل الإطلاق.</p>
                <h2 data-i18n="co.trust">الثقة والتوثيق</h2>
                <p data-i18n="co.trust.desc">توضيح شروط التأجير والتكلفة؛ توثيق حالة السيارة رقمياً في المرحلة القادمة.</p>
            </section>
            <section class="panel">
                <h2 data-i18n="co.faq">أسئلة الشركات</h2>
                <details>
                    <summary><span data-i18n="co.faq.q1">من يمكنه الانضمام؟</span>
                    </summary>
                    <p data-i18n="co.faq.a1">شركات التأجير المرخصة بعد اعتماد الوثائق.</p>
                </details>
                <details>
                    <summary><span data-i18n="co.faq.q2">كيف تتم إدارة الحجوزات؟</span>
                    </summary>
                    <p data-i18n="co.faq.a2">من لوحة الشركة عند ربط النظام.</p>
                </details>
            </section>
            <section class="company-cta">
                <h2 data-i18n="home.company">هل تدير شركة تأجير؟</h2><a class="button primary" href="{{ route('company.register') }}"><span data-i18n="companies.register">سجّل شركتك</span></a>
                </section>
            </div>
        @endsection
