@extends('layouts.admin')
@section('title', 'الحجوزات / Bookings | Yalla Car')
@section('content')
<div class="page-heading"><h1>الحجوزات / Bookings</h1></div>
@include('components.live-admin-list',['module'=>'bookings','heading'=>'الحجوزات / Bookings'])
<section data-bookings data-role="admin"><h2>Booking actions / إدارة الحجوزات</h2><p role="status"></p><div data-list></div></section>@endsection
