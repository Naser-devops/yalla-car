@extends('layouts.public')
@section('title', 'الأسئلة الشائعة | Yalla Car')
@section('titleKey', 'page.faq')
@section('content')
    <div class="container page-space">
        <div class="page-heading">
            <h1 data-i18n="page.faq">الأسئلة الشائعة</h1>
        </div>
        <div class="faq-list">
            <details class="panel faq-item">
                <summary><span data-i18n="faq.book.q">كيف أبحث عن سيارة؟</span>
                </summary>
                <p data-i18n="faq.book.a">اختر مدينة الاستلام وتواريخ التأجير لعرض السيارات المتاحة خلال تلك الفترة.</p>
            </details>
            <details class="panel faq-item">
                <summary><span data-i18n="faq.cost.q">ما الذي تتضمنه التكلفة؟</span>
                </summary>
                <p data-i18n="faq.cost.a">يعرض كل عرض سعر الإيجار والتأمين والرسوم الإلزامية والوديعة المنفصلة قبل إرسال الطلب.</p>
            </details>
            <details class="panel faq-item">
                <summary><span data-i18n="faq.insurance.q">ما شروط التأمين والوديعة؟</span>
                </summary>
                <p data-i18n="faq.insurance.a">تختلف الشروط حسب السيارة والشركة، وتظهر في تفاصيل العرض قبل إرسال طلب الحجز.</p>
            </details>
            <details class="panel faq-item">
                <summary><span data-i18n="faq.cancel.q">كيف يتم إلغاء الحجز؟</span>
                </summary>
                <p data-i18n="faq.cancel.a">يمكنك طلب الإلغاء من صفحة حجوزاتي. تُحدد الرسوم أو المبالغ المستردة وفق السياسة المعروضة لحجزك.</p>
            </details>
            <details class="panel faq-item">
                <summary><span data-i18n="faq.company.q">كيف تنضم شركة تأجير؟</span>
                </summary>
                <p data-i18n="faq.company.a">قدّم طلب الشركة وارفع المستندات المطلوبة للمراجعة، ثم أدر عروضك بعد الموافقة.</p>
            </details>
        </div>
    </div>
@endsection
