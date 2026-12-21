@extends('layouts.app')
@section('title', __('registration.settings'))
@section('context', __('registration.settings'))
@section('content')
<x-panel heading-id="settings" :heading="__('registration.settings')">
<form class="conference-form" method="post" action="{{ route('registration.settings.save',[app()->getLocale(),$conference]) }}">@csrf
@foreach(['capacity'=>1,'amount'=>0,'reservation_minutes'=>15] as $field=>$default)
<x-field :name="$field" :label="__('registration.'.$field)"><input id="{{ $field }}" name="{{ $field }}" type="number" min="{{ $field==='amount' ? 0 : 1 }}" value="{{ old($field,$policy?->$field ?? $default) }}" required></x-field>
@endforeach
@foreach(['opens_at','closes_at'] as $field)
<x-field :name="$field" :label="__('registration.'.$field)"><input id="{{ $field }}" name="{{ $field }}" type="datetime-local" value="{{ old($field,$policy ? \Illuminate\Support\Carbon::parse($policy->$field)->format('Y-m-d\TH:i') : '') }}" required></x-field>
@endforeach
<button class="primary-button">{{ __('registration.save') }}</button>
</form></x-panel>
@endsection
