@extends('layouts.admin')
@section('title', 'السيارات / Cars | Yalla Car')
@section('content')
<div class="page-heading"><h1>السيارات / Cars</h1></div>
@include('components.live-admin-list',['module'=>'cars','heading'=>'السيارات / Cars'])
@endsection
