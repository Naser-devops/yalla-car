@extends('layouts.admin')
@section('title', 'الشركات / Companies | Yalla Car')
@section('content')
<div class="page-heading"><h1>الشركات / Companies</h1></div>
@include('components.live-admin-list',['module'=>'companies','heading'=>'الشركات / Companies'])
@endsection
