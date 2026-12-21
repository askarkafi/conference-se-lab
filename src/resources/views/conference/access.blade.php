@extends('layouts.app')
@section('title', __('access.title'))
@section('context', __('access.title'))
@section('content')
<div class="page-heading"><h1 dir="auto">{{ $data['title'] }}</h1></div>
<x-panel heading-id="roles" :heading="__('access.title')">
@foreach($data['roles'] as $role)<p><bdi>#{{ $role->user_id }}</bdi> — {{ $role->track_id ?? __('access.chair') }} — {{ $role->revoked_at ? __('access.revoked') : __('access.active') }}</p>@endforeach
<form class="conference-form" method="post" action="{{ route('conferences.access.change',[app()->getLocale(),$conference]) }}">@csrf
<x-field name="user_id" :label="__('access.user')"><input id="user_id" name="user_id" type="number" min="1" required></x-field>
<x-field name="track_id" :label="__('access.scope')"><select id="track_id" name="track_id"><option value="">{{ __('access.chair') }}</option>@foreach($data['tracks'] as $track)<option value="{{ $track->id }}">{{ $track->title }}</option>@endforeach</select></x-field>
<button class="primary-button" name="action" value="grant">{{ __('access.grant') }}</button><button class="secondary-button" name="action" value="revoke">{{ __('access.revoke') }}</button>
</form></x-panel>
<x-panel heading-id="reviewers" :heading="__('reviews.grant')">
@foreach($data['reviewers'] as $member)<p>{{ __('access.user') }} #{{ $member->user_id }} — {{ __('reviews.capacity') }} {{ $member->capacity }}</p>
@if(!$member->revoked_at)<form method="post" action="{{ route('conferences.reviewer.revoke',[app()->getLocale(),$conference,$member->id]) }}">@csrf<button class="secondary-button">{{ __('reviews.revoke') }}</button></form>@endif
@endforeach
<form class="conference-form" method="post" action="{{ route('conferences.reviewer.grant',[app()->getLocale(),$conference]) }}">@csrf
<label>{{ __('access.user') }}<input name="user_id" type="number" min="1" required></label>
<x-field name="capacity" :label="__('reviews.capacity')"><input id="capacity" name="capacity" type="number" min="1" max="65535" required></x-field>
<div class="form-field"><label for="reviewer-grant-reason">{{ __('papers.reason') }}</label><input id="reviewer-grant-reason" name="reason" maxlength="500" value="{{ old('reason') }}" aria-describedby="reviewer-grant-hint @error('reason','reviewerGrant') reviewer-grant-error @enderror"><small id="reviewer-grant-hint">{{ __('reviews.capacity_reason_required') }}</small>@error('reason','reviewerGrant')<p id="reviewer-grant-error" class="field-error" role="alert">{{ $message }}</p>@enderror</div><button class="primary-button">{{ __('reviews.grant') }}</button></form>
</x-panel>
@endsection
