<section class="panel price-summary" data-price-summary>
    <h2 data-i18n="price.heading">ملخص التكلفة والشروط</h2>
    <dl>
        <div class="price-row"><dt data-text-ar="السعر اليومي" data-text-en="Daily rental">السعر اليومي</dt><dd data-price="daily">{{ $quote['daily'] }} JOD</dd></div>
        <div class="price-row"><dt data-text-ar="أيام الإيجار" data-text-en="Rental days">أيام الإيجار</dt><dd data-price="days">{{ $quote['days'] }}</dd></div>
        <div class="price-row"><dt data-i18n="price.rent">تكلفة الإيجار</dt><dd data-price="rental">{{ $quote['rental'] }} JOD</dd></div>
        <div class="price-row"><dt data-i18n="price.insurance">التأمين الأساسي</dt><dd data-text-ar="مشمول" data-text-en="Included">مشمول</dd></div>
        <div class="price-row"><dt data-i18n="price.fees">الرسوم الإلزامية</dt><dd data-price="fees">{{ $quote['fees'] }} JOD</dd></div>
        <div class="price-row total"><dt data-i18n="price.total">إجمالي الإيجار</dt><dd data-price="total">{{ $quote['total'] }} JOD</dd></div>
        <div class="price-row"><dt data-i18n="price.deposit">وديعة مستردة منفصلة</dt><dd data-price="deposit">{{ $quote['deposit'] }} JOD</dd></div>
        <div class="price-row"><dt data-i18n="price.excess">التحمل التأميني</dt><dd data-price="excess">{{ $quote['excess'] }} JOD</dd></div>
        <div class="price-row"><dt data-i18n="price.mileage">الكيلومترات المسموحة</dt><dd>{{ $car->mileage_limit ?? '—' }}</dd></div>
        <div class="price-row"><dt data-i18n="price.fuel">سياسة الوقود</dt><dd>{{ $car->fuel_policy }}</dd></div>
    </dl>
    <p class="muted" data-text-ar="الوديعة منفصلة عند الاستلام. يتم الدفع بعد موافقة الشركة." data-text-en="Deposit is separate at pickup. Payment is available after company approval.">الوديعة منفصلة عند الاستلام. يتم الدفع بعد موافقة الشركة.</p>
    <p role="status" data-quote-status></p>
</section>
