@extends('layouts.app')
@section('title', __('registration.title'))
@section('context', __('registration.title'))
@section('content')
<x-panel heading-id="registration" :heading="__('registration.title')">
@if($policy)
<p>{{ __('registration.amount') }} <bdi>{{ $policy->amount }}</bdi></p>
@if(now()->gte(\Illuminate\Support\Carbon::parse($policy->opens_at)) && now()->lt(\Illuminate\Support\Carbon::parse($policy->closes_at)))
<form method="post" action="{{ route('registration.register',[app()->getLocale(),$conference]) }}">@csrf<input type="hidden" name="request_key" value="{{ (string)\Illuminate\Support\Str::uuid() }}"><button class="primary-button">{{ __('registration.register') }}</button></form>
@else<p>{{ __('registration.closed') }}</p>@endif
@else<p>{{ __('registration.closed') }}</p>@endif
</x-panel>
<x-panel heading-id="history" :heading="__('registration.history')">
@foreach($certificates as $certificate)
    <p><a class="secondary-button" href="{{ route('attendance.certificate',[app()->getLocale(),$conference,$certificate->reference]) }}">
        {{ __('extensions.certificate') }} · <bdi>{{ $certificate->reference }}</bdi>
        @if($certificate->revoked_at) · {{ __('extensions.revoked') }} @endif
    </a></p>
@endforeach
@foreach($registrations as $row)
<p><bdi>#{{ $row->id }}</bdi> — {{ __('registration.'.$row->state) }}</p>
@if($row->attempt)<p>{{ __('registration.reference') }} <bdi>{{ $row->attempt->reference }}</bdi> — {{ $row->attempt->amount }}</p>@endif
@if($row->receipt)<p>{{ __('registration.receipt') }} <bdi>{{ $row->receipt->number }}</bdi></p>@endif
@if($row->attempt && in_array($row->state,['pending','expired','cancelled','failed'],true))
<form method="post" action="{{ route('registration.simulate',[app()->getLocale(),$conference,$row->id]) }}">@csrf<button class="primary-button" name="outcome" value="success">{{ __('registration.simulate_success') }}</button><button class="secondary-button" name="outcome" value="failure">{{ __('registration.simulate_failure') }}</button></form>
@endif
@if(in_array($row->state,['pending','confirmed'],true))<form method="post" action="{{ route('registration.cancel',[app()->getLocale(),$conference,$row->id]) }}">@csrf<button class="secondary-button">{{ __('registration.cancel') }}</button></form>@endif
@endforeach
</x-panel>
@endsection
