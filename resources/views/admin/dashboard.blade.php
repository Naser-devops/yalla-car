@extends('layouts.admin')
@section('title','لوحة الأدمن | Yalla Car')
@section('content')
<div data-admin-dashboard>
<div class="page-heading"><h1 data-i18n="page.adminDashboard">لوحة الأدمن</h1></div>
<div class="stat-grid"><article class="stat-card panel"><h2>الشركات / Companies</h2><strong data-count="companies">—</strong></article><article class="stat-card panel"><h2>السيارات / Cars</h2><strong data-count="cars">—</strong></article><article class="stat-card panel"><h2>الحجوزات / Bookings</h2><strong data-count="bookings">—</strong></article><article class="stat-card panel"><h2>العملاء / Customers</h2><strong data-count="customers">—</strong></article><article class="stat-card panel"><h2>إجمالي المدفوعات / Gross captured</h2><strong data-count="paid">—</strong></article></div>
<p role="status"></p><section class="panel"><h2>آخر الحجوزات / Recent bookings</h2><div class="table-scroll"><table><thead><tr><th>Reference</th><th>Customer</th><th>Pickup (UTC)</th><th>JOD</th><th>Status</th></tr></thead><tbody></tbody></table></div></section>
<section class="panel"><h2>النشاطات الأخيرة / Recent activities</h2><ul data-activities></ul></section></div>
@endsection