@extends('layouts.app')
@section('title', __('extensions.certificate'))
@section('context', __('extensions.attendance'))
@section('content')
<x-panel heading-id="certificate" :heading="__('extensions.certificate')">
    @if($certificate->revoked_at)
        <p role="status" class="notice">{{ __('extensions.revoked') }} · <bdi>{{ $certificate->revoked_at }}</bdi> UTC</p>
    @else
        <p>{{ __('extensions.valid') }}</p>
    @endif
    <h1 dir="auto">{{ $certificate->recipient }}</h1>
    <p dir="auto">{{ $certificate->conference_title }}</p>
    <dl>
        <dt>{{ __('extensions.attended') }}</dt><dd><bdi>{{ $certificate->attended_at }}</bdi> UTC</dd>
        <dt>{{ __('extensions.issued') }}</dt><dd><bdi>{{ $certificate->created_at }}</bdi> UTC</dd>
        <dt>{{ __('extensions.code') }}</dt><dd><bdi>{{ $certificate->reference }}</bdi></dd>
    </dl>
</x-panel>
@if(app(\App\Modules\Identity\Contracts\ConferencePermissions::class)->has(auth()->id(),$certificate->conference_id,'attendance'))
    <div class="certificate-controls">
        <a class="secondary-button" href="{{ route('attendance.desk',[app()->getLocale(),$certificate->conference_id]) }}">{{ __('extensions.desk') }}</a>
        @unless($certificate->revoked_at)
            <form class="conference-form" method="post" action="{{ route('attendance.revoke',[app()->getLocale(),$certificate->conference_id,$certificate->reference]) }}">
                @csrf
                <x-field name="reason" :label="__('extensions.reason')"><input id="reason" name="reason" maxlength="300" required value="{{ old('reason') }}"></x-field>
                <button class="secondary-button">{{ __('extensions.revoke') }}</button>
            </form>
        @endunless
    </div>
@endif
@endsection
