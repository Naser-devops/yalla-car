@extends('layouts.auth')
@section('title', 'إنشاء حساب | Yalla Car')
@section('titleKey', 'page.register')
@section('content')
    <div class="auth-card">
        <div class="auth-form-side">
            <div class="page-heading">
                <h1 data-i18n="page.register">إنشاء حساب</h1>
            </div>
            <form class="preview-form" data-api-form action="/register" method="post"> @csrf
                <div class="form-grid">
                    <div class="field"><label data-i18n="driver.name" for="name">الاسم الكامل</label><input type="text" name="name" id="name" >
                    </div>
                    <div class="field"><label data-i18n="driver.email" for="email">البريد الإلكتروني</label><input type="email" name="email" id="email" >
                    </div>
                    <div class="field"><label data-i18n="driver.phone" for="phone">رقم الهاتف</label><input type="tel" name="phone" id="phone" >
                    </div>
                    <div class="field"><label data-i18n="auth.password" for="password">كلمة المرور</label>
                        <div class="password-field"><input type="password" name="password" id="password"  autocomplete="new-password"><button type="button" class="text-button" data-password="password"><span data-i18n="ui.show">إظهار</span></button>
                        </div>
                    </div>
                    <div class="field"><label data-i18n="auth.confirmPassword" for="passwordConfirm">تأكيد كلمة المرور</label>
                        <div class="password-field"><input type="password" name="password_confirmation" id="passwordConfirm"  autocomplete="new-password"><button type="button" class="text-button" data-password="passwordConfirm"><span data-i18n="ui.show">إظهار</span></button>
                        </div>
                    </div>
                </div>
                <p><a href="{{ route('terms') }}"><span data-i18n="nav.terms">الشروط</span></a> · <a href="{{ route('privacy') }}"><span data-i18n="nav.privacy">الخصوصية</span></a>
                </p>
                <div class="form-actions"><button class="button primary" type="submit"><span data-i18n="auth.create">إنشاء حساب</span></button>
                </div>
                <p role="status" aria-live="polite"></p>
            </form><a href="{{ route('login') }}"><span data-i18n="nav.login">دخول</span></a>
        </div>
        <aside class="auth-visual">
            <h2 data-i18n="auth.visual">استأجر بثقة</h2>
            <p data-i18n="auth.visualdesc">بحث واضح. حجز أبسط. شروط شفافة.</p>
        </aside>
    </div>
@endsection
