@extends('layouts.auth')
@section('title', 'نسيت كلمة المرور | Yalla Car')
@section('content')
    <section class="auth-card">
        <div class="auth-form-side">
            <h1>نسيت كلمة المرور؟</h1>
            <p>أدخل بريدك الإلكتروني وسنرسل إليك رابطًا آمنًا لإعادة تعيين كلمة المرور.</p>
            <form data-api-form action="/forgot-password" method="post">
                @csrf
                <div class="field">
                    <label for="email">البريد الإلكتروني</label>
                    <input id="email" name="email" type="email" autocomplete="email" value="{{ old('email') }}" required>
                </div>
                <p role="status" aria-live="polite"></p>
                <button class="button primary" type="submit">إرسال رابط الاستعادة</button>
            </form>
            <a href="{{ route('login') }}">العودة إلى تسجيل الدخول</a>
        </div>
    </section>
@endsection