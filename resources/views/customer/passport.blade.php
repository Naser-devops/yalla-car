@extends('layouts.public')
@section('content')<div class="container page-space"><h1>جواز الإيجار / Rental passport · {{ $booking->booking_reference }}</h1><p>Hashes detect file changes; they do not prove real-world authenticity. Human review determines disputes.</p>
<div class="two-column">@foreach(['pickup','return'] as $type)<section class="panel"><h2>{{ $type }}</h2>@php($inspection=$booking->inspections->firstWhere('type',\App\Enums\BookingInspectionType::from($type)))
@if($inspection)<dl class="spec-grid"><dt>Odometer</dt><dd>{{ $inspection->odometer_km }} km</dd><dt>Fuel</dt><dd>{{ $inspection->fuel_level }}%</dd><dt>Status</dt><dd>{{ $inspection->status->value }}</dd></dl><p>{{ $inspection->condition_notes }}</p><p>{{ $inspection->damage_description }}</p><p>Company: {{ $inspection->company_confirmed_at ?? 'Pending' }} · Customer: {{ $inspection->customer_confirmed_at ?? 'Pending' }}</p>
@foreach($inspection->images->sortBy('angle') as $image)<figure class="evidence-photo"><img loading="lazy" src="{{ route('evidence.preview', $image) }}" alt="{{ $type }} · {{ $image->angle }}"><figcaption><a href="{{ route('evidence.download', $image) }}">{{ $image->angle }} · evidence {{ $image->id }}</a></figcaption></figure>@endforeach
@if(auth()->user()->role->value!=='admin' && $inspection->status->value==='submitted' && !(auth()->id()===$booking->user_id ? $inspection->customer_confirmed_at : $inspection->company_confirmed_at))<form data-api-form data-reload action="/api/v1/inspections/{{ $inspection->id }}/confirm" method="post"><select name="action"><option value="confirm">Confirm / تأكيد</option><option value="dispute">Dispute / اعتراض</option></select><p role="status"></p><button class="button outline" type="submit">Submit / إرسال</button></form>@elseif(auth()->user()->role->value==='admin' && $inspection->status->value==='disputed' && !$inspection->reviewed_at)<form data-api-form data-reload action="/api/v1/inspections/{{ $inspection->id }}/review" method="post"><label>Review notes<textarea name="review_notes" required></textarea></label><p role="status"></p><button type="submit" class="button outline">Record review</button></form>@endif
@else<p>No inspection / لا يوجد فحص</p>@endif
@if(auth()->id()===$booking->car->company->owner_id && in_array($booking->status->value, $type==='pickup' ? ['confirmed','active'] : ['active','completed']) && (!$inspection || (!$inspection->customer_confirmed_at && !$inspection->company_confirmed_at && $inspection->status->value!=='disputed')))
<form data-api-form data-reload action="/api/v1/bookings/{{ $booking->id }}/inspections" method="post" class="form-grid"><input type="hidden" name="type" value="{{ $type }}"><label>Odometer<input type="number" name="odometer_km" value="{{ $inspection?->odometer_km }}" min="0" required></label><label>Fuel %<input type="number" name="fuel_level" value="{{ $inspection?->fuel_level }}" min="0" max="100" required></label><label>Condition<textarea name="condition_notes">{{ $inspection?->condition_notes }}</textarea></label><label>Damage<textarea name="damage_description">{{ $inspection?->damage_description }}</textarea></label><p role="status"></p><button type="submit" class="button primary">Save inspection / حفظ الفحص</button></form>
@if($inspection)<form method="post" data-upload action="/api/v1/inspections/{{ $inspection->id }}/images"><label>Evidence<input type="file" name="image" accept=".jpg,.jpeg,.png,.webp" required></label><select name="angle">@foreach(['front','rear','left','right','interior','damage'] as $angle)<option>{{ $angle }}</option>@endforeach</select><p role="status"></p><button type="submit" class="button outline">Upload evidence</button></form>@endif @endif</section>@endforeach</div>
<section class="panel stack">
    <h2 data-text-ar="مقارنة حالة السيارة قبل وبعد" data-text-en="Before and after condition comparison">مقارنة حالة السيارة قبل وبعد</h2>
    @foreach(['front','rear','left','right','interior','damage'] as $angle)
        @php($pair = $booking->inspections->mapWithKeys(fn($item) => [$item->type->value => $item->images->where('angle',$angle)]))
        @if($pair->flatten()->isNotEmpty())
            <h3>{{ $angle }}</h3>
            <div class="two-column">
                @foreach(['pickup','return'] as $phase)
                    <div><h4>{{ $phase }}</h4>
                    @forelse($pair->get($phase, collect()) as $photo)
                        <figure class="evidence-photo"><img loading="lazy" src="{{ route('evidence.preview', $photo) }}" alt="{{ $phase }} · {{ $angle }}"></figure>
                    @empty <p data-text-ar="لا توجد صورة" data-text-en="No image">لا توجد صورة</p> @endforelse
                    </div>
                @endforeach
            </div>
        @endif
    @endforeach
</section>
@if(auth()->id()===$booking->user_id && $booking->status->value==='completed' && !$booking->review)<section class="panel"><h2>Review / تقييم</h2><form data-api-form data-reload action="/api/v1/bookings/{{ $booking->id }}/review" method="post"><label>Rating<input type="number" name="rating" min="1" max="5" required></label><label>Comment<textarea name="comment"></textarea></label><p role="status"></p><button type="submit" class="button primary">Publish / نشر</button></form></section>@endif</div>@endsection