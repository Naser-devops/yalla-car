@extends('layouts.public')
@section('title', 'تواصل معنا | Yalla Car')
@section('titleKey', 'page.contact')
@section('content')
    <div class="container page-space">
        <div class="page-heading">
            <h1 data-i18n="page.contact">تواصل معنا</h1>
        </div>
        <div class="two-column">
            <section class="panel">
                <h2 data-i18n="contact.form">أرسل رسالة</h2>
                <form class="preview-form" data-api-form action="/contact" method="post">
                    @csrf
                    <div class="form-grid">
                        <div class="field"><label data-i18n="driver.name" for="name">الاسم الكامل</label><input type="text" id="name" name="name" required>
                        </div>
                        <div class="field"><label data-i18n="driver.email" for="email">البريد الإلكتروني</label><input type="email" id="email" name="email" required>
                        </div>
                    </div>
                    <div class="field"><label data-i18n="contact.subject" for="subject">الموضوع</label><select id="subject" name="subject" required><option value="" data-i18n="contact.subject.any">اختر الموضوع</option><option value="general" data-i18n="contact.subject.general">استفسار عام</option><option value="booking" data-i18n="contact.subject.booking">الحجز</option><option value="company" data-i18n="contact.subject.company">الشركات</option></select>
                    </div>
                    <div class="field"><label data-i18n="contact.message" for="message">الرسالة</label><textarea id="message" name="message" rows="4" required></textarea>
                    </div>
                    <div class="form-actions"><button class="button primary" type="submit"><span data-i18n="contact.send">إرسال الرسالة</span></button>
                    </div>
                    <p role="status"></p>
                </form>
            </section>
            <section class="panel">
                <h2 data-i18n="contact.help">المساعدة</h2>
                <p data-i18n="contact.no">سيصلك رد فريق الدعم على البريد الإلكتروني الذي أدخلته.</p><a href="{{ route('faq') }}" class="button outline"><span data-i18n="nav.faq">الأسئلة الشائعة</span></a>
                </section>
            </div>
        </div>
    @endsection
