@extends('layouts.public')
@section('title', 'من نحن | Yalla Car')
@section('titleKey', 'page.about')
@section('content')
    <div class="container page-space">
        <div class="page-heading">
            <h1 data-i18n="page.about">من نحن</h1>
        </div>
        <section class="panel">
            <h2 data-i18n="about.story">فكرة يلا كار</h2>
            <p data-i18n="about.text">يلا كار مشروع منصة وسيطة لتأجير السيارات في الأردن، يجمع شركات التأجير المرخصة والمستأجرين ضمن تجربة بحث ومقارنة وحجز واضحة.</p>
        </section>
        <div class="feature-grid">
            <article class="panel feature-card">
                <h3 data-i18n="price.title">سعر واضح</h3>
                <p data-i18n="price.text">اعرف التكلفة والوديعة والتأمين قبل الحجز.</p>
            </article>
            <article class="panel feature-card">
                <h3 data-i18n="trust.title">ثقة وتوثيق</h3>
                <p data-i18n="trust.text">تصميم يركز على وضوح شروط الشركات وحالة السيارة.</p>
            </article>
            <article class="panel feature-card">
                <h3 data-i18n="choice.title">اختيار أسهل</h3>
                <p data-i18n="choice.text">قارن السيارات حسب احتياجات الرحلة.</p>
            </article>
        </div>
    </div>
@endsection
