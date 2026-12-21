@extends('layouts.app')
@section('title', __('decisions.title'))
@section('context', __('decisions.title'))
@section('content')
@php $params=[app()->getLocale(),$conference,$paper]; @endphp
<div class="page-heading"><h1 dir="auto">{{ $data['paper']['title'] }}</h1><p>{{ __('decisions.valid') }} {{ $data['valid'] }} / {{ $data['minimum'] }}</p></div>
<a class="secondary-button" href="{{ route('program.workspace',[app()->getLocale(),$conference]) }}">{{ __('program.title') }}</a>
<div class="conference-management">
<x-panel heading-id="review-results" :heading="__('decisions.reviews')">
@forelse($data['reviews'] as $review)<p>{{ __('reviews.quality') }}: {{ $review->quality }} · {{ __('reviews.originality') }}: {{ $review->originality }}</p><p dir="auto">{{ $review->comment }}</p>@if($review->response)<p dir="auto">{{ __('decisions.responses') }}: {{ $review->response }}</p>@endif
@if($data['response_enabled'])<form class="conference-form" method="post" action="{{ route('responses.release',[...$params,$review->assignment_id]) }}">@csrf<label>{{ __('decisions.public_comment') }}<textarea name="comment" required maxlength="5000"></textarea></label><label><input type="checkbox" name="anonymous" value="1" required>{{ __('decisions.anonymous_verified') }}</label><button class="secondary-button">{{ __('decisions.release_comment') }}</button></form>@endif
@empty<p>{{ __('reviews.empty') }}</p>@endforelse
@if($data['withdrawal'])<p class="notice">{{ __('decisions.withdrawal_requested') }}</p>@endif
</x-panel>
@if(!$data['publication'])
<x-panel heading-id="internal" :heading="__('decisions.internal')">
@if($data['decision'])<p>{{ __('papers.state.'.$data['decision']->outcome) }}</p><p dir="auto">{{ $data['decision']->reason }}</p>@endif
@if($data['valid']<$data['minimum'])<p id="decision-minimum" class="field-error" role="status">{{ __('decisions.minimum_required',['minimum'=>$data['minimum']]) }}</p>@endif
<form class="conference-form" method="post" action="{{ route('decisions.record',$params) }}">@csrf
<x-field name="outcome" :label="__('decisions.outcome')"><select id="outcome" name="outcome"><option value="accepted">{{ __('papers.state.accepted') }}</option><option value="rejected">{{ __('papers.state.rejected') }}</option></select></x-field>
<x-field name="reason" :label="__('papers.reason')"><textarea id="reason" name="reason" maxlength="5000" required>{{ old('reason',$data['decision']?->reason) }}</textarea></x-field><button class="primary-button" @disabled($data['valid']<$data['minimum'])>{{ __('decisions.record') }}</button></form>
@if($data['decision'])<form method="post" action="{{ route('decisions.publish',$params) }}">@csrf<button class="primary-button" @disabled($data['valid']<$data['minimum'])>{{ __('decisions.publish') }}</button></form>@endif
</x-panel>
@else
<x-panel heading-id="publication" :heading="__('decisions.published')"><p>{{ __('papers.state.'.$data['publication']->outcome) }} — {{ __('papers.version',['number'=>$data['publication']->version]) }}</p>
@if(in_array($data['paper']['status'],['accepted','rejected'],true))<form class="conference-form" method="post" action="{{ route('decisions.correct',$params) }}">@csrf<input type="hidden" name="expected" value="{{ $data['publication']->id }}"><x-field name="outcome" :label="__('decisions.outcome')"><select id="outcome" name="outcome"><option value="accepted">{{ __('papers.state.accepted') }}</option><option value="rejected">{{ __('papers.state.rejected') }}</option></select></x-field><x-field name="reason" :label="__('papers.reason')"><textarea id="reason" name="reason" maxlength="5000" required></textarea></x-field><button class="secondary-button">{{ __('decisions.correct') }}</button></form>@endif
<form method="post" action="{{ route('decisions.retry',$params) }}">@csrf<button class="secondary-button">{{ __('decisions.retry') }}</button></form></x-panel>
@endif
</div>@endsection
