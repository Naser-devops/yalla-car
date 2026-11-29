@extends('layouts.auth')
@section('title', 'تعيين كلمة مرور جديدة | Yalla Car')
@section('content')
    <section class="auth-card">
        <div class="auth-form-side">
            <h1>تعيين كلمة مرور جديدة</h1>
            <p>اختر كلمة مرور قوية لا تقل عن 10 أحرف.</p>
            <form data-api-form action="/reset-password" method="post">
                @csrf
                <input type="hidden" name="token" value="{{ request()->route('token') }}">
                <div class="field">
                    <label for="email">البريد الإلكتروني</label>
                    <input id="email" name="email" type="email" autocomplete="email" value="{{ old('email', request('email')) }}" required>
                </div>
                <div class="field">
                    <label for="password">كلمة المرور الجديدة</label>
                    <input id="password" name="password" type="password" autocomplete="new-password" minlength="10" required>
                </div>
                <div class="field">
                    <label for="password_confirmation">تأكيد كلمة المرور الجديدة</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" minlength="10" required>
                </div>
                <p role="status" aria-live="polite"></p>
                <button class="button primary" type="submit">حفظ كلمة المرور</button>
            </form>
        </div>
    </section>
@endsection