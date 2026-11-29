@extends('layouts.public')
@section('title', 'تفاصيل السيارة | Yalla Car')
@section('titleKey', 'page.details')
@section('content')
<div class="container page-space">
    <div class="page-heading"><h1>{{ $car->brand }} {{ $car->model }} · {{ $car->year }}</h1></div>
    <div class="two-column">
        <div class="stack">
            <section class="panel">
                @include('components.gallery')
                <h2 data-i18n="details.specs">المواصفات</h2>
                <dl class="spec-grid">
                    @foreach(['brand'=>'spec.brand','model'=>'spec.model','seats'=>'spec.seats','transmission'=>'spec.trans','fuel_type'=>'spec.fuel','pickup_location'=>'spec.pickup'] as $field=>$key)
                        <div><dt data-i18n="{{ $key }}">{{ $field }}</dt><dd>{{ $car->$field instanceof \BackedEnum ? $car->$field->value : $car->$field }}</dd></div>
                    @endforeach
                </dl>
                <p>{{ $car->description }}</p>
                <h2 data-i18n="details.features">مميزات السيارة</h2>
                @forelse($car->features as $feature)
                    <span class="badge" data-text-ar="{{ $feature->name_ar }}" data-text-en="{{ $feature->name_en }}">{{ $feature->name_ar }}</span>
                @empty
                    @include('components.empty-state', ['headingKey'=>'details.features.empty','heading'=>'لا توجد مواصفات إضافية','detailKey'=>'','detail'=>''])
                @endforelse
            </section>
            <section class="panel">
                <h2 data-i18n="details.company">شركة التأجير</h2>
                <h3>{{ $car->company->name }}</h3>
                <p>{{ $car->company->description }}</p><p>{{ $car->company->city }}</p>
            </section>
            <section class="panel">
                <h2 data-i18n="details.policies">شروط التأجير</h2>
                <p>{{ $car->insurance_description }}</p><p>{{ $car->fuel_policy }}</p>
                <p data-text-ar="الإلغاء مجاناً قبل 48 ساعة أو خلال 4 ساعات من التأكيد مع بقاء أكثر من 24 ساعة للاستلام. خلاف ذلك 10% من 24 إلى 48 ساعة، و25% قبل أقل من 24 ساعة." data-text-en="Full eligible refund at least 48 hours before pickup, or within 4 hours of confirmation with more than 24 hours remaining; otherwise 10% fee at 24–48 hours and 25% below 24 hours.">الإلغاء مجاناً قبل 48 ساعة أو خلال 4 ساعات من التأكيد مع بقاء أكثر من 24 ساعة للاستلام. خلاف ذلك 10% من 24 إلى 48 ساعة، و25% قبل أقل من 24 ساعة.</p>
            </section>
            <section class="panel">
                <h2 data-i18n="details.reviews">التقييمات</h2>
                @forelse($reviews as $rental)
                    <p>{{ $rental->review->rating }}/5 · {{ $rental->review->comment }}</p>
                @empty
                    @include('components.empty-state', ['headingKey'=>'details.reviews.empty','heading'=>'لا توجد تقييمات موثقة','detailKey'=>'details.reviews.empty.desc','detail'=>'التقييمات ترتبط بالحجوزات المكتملة.'])
                @endforelse
            </section>
            <a class="button outline" href="{{ route('cars.index', request()->only('city','pickup','return','type')) }}" data-i18n="details.back">العودة للبحث</a>
        </div>
        <aside class="sticky-summary stack">
            @include('components.price-summary')
            <p>{{ \App\Services\RentalPeriod::local($start) }} — {{ \App\Services\RentalPeriod::local($end) }}</p>
            @if($available)
                <a class="button primary" href="{{ route('booking', ['car'=>$car->id,'pickup'=>\App\Services\RentalPeriod::local($start),'return'=>\App\Services\RentalPeriod::local($end)]) }}" data-text-ar="طلب حجز" data-text-en="Request booking">طلب حجز</a>
            @else
                <p role="status" data-text-ar="السيارة غير متاحة للفترة المختارة" data-text-en="Vehicle unavailable for these dates">السيارة غير متاحة للفترة المختارة</p>
            @endif
        </aside>
    </div>
</div>
@endsection
