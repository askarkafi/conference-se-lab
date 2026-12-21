@extends('layouts.app')
@section('title', __('registration.finance'))
@section('context', __('registration.finance'))
@section('content')
<x-panel heading-id="finance" :heading="__('registration.finance')">
@foreach($conferences as $conference)
<p><a class="secondary-button" href="{{ route('registration.finance',[app()->getLocale(),$conference['id']]) }}">{{ $conference['title'] }}</a></p>
@endforeach
</x-panel>
@endsection
