@extends('layouts.public')
@section('title', 'الحجز | Yalla Car')
@section('titleKey', 'page.booking')
@section('content')
<div class="container page-space">
    <div class="page-heading"><h1 data-i18n="page.booking">الحجز</h1></div>
    <ol class="steps">
        <li data-i18n="steps.search">البحث</li><li data-i18n="steps.compare">المقارنة</li><li data-i18n="steps.details">التفاصيل</li><li aria-current="step" data-i18n="steps.checkout">الحجز</li><li data-i18n="steps.manage">متابعة الحجز</li>
    </ol>
    <div class="two-column">
        <div class="stack">
            <section class="panel">
                <h2>{{ $car->brand }} {{ $car->model }} · {{ $car->year }}</h2>
                <p>{{ $car->company->name }} · {{ $car->pickup_location }}</p>
                <h2 data-i18n="booking.driver">بيانات السائق</h2>
                <form method="post" action="{{ route('booking.store') }}" data-booking-form data-quote-url="{{ url('/cars/'.$car->id.'/quote') }}" class="form-grid">
                    @csrf
                    <input type="hidden" name="car_id" value="{{ $car->id }}">
                    <input type="hidden" name="accepted_total" value="{{ $quote['total'] }}">
                    <div class="field"><label for="driverName" data-i18n="driver.name">الاسم الكامل</label><input id="driverName" name="driver_name" value="{{ old('driver_name', auth()->user()->name) }}" required maxlength="150"></div>
                    <div class="field"><label for="driverPhone" data-i18n="driver.phone">رقم الهاتف</label><input type="tel" id="driverPhone" name="driver_phone" value="{{ old('driver_phone', auth()->user()->phone) }}" maxlength="25" required></div>
                    <div class="field"><label for="driverEmail" data-i18n="driver.email">البريد الإلكتروني</label><input id="driverEmail" value="{{ auth()->user()->email }}" readonly></div>
                    <div class="field"><label for="driverLicense" data-i18n="driver.license">رقم رخصة القيادة</label><input id="driverLicense" name="driver_license_number" maxlength="100" required></div>
                    <div class="field"><label for="pickup" data-i18n="search.pickup">تاريخ الاستلام</label><input type="datetime-local" id="pickup" name="start_at" value="{{ \App\Services\RentalPeriod::local($start) }}" required></div>
                    <div class="field"><label for="return" data-i18n="search.return">تاريخ الإرجاع</label><input type="datetime-local" id="return" name="end_at" value="{{ \App\Services\RentalPeriod::local($end) }}" required></div>
                    <p class="muted">Asia/Amman · UTC+03:00</p>
                    <label class="check"><input type="checkbox" name="terms" value="1" required><span data-i18n="terms.agree">أوافق على شروط التأجير والاستخدام</span></label>
                    <a href="{{ route('terms') }}" data-i18n="nav.terms">الشروط</a>
                    <p role="status" aria-live="polite"></p>
                    <noscript><p class="muted">عند تغيير التواريخ، عد إلى نتائج البحث لتحديث السعر أولاً. / To change dates, return to search to update your quote.</p></noscript>
                    <div class="form-actions"><button type="submit" class="button primary" data-text-ar="إرسال طلب الحجز" data-text-en="Request booking">إرسال طلب الحجز</button></div>
                </form>
            </section>
            <a class="button outline" href="{{ route('cars.show', ['car'=>$car->id,'pickup'=>\App\Services\RentalPeriod::local($start),'return'=>\App\Services\RentalPeriod::local($end)]) }}" data-i18n="booking.back">العودة لتفاصيل السيارة</a>
        </div>
        <aside class="sticky-summary">@include('components.price-summary')</aside>
    </div>
</div>
@endsection
