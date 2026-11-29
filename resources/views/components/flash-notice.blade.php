@if(session('notice'))
    @php
        $notices = [
            'booking-created' => ['تم إرسال طلب الحجز بنجاح. بانتظار موافقة الشركة قبل الدفع.', 'Booking request sent successfully. Await company approval before payment.'],
            'password-reset-link' => ['إذا كان الحساب موجوداً، تم طلب رابط الاستعادة.', 'If the account exists, a reset link has been requested.'],
            'contact-saved' => ['تم استلام رسالتك بنجاح.', 'Your message was received successfully.'],
            'car-unavailable' => ['السيارة غير متاحة للفترة المطلوبة. اختر سيارة أو فترة أخرى.', 'The car is unavailable for these dates. Choose another car or period.'],
        ];
        $notice = $notices[session('notice')] ?? null;
    @endphp
    @if($notice)
        <section class="container flash-notice {{ session('notice') === 'car-unavailable' ? 'flash-warning' : '' }}" role="status" aria-live="polite">
            <span class="flash-icon" aria-hidden="true">{{ session('notice') === 'car-unavailable' ? '!' : '✓' }}</span>
            <div><strong data-text-ar="{{ $notice[0] }}" data-text-en="{{ $notice[1] }}">{{ $notice[0] }}</strong>
                @if(session('booking_reference'))<p class="muted" dir="ltr" data-no-translate>{{ session('booking_reference') }}</p>@endif
            </div>
        </section>
    @endif
@endif
