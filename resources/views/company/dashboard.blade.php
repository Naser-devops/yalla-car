@extends('layouts.company')
@section('content')
    <div class="page-heading">
        <h1>لوحة الشركة / Company workspace</h1>
    </div>
    <section class="panel">
        <h2>{{ auth()->user()->company->name }}</h2>
        <p>Status / الحالة: {{ auth()->user()->company->status->value }}</p>
        <p>Agreement commission: {{ auth()->user()->company->offered_commission_rate }}% of rental amount.</p>
        @if (auth()->user()->company->status->value === 'approved')
            <form data-api-form action="/api/v1/company/agreement" method="post">
                <input type="hidden" name="offer_version" value="{{ auth()->user()->company->offered_agreement_version }}">
                <label><input type="checkbox" name="accepted" value="1" required>I accept version {{ auth()->user()->company->offered_agreement_version }} / أوافق على الاتفاقية</label>
                <p role="status"></p>
                <button class="button primary" type="submit">Accept agreement / قبول</button>
            </form>
        @else
            <p data-text-ar="يتاح قبول الاتفاقية بعد اعتماد الشركة." data-text-en="Agreement acceptance becomes available after company approval.">
                يتاح قبول الاتفاقية بعد اعتماد الشركة.
            </p>
        @endif
    </section>
    @include('components.documents', ['kind' => 'companies', 'parentId' => auth()->user()->company->id])
    @include('components.documents', ['kind' => 'cars'])
    <section class="panel">
        <h2>Profile / بيانات الشركة</h2>
        <form data-api-form data-method="PATCH" action="/api/v1/company/profile" method="post" class="form-grid">
            @foreach (['name', 'email', 'phone', 'city', 'address', 'description'] as $field)
                <label>{{ $field }}<input name="{{ $field }}" value="{{ auth()->user()->company->$field }}"></label>
            @endforeach
            <p role="status"></p>
            <button class="button primary" type="submit">Save / حفظ</button>
        </form>
    </section>
    <section class="panel">
        <h2>Bank details / بيانات البنك</h2>
        <p>Current: {{ auth()->user()->company->bankAccount?->status?->value ?? 'Not submitted' }} · ****{{ auth()->user()->company->bankAccount?->iban_last_four }}</p>
        <form data-api-form data-reload data-method="PUT" action="/api/v1/company/bank" method="post" class="form-grid">
            @foreach (['bank_name', 'account_holder_name', 'iban'] as $field)
                <label>{{ $field }}<input name="{{ $field }}" required autocomplete="off"></label>
            @endforeach
            <p>Changing these details resets verification. No payouts are executed.</p>
            <p role="status"></p>
            <button type="submit" class="button primary">Submit / إرسال</button>
        </form>
    </section>
@endsection