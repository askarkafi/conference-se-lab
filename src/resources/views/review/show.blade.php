@extends('layouts.app')
@section('title', __('reviews.title'))
@section('context', __('reviews.title'))
@section('content')
@php $params = [app()->getLocale(), $review['id']]; @endphp
<div class="page-heading"><h1 dir="auto">{{ $review['title'] }}</h1><span class="status-tag">{{ __('reviews.'.$review['state']) }}</span></div>
<div class="conference-management">
<x-panel heading-id="summary" :heading="__('papers.abstract')">
<p dir="auto">{{ $review['abstract'] }}</p><a class="secondary-button" href="{{ route('reviews.file', $params) }}">{{ __('reviews.pdf') }}</a>
</x-panel>
@if($review['state'] === 'accepted')
<x-panel heading-id="form" :heading="__('reviews.form')">
<form class="conference-form" method="post" action="{{ route('reviews.submit', $params) }}">@csrf
@foreach(['quality','originality'] as $criterion)
<x-field :name="$criterion" :label="__('reviews.'.$criterion)"><input id="{{ $criterion }}" name="{{ $criterion }}" type="number" min="1" max="5" required></x-field>
@endforeach
<x-field name="comment" :label="__('reviews.comment')"><textarea id="comment" name="comment" maxlength="5000" required dir="auto"></textarea></x-field>
<button class="primary-button">{{ __('reviews.submit') }}</button>
</form></x-panel>
@endif
<x-panel heading-id="report" :heading="__('reviews.report')">
<form class="conference-form" method="post" action="{{ route('reviews.report', $params) }}">@csrf
<x-field name="kind" :label="__('reviews.report')"><select id="kind" name="kind"><option value="conflict">{{ __('reviews.conflict') }}</option><option value="disclosure">{{ __('reviews.disclosure') }}</option></select></x-field>
<x-conference-input name="reason" :label="__('papers.reason')" maxlength="500" required />
<button class="secondary-button">{{ __('reviews.report') }}</button></form></x-panel>
</div>
@endsection
