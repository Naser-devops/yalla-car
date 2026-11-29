@extends('layouts.admin')
@section('title', 'العملاء / Customers | Yalla Car')
@section('content')
<div class="page-heading"><h1>العملاء / Customers</h1></div>
@include('components.live-admin-list',['module'=>'users','heading'=>'العملاء / Customers'])
@endsection
