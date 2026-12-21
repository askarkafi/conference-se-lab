@extends('layouts.app')

@section('title'){{ $snapshot['title'] }}@endsection

@section('public-content')
    @php
        $local = fn (string $date) => \App\Modules\Conference\Application\ConferenceDates::local($date, $snapshot['timezone'], 'Y-m-d H:i');
    @endphp
    <div class="page-heading">
        <h1 dir="auto">{{ $snapshot['title'] }}</h1>
        @if (app(\App\Modules\Program\Contracts\PublicProgram::class)->exists((int)request()->route('conference')))
            <a class="secondary-button" href="{{ route('program.public',[app()->getLocale(),request()->route('conference')]) }}">{{ __('program.title') }}</a>
        @endif
        <a class="secondary-button" href="{{ route('registration.index',[app()->getLocale(),request()->route('conference')]) }}">{{ __('registration.title') }}</a>
        @if ($open && ! empty($snapshot['track_options']))
            <div class="conference-actions">
                <a class="primary-button" href="{{ route('papers.create', [app()->getLocale(), request()->route('conference')]) }}">{{ __('papers.submit') }}</a>
            </div>
        @endif
    </div>
    <div class="public-conference-grid">
        <x-panel heading-id="public-call" :heading="__('conference.call_text')">
            <p class="conference-call-text" dir="auto">{{ $snapshot['call_text'] }}</p>
            <h3>{{ __('conference.tracks') }}</h3>
            <ul class="public-tracks">
                @foreach ($snapshot['tracks'] as $track)
                    <li dir="auto">{{ $track }}</li>
                @endforeach
            </ul>
        </x-panel>
        <x-panel heading-id="public-schedule" :heading="__('conference.schedule')">
            <dl class="conference-facts">
                <div>
                    <dt>{{ __('ui.time_zone') }}</dt><dd><bdi dir="ltr">{{ $snapshot['timezone'] }}</bdi></dd>
                </div>
                @foreach (['event' => ['start' => $snapshot['event_start'], 'end' => $snapshot['event_end']], 'submission' => $snapshot['submission']] as $label => $period)
                    <div>
                        <dt>{{ __('conference.'.$label) }}</dt>
                        @foreach ($period as $bound => $date)
                            <dd>{{ __('conference.'.$bound) }} <time datetime="{{ $date }}"><bdi dir="ltr">{{ $local($date) }}</bdi></time></dd>
                        @endforeach
                        @if ($label === 'submission')
                            <dd>{{ __('conference.'.($open ? 'submission_open' : 'submission_closed')) }}</dd>
                        @endif
                    </div>
                @endforeach
                <div>
                    <dt>{{ __('conference.contact_title') }}</dt>
                    <dd><a class="back-link" href="mailto:{{ $snapshot['contact_email'] }}"><bdi dir="ltr">{{ $snapshot['contact_email'] }}</bdi></a></dd>
                </div>
            </dl>
        </x-panel>
    </div>
@endsection
