@extends('layouts.public')
@section('title','السيارات | Yalla Car')
@section('content')
<div class="container page-space"><div class="page-heading"><h1 data-i18n="page.search">نتائج البحث</h1></div>@include('partials.search-form')
<div class="search-layout"><aside class="panel filters"><h2>الفلاتر / Filters</h2><form method="get" action="{{ route('cars.index') }}">
@foreach(['city','pickup','return'] as $context)<input type="hidden" name="{{ $context }}" value="{{ $context==='pickup' ? \App\Services\RentalPeriod::local($start) : ($context==='return' ? \App\Services\RentalPeriod::local($end) : request($context)) }}">@endforeach
@foreach(['brand'=>'Brand / الماركة','max_price'=>'Max JOD/day / أعلى سعر','seats'=>'Passengers / الركاب'] as $key=>$label)<div class="field"><label>{{ $label }}<input name="{{ $key }}" value="{{ request($key) }}"></label></div>@endforeach
<div class="field"><label>Category / الفئة<select name="type"><option value="">All / الكل</option>@foreach(['economy','family','suv','luxury'] as $option)<option value="{{ $option }}" @selected(request('type')===$option)>{{ $option }}</option>@endforeach</select></label></div>
<div class="field"><label>Transmission / ناقل الحركة<select name="transmission"><option value="">All / الكل</option>@foreach(['automatic','manual'] as $option)<option value="{{ $option }}" @selected(request('transmission')===$option)>{{ $option }}</option>@endforeach</select></label></div>
<div class="field"><label>Sort / الترتيب<select name="sort"><option value="price-asc">Price ascending / الأقل</option><option value="price-desc" @selected(request('sort')==='price-desc')>Price descending / الأعلى</option></select></label></div>
<div class="field"><label>Fuel / الوقود<select name="fuel_type"><option value="">All / الكل</option>@foreach(['petrol','diesel','hybrid','electric'] as $fuel)<option value="{{ $fuel }}" @selected(request('fuel_type')===$fuel)>{{ $fuel }}</option>@endforeach</select></label></div><fieldset><legend>Features / المميزات</legend>@foreach($features as $feature)<label><input type="checkbox" name="features[]" value="{{ $feature->id }}" @checked(in_array($feature->id,request('features',[])))><span data-text-ar="{{ ['air-conditioning'=>'تكييف الهواء','bluetooth'=>'بلوتوث','child-seat'=>'مقعد طفل'][$feature->slug] ?? $feature->name_ar }}" data-text-en="{{ $feature->name_en }}">{{ $feature->name_ar }}</span></label>@endforeach</fieldset><button class="button primary" type="submit">بحث / Search</button></form></aside>
<section class="panel results"><h2>السيارات المتاحة / Available vehicles</h2><div class="vehicle-grid">
@forelse($cars as $car)
    @include('components.vehicle-card', ['compare'=>true])
@empty<p class="empty-state" data-i18n="search.empty.desc">جرّب تغيير تواريخ التأجير أو الفلاتر للعثور على سيارات متاحة.</p>@endforelse</div>
<div class="form-actions">@if($cars->previousPageUrl())<a class="button outline" href="{{ $cars->previousPageUrl() }}">Previous / السابق</a>@endif<span>{{ $cars->currentPage() }} / {{ $cars->lastPage() }}</span>@if($cars->nextPageUrl())<a class="button outline" href="{{ $cars->nextPageUrl() }}">Next / التالي</a>@endif</div></section></div>
<section class="panel"><h2>مقارنة حتى 3 سيارات / Compare up to 3</h2><div data-comparison class="form-grid"></div></section></div>
@endsection