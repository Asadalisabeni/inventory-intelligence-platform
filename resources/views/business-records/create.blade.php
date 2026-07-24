@extends('layouts.app', ['title' => 'New '.$definition['singular']])
@section('content')
<div class="page-heading"><div><p class="eyebrow">{{ $definition['module'] }}</p><h1>New {{ $definition['singular'] }}</h1><p>Reference number and audit owner are generated automatically.</p></div></div>
<form class="panel max-w-4xl p-6" method="POST" action="{{ route('business-records.store',$recordType) }}">@csrf
@include('business-records.form',['businessRecord'=>null])
<div class="mt-6 flex gap-3"><button class="btn-primary">Create {{ strtolower($definition['singular']) }}</button><a class="btn-secondary" href="{{ route('business-records.index',$recordType) }}">Cancel</a></div></form>
@endsection
