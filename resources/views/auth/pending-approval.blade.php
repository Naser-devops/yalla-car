@extends('layouts.auth')
@section('title', 'مراجعة طلب الشركة | Yalla Car')
@section('titleKey', 'page.pending')
@section('content')
    <div class="auth-card">
        <div class="auth-form-side">
            <div class="page-heading">
                <h1 data-i18n="page.pending">مراجعة طلب الشركة</h1>
            </div>
            <h2>{{ auth()->user()->company->name }}</h2><p>{{ auth()->user()->company->status->value }}</p><p>{{ auth()->user()->company->rejection_reason }}</p>
            <a href="{{ route('company.dashboard') }}" class="button outline">لوحة الشركة والوثائق / Company workspace and documents</a>
        </div>
        <aside class="auth-visual">
            <h2 data-i18n="auth.visual">استأجر بثقة</h2>
            <p data-i18n="auth.visualdesc">بحث واضح. حجز أبسط. شروط شفافة.</p>
        </aside>
    </div>
@endsection
