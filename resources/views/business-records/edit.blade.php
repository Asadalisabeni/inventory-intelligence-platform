@extends('layouts.app', ['title' => 'Edit '.$definition['singular']])
@section('content')
<div class="page-heading"><div><p class="eyebrow">{{ $definition['module'] }}</p><h1>Edit {{ $definition['singular'] }}</h1><p>{{ $businessRecord->reference_number }}</p></div></div>
<form class="panel max-w-4xl p-6" method="POST" action="{{ route('business-records.update',[$recordType,$businessRecord]) }}">@csrf @method('PUT')
@include('business-records.form')
<div class="mt-6 flex gap-3"><button class="btn-primary">Save changes</button><a class="btn-secondary" href="{{ route('business-records.index',$recordType) }}">Cancel</a></div></form>
@endsection
