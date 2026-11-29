@extends('layouts.auth')
@section('title', 'دخول الأدمن | Yalla Car')
@section('titleKey', 'page.adminLogin')
@section('content')
    <div class="auth-card">
        <div class="auth-form-side">
            <div class="page-heading">
                <h1 data-i18n="page.adminLogin">دخول الأدمن</h1>
            </div>
            <form class="preview-form" data-api-form action="/login" method="post"> @csrf
                <div class="field"><label data-i18n="driver.email" for="adminEmail">البريد الإلكتروني</label><input type="email" name="email" required autocomplete="username" id="adminEmail" >
                </div>
                <div class="field"><label data-i18n="auth.password" for="adminPassword">كلمة المرور</label>
                    <div class="password-field"><input type="password" name="password" required id="adminPassword"  autocomplete="current-password"><button type="button" class="text-button" data-password="adminPassword"><span data-i18n="ui.show">إظهار</span></button>
                    </div>
                </div>
                <div class="form-actions"><button class="button primary" type="submit"><span data-i18n="auth.signin">تسجيل الدخول</span></button>
                </div>
                <p role="status" aria-live="polite"></p>
            </form>
        </div>
        <aside class="auth-visual">
            <h2 data-i18n="auth.visual">استأجر بثقة</h2>
            <p data-i18n="auth.visualdesc">بحث واضح. حجز أبسط. شروط شفافة.</p>
        </aside>
    </div>
@endsection
