@extends('layouts.auth')
@section('title', 'تسجيل الدخول | Yalla Car')
@section('titleKey', 'page.login')
@section('content')
    <div class="auth-card">
        <div class="auth-form-side">
            <div class="page-heading">
                <h1 data-i18n="page.login">تسجيل الدخول</h1>
            </div>
            <div class="tabs" data-tabs>
                <div role="tablist" aria-label="Account type"><button type="button" role="tab" id="tab-customer" aria-controls="login-customer" aria-selected="true"><span data-i18n="auth.customer">عميل</span></button><button type="button" role="tab" id="tab-company" aria-controls="login-company" aria-selected="false"><span data-i18n="auth.company">شركة</span></button>
                </div>
                <section role="tabpanel" id="login-customer" aria-labelledby="tab-customer">
                    <form class="preview-form" data-api-form action="/login" method="post"> @csrf
                        <div class="field"><label data-i18n="driver.email" for="customerEmail">البريد الإلكتروني</label><input type="email" name="email" required autocomplete="username" id="customerEmail" >
                        </div>
                        <div class="field"><label data-i18n="auth.password" for="customerPassword">كلمة المرور</label>
                            <div class="password-field"><input type="password" name="password" required id="customerPassword"  autocomplete="current-password"><button type="button" class="text-button" data-password="customerPassword"><span data-i18n="ui.show">إظهار</span></button>
                            </div>
                        </div>
                        <div class="form-actions"><button class="button primary" type="submit"><span data-i18n="auth.signin">تسجيل الدخول</span></button>
                        </div>
                        <p role="status" aria-live="polite"></p>
                    </form><a href="{{ route('register') }}"><span data-i18n="auth.create">إنشاء حساب</span></a>
                </section>
                <section role="tabpanel" id="login-company" aria-labelledby="tab-company" hidden>
                    <form class="preview-form" data-api-form action="/login" method="post"> @csrf
                        <div class="field"><label data-i18n="driver.email" for="companyEmail">البريد الإلكتروني</label><input type="email" name="email" required autocomplete="username" id="companyEmail" >
                        </div>
                        <div class="field"><label data-i18n="auth.password" for="companyPassword">كلمة المرور</label>
                            <div class="password-field"><input type="password" name="password" required id="companyPassword"  autocomplete="current-password"><button type="button" class="text-button" data-password="companyPassword"><span data-i18n="ui.show">إظهار</span></button>
                            </div>
                        </div>
                        <div class="form-actions"><button class="button primary" type="submit"><span data-i18n="auth.signin">تسجيل الدخول</span></button>
                        </div>
                        <p role="status" aria-live="polite"></p>
                    </form><a href="{{ route('company.register') }}"><span data-i18n="companies.register">سجّل شركتك</span></a> · 
                </section>
            </div>
        </div>
        <aside class="auth-visual">
            <h2 data-i18n="auth.visual">استأجر بثقة</h2>
            <p data-i18n="auth.visualdesc">بحث واضح. حجز أبسط. شروط شفافة.</p>
        </aside>
    </div>
<p><a href="/forgot-password">Forgot password / نسيت كلمة المرور</a></p>@endsection
