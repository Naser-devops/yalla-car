@extends('layouts.public')
@section('title', 'حجوزاتي | Yalla Car')
@section('titleKey', 'nav.bookings')
@section('content')
<div class="container page-space bookings-page">
    <div class="page-heading booking-heading">
        <div><h1 data-i18n="nav.bookings">حجوزاتي</h1><p data-text-ar="تابع طلباتك وحالة الدفع والتأجير." data-text-en="Track your requests, payments and rentals.">تابع طلباتك وحالة الدفع والتأجير.</p></div>
        <a href="{{ route('cars.index') }}" class="button primary" data-text-ar="استكشف السيارات" data-text-en="Explore cars">استكشف السيارات</a>
    </div>
    <section data-bookings data-role="customer">
        <p role="status" aria-live="polite" class="muted"></p>
        <div data-list class="stack">
            @forelse($bookings as $booking)
                <article class="panel booking-card">
                    <h2 dir="ltr">{{ $booking->booking_reference }}</h2>
                    <p>{{ $booking->car?->brand }} {{ $booking->car?->model }} · {{ $booking->status->value }}</p>
                    <p dir="ltr">{{ $booking->start_at->copy()->timezone('Asia/Amman')->format('Y-m-d H:i') }} — {{ $booking->end_at->copy()->timezone('Asia/Amman')->format('Y-m-d H:i') }}</p>
                    <p>{{ $booking->total_price }} JOD</p>
                    <a href="{{ url('/bookings/'.$booking->id.'/passport') }}" class="button outline" data-text-ar="جواز الإيجار والتقييم" data-text-en="Rental passport and review">جواز الإيجار والتقييم</a>
                </article>
            @empty
                <section class="panel bookings-empty"><h2 data-text-ar="لا توجد حجوزات بعد" data-text-en="No bookings yet">لا توجد حجوزات بعد</h2><p data-text-ar="اختر سيارة وأرسل طلب الحجز الأول." data-text-en="Choose a car and send your first booking request.">اختر سيارة وأرسل طلب الحجز الأول.</p><a href="{{ route('cars.index') }}" class="button primary" data-text-ar="استكشف السيارات" data-text-en="Explore cars">استكشف السيارات</a></section>
            @endforelse
            @if($bookings->hasPages())
                <div class="form-actions">
                    @if($bookings->previousPageUrl())<a class="button outline" href="{{ $bookings->previousPageUrl() }}" data-text-ar="السابق" data-text-en="Previous">السابق</a>@endif
                    <span>{{ $bookings->currentPage() }} / {{ $bookings->lastPage() }}</span>
                    @if($bookings->nextPageUrl())<a class="button outline" href="{{ $bookings->nextPageUrl() }}" data-text-ar="التالي" data-text-en="Next">التالي</a>@endif
                </div>
            @endif
        </div>
        <noscript><p class="panel">الحجوزات معروضة أعلاه. فعّل JavaScript للدفع والإلغاء. / Bookings are shown above. Enable JavaScript for payments and cancellation.</p></noscript>
    </section>
</div>
@endsection
