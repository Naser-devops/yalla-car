@extends('layouts.admin')
@section('content')
<div class="page-heading"><h1>مراجعة الشركات / Company review</h1></div>
@include('components.live-admin-list',['module'=>'companies','heading'=>'الشركات / Companies'])
@include('components.documents',['kind'=>'companies'])
@include('components.documents',['kind'=>'cars'])
<section class="panel" data-banks><h2>Bank review / مراجعة البنوك</h2><p role="status"></p><div data-list></div></section><section class="panel"><h2>Offer company commission / عرض عمولة الشركة</h2><form method="post" data-offer><label>Company ID<input name="company_id" type="number" required></label><label>Commission %<input name="commission_rate" type="number" min="0" max="100" step="0.01" required></label><p>Existing accepted agreements and bookings are preserved. Owner acceptance is required.</p><p role="status"></p><button class="button primary" type="submit">Issue offer / إصدار عرض</button></form></section>@endsection
