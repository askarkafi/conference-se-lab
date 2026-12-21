@extends('layouts.app')
@section('title', __('reviews.title'))
@section('context', __('reviews.title'))
@section('content')
@php $params = [app()->getLocale(), $conference, $paper]; @endphp
<div class="page-heading"><h1 dir="auto">{{ $data['title'] }}</h1><p>{{ __('reviews.valid') }}: {{ $data['valid'] }}</p></div>
<a class="secondary-button" href="{{ route('decisions.chair',$params) }}">{{ __('decisions.title') }}</a>
<div class="conference-management">
<x-panel heading-id="grant" :heading="__('reviews.grant')"><form class="conference-form" method="post" action="{{ route('reviews.grant',$params) }}">@csrf
<x-field name="user_id" :label="__('reviews.user_id')"><input id="user_id" name="user_id" type="number" min="1" required></x-field><x-field name="capacity" :label="__('reviews.capacity')"><input id="capacity" name="capacity" type="number" min="1" max="65535" required></x-field><div class="form-field"><label for="reviewer-grant-reason">{{ __('papers.reason') }}</label><input id="reviewer-grant-reason" name="reason" maxlength="500" value="{{ old('reason') }}" aria-describedby="reviewer-grant-hint @error('reason','reviewerGrant') reviewer-grant-error @enderror"><small id="reviewer-grant-hint">{{ __('reviews.capacity_reason_required') }}</small>@error('reason','reviewerGrant')<p id="reviewer-grant-error" class="field-error" role="alert">{{ $message }}</p>@enderror</div><button class="primary-button">{{ __('reviews.grant') }}</button></form></x-panel>
<x-panel heading-id="revoke" :heading="__('reviews.revoke')"><form class="conference-form" method="post" action="{{ route('reviews.revoke',$params) }}">@csrf
<label>{{ __('reviews.reviewer_id') }}<input name="reviewer_id" type="number" min="1" required></label><button class="secondary-button">{{ __('reviews.revoke') }}</button></form></x-panel>
<x-panel heading-id="assess" :heading="__('reviews.assess')"><form class="conference-form" method="post" action="{{ route('reviews.assess',$params) }}">@csrf
<x-field name="reviewer_id" :label="__('reviews.reviewer_id')"><input id="reviewer_id" name="reviewer_id" type="number" min="1" required></x-field>
<x-field name="outcome" :label="__('reviews.assess')"><select id="outcome" name="outcome"><option value="suspected">{{ __('reviews.suspected') }}</option><option value="active">{{ __('reviews.active') }}</option><option value="clear">{{ __('reviews.clear') }}</option></select></x-field>
@foreach(['identity_relation'=>['unknown','same','distinct'],'affiliation_relation'=>['unknown','shared','distinct'],'collaboration_relation'=>['unknown','none','previous']] as $field=>$options)
<x-field :name="$field" :label="__('reviews.'.$field)"><select id="{{ $field }}" name="{{ $field }}">@foreach($options as $option)<option value="{{ $option }}">{{ __('reviews.'.$option) }}</option>@endforeach</select></x-field>
@endforeach
<x-field name="last_collaboration" :label="__('reviews.last_collaboration')"><input id="last_collaboration" name="last_collaboration" type="date"></x-field>
@foreach(['identity_checked','affiliation_checked','collaboration_checked'] as $check)<label class="paper-confirm"><input type="checkbox" name="{{ $check }}" value="1">{{ __('reviews.'.$check) }}</label>@endforeach
<x-field name="reason" :label="__('papers.reason')"><textarea id="reason" name="reason" maxlength="1000" required></textarea></x-field><button class="primary-button">{{ __('reviews.assess') }}</button></form></x-panel>
<x-panel heading-id="invite" :heading="__('reviews.invite')"><form class="conference-form" method="post" action="{{ route('reviews.invite',$params) }}">@csrf
<label>{{ __('reviews.reviewer_id') }}<input name="reviewer_id" type="number" min="1" required></label><x-field name="expiration" :label="__('reviews.expiration')"><input name="expiration" type="datetime-local" required></x-field><button class="primary-button">{{ __('reviews.invite') }}</button></form></x-panel>
<x-panel heading-id="inspect" :heading="__('reviews.inspect')"><form class="conference-form" method="post" action="{{ route('reviews.identities',$params) }}">@csrf
<label>{{ __('reviews.reviewer_id') }}<input name="reviewer_id" type="number" min="1" required></label><label>{{ __('papers.reason') }}<input name="reason" maxlength="500" required></label><button class="secondary-button">{{ __('reviews.inspect') }}</button></form></x-panel>
<x-panel heading-id="conflicts" :heading="__('reviews.assess')">@foreach($data['assessments'] as $entry)<p><bdi>#{{ $entry->reviewer_id }}</bdi> — {{ __('reviews.'.$entry->outcome) }}<br><bdi>{{ $entry->reason }}</bdi></p>@endforeach</x-panel>
<x-panel heading-id="assignments" :heading="__('reviews.invitations')">
@foreach($data['assignments'] as $item)<p><bdi>#{{ $item->id }}</bdi> — {{ __('reviews.'.$item->state) }}</p>
@if(in_array($item->state, ['invited','accepted','submitted','suspended'], true))<form class="conference-form" action="{{ route('reviews.cancel',[...$params,$item->id]) }}" method="post">@csrf<label>{{ __('papers.reason') }}<input name="reason" maxlength="500" required></label><button class="secondary-button">{{ __('reviews.cancel') }}</button></form>@endif
@if($item->state === 'suspended')<form class="conference-form" action="{{ route('reviews.resume',[...$params,$item->id]) }}" method="post">@csrf<label>{{ __('papers.reason') }}<input name="reason" maxlength="500" required></label><button class="secondary-button">{{ __('reviews.resume') }}</button></form>@endif
@endforeach
</x-panel></div>
@endsection
