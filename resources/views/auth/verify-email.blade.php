@extends('layouts.auth')
@section('title', 'تأكيد البريد الإلكتروني | Yalla Car')
@section('content')
    <section class="auth-card">
        <div class="auth-form-side">
            <h1>تأكيد البريد الإلكتروني</h1>
            <p>أرسلنا رابط التحقق إلى <strong>{{ auth()->user()->email }}</strong>. افتح الرابط لإكمال إعداد حسابك.</p>
            @if (session('status') === 'verification-link-sent')
                <p role="status" aria-live="polite">تم إرسال رابط تحقق جديد.</p>
            @elseif (session('status') === 'email-verified')
                <p role="status" aria-live="polite">تم تأكيد بريدك الإلكتروني.</p>
            @endif
            <form action="{{ route('verification.send') }}" method="post">
                @csrf
                <button class="button primary" type="submit">إعادة إرسال رابط التحقق</button>
            </form>
            <form action="/logout" method="post">
                @csrf
                <button class="text-button" type="submit">تسجيل الخروج</button>
            </form>
        </div>
    </section>
@endsection
