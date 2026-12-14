@extends('layouts.app')

@section('title'){{ $conference->title }}@endsection
@section('context', __('ui.conference_details'))

@section('content')
    <a class="back-link" href="{{ route('workspace', ['locale' => app()->getLocale()]) }}">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M18 12H5m5 5-5-5 5-5" stroke-linecap="round" stroke-linejoin="round"/></svg>
        {{ __('ui.back_to_conferences') }}
    </a>
    <div class="page-heading detail-heading">
        <span class="status-tag">{{ __('ui.status.'.$conference->status) }}</span>
        <h1 dir="auto">{{ $conference->title }}</h1>
    </div>
    <section class="data-panel detail-panel" aria-labelledby="details-title">
        <header class="panel-heading"><h2 id="details-title">{{ __('ui.conference_details') }}</h2></header>
        <dl class="conference-facts">
            <div><dt>{{ __('ui.owning_organization') }}</dt><dd dir="auto">{{ $organizationName }}</dd></div>
            <div><dt>{{ __('ui.time_zone') }}</dt><dd><bdi dir="ltr">{{ $conference->timezone }}</bdi></dd></div>
            <div><dt>{{ __('ui.conference_id') }}</dt><dd><bdi dir="ltr">{{ $conference->id }}</bdi></dd></div>
        </dl>
    </section>
@endsection
