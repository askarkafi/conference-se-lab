@extends('layouts.app')

@section('title'){{ $conference->title }}@endsection
@section('context', __('ui.conference_details'))

@section('content')
    <a class="back-link" href="{{ route('workspace', ['locale' => app()->getLocale()]) }}">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M18 12H5m5 5-5-5 5-5" stroke-linecap="round" stroke-linejoin="round"/></svg>
        {{ __('ui.back_to_conferences') }}
    </a>
    <div class="page-heading detail-heading">
        <x-status-badge :status="$conference->status" />
        <h1 dir="auto">{{ $conference->title }}</h1>
        <div class="conference-actions">
            @if ($conference->status === 'published')<a class="secondary-button" href="{{ route('program.workspace',[app()->getLocale(),$conference->id]) }}">{{ __('program.title') }}</a>@endif
            <a class="secondary-button" href="{{ route('registration.settings',[app()->getLocale(),$conference->id]) }}">{{ __('registration.settings') }}</a>
            @if(app(\App\Modules\Identity\Contracts\ConferencePermissions::class)->has(auth()->id(),$conference->id,'finance'))
                <a class="secondary-button" href="{{ route('registration.finance',[app()->getLocale(),$conference->id]) }}">{{ __('registration.finance') }}</a>
            @endif
            @if(app(\App\Modules\Identity\Contracts\ConferencePermissions::class)->has(auth()->id(),$conference->id,'audit') || app(\App\Modules\Identity\Contracts\ScientificAccess::class)->scopes(auth()->id(),$conference->id)->containsStrict(null))
                <a class="secondary-button" href="{{ route('conferences.audit',[app()->getLocale(),$conference->id]) }}">{{ __('access.audit') }}</a>
            @endif
            @if(app(\App\Modules\Identity\Contracts\ConferencePermissions::class)->has(auth()->id(),$conference->id,'delegate'))
                <a class="secondary-button" href="{{ route('conferences.access',[app()->getLocale(),$conference->id]) }}">{{ __('access.title') }}</a>
            @endif
            @if (app(\App\Modules\Identity\Contracts\ScientificAccess::class)->scopes(auth()->id(), $conference->id)->isNotEmpty())
                <a class="secondary-button" href="{{ route('papers.queue', [app()->getLocale(), $conference->id]) }}">{{ __('papers.view_screen') }}</a>
            @endif
            <a class="primary-button" href="{{ route('conferences.edit', ['locale' => app()->getLocale(), 'conference' => $conference->id]) }}">{{ __('conference.edit') }}</a>
            @if ($conference->status === 'published')
                <a class="secondary-button" href="{{ route('conferences.public', ['locale' => app()->getLocale(), 'conference' => $conference->id]) }}">{{ __('conference.public_link') }}</a>
            @endif
        </div>
    </div>
    <x-panel heading-id="details-title" :heading="__('ui.conference_details')" class="detail-panel">
        <dl class="conference-facts">
            <div><dt>{{ __('ui.owning_organization') }}</dt><dd dir="auto">{{ $organizationName }}</dd></div>
            <div><dt>{{ __('ui.time_zone') }}</dt><dd><bdi dir="ltr">{{ $conference->timezone }}</bdi></dd></div>
            <div><dt>{{ __('ui.conference_id') }}</dt><dd><bdi dir="ltr">{{ $conference->id }}</bdi></dd></div>
        </dl>
    </x-panel>
@endsection
