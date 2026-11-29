@extends('layouts.public')
@section('title', 'الصفحة غير موجودة | Yalla Car')
@section('titleKey', 'page.notFound')
@section('content')
    <div class="container page-space">
        <div class="page-heading">
            <h1 data-i18n="page.notFound">الصفحة غير موجودة</h1>
        </div>
        @include('components.empty-state', ['headingKey' => 'notfound.empty', 'heading' => 'لم نجد الصفحة المطلوبة', 'detailKey' => 'notfound.empty.desc', 'detail' => 'يمكنك الرجوع إلى الرئيسية أو البحث عن سيارة.'])
        <a href="{{ route('home') }}" class="button primary"><span data-i18n="nav.home">الرئيسية</span></a>
    </div>
@endsection
