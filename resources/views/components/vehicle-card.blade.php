<article class="vehicle-card">
    <div class="vehicle-photo">
        @if($car->images->first())
            <img src="{{ asset('storage/'.$car->images->first()->path) }}" alt="{{ $car->images->first()->alt_text ?: $car->brand.' '.$car->model }}" loading="lazy">
        @endif
    </div>
    <div class="vehicle-card-body">
        <h3>{{ $car->brand }} {{ $car->model }} · {{ $car->year }}</h3>
        <p>{{ $car->company->name }} · {{ $car->pickup_city }}</p>
        <dl class="spec-grid compact">
            <div><dt data-i18n="spec.brand">الماركة</dt><dd>{{ $car->brand }}</dd></div>
            <div><dt data-i18n="spec.seats">المقاعد</dt><dd>{{ $car->seats }}</dd></div>
            <div><dt data-i18n="spec.trans">ناقل الحركة</dt><dd>{{ $car->transmission->value }}</dd></div>
            <div><dt data-text-ar="السعر اليومي" data-text-en="Daily rental">السعر اليومي</dt><dd>{{ $car->daily_price }} JOD</dd></div>
        </dl>
        @if($car->recommendation_reasons)
            <p><span data-text-ar="توصية وفق القواعد" data-text-en="Rules-based match">توصية وفق القواعد</span>: {{ $car->recommendation_score }}/100</p>
            <ul>@foreach($car->recommendation_reasons as $reason)<li>{{ $reason }}</li>@endforeach</ul>
        @endif
        <a class="button outline" href="{{ route('cars.show', array_merge(request()->only('city','pickup','return'), ['car'=>$car->id], isset($start,$end)?['pickup'=>\App\Services\RentalPeriod::local($start),'return'=>\App\Services\RentalPeriod::local($end)]:[])) }}" data-text-ar="التفاصيل" data-text-en="Details">التفاصيل</a>
        @if($compare ?? false)
            <label class="check"><input type="checkbox" data-compare value="{{ $car->id }}" data-name="{{ $car->brand.' '.$car->model }}" data-price="{{ $car->daily_price }}" data-deposit="{{ $car->deposit_amount }}" data-seats="{{ $car->seats }}" data-fees="{{ $car->mandatory_fee }}" data-excess="{{ $car->insurance_excess }}" data-company="{{ $car->company->name }}" data-transmission="{{ $car->transmission->value }}" data-fuel="{{ $car->fuel_policy }}" data-insurance="{{ $car->insurance_description }}"><span data-text-ar="مقارنة" data-text-en="Compare">مقارنة</span></label>
        @endif
    </div>
</article>
