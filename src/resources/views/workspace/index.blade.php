@extends('layouts.app')

@section('title', __('ui.workspace'))

@section('content')
    <div class="page-heading">
        <h1>{{ __('ui.conferences') }}</h1>
        <p>{{ __('ui.workspace_description') }}</p>
    </div>

    <div class="dashboard-grid">
        <section aria-labelledby="conference-list-title" class="data-panel">
            <header class="panel-heading">
                <h2 id="conference-list-title">{{ __('ui.accessible_conferences') }}</h2>
                <span class="result-count">{{ $conferences->count() }}</span>
            </header>
            @if ($conferences->isEmpty())
                <p class="empty-state">{{ __('ui.no_conferences') }}</p>
            @else
                <ul class="conference-list">
                    @foreach ($conferences as $conference)
                        <li>
                            <a class="conference-row" href="{{ route('conferences.show', ['locale' => app()->getLocale(), 'conference' => $conference->id]) }}">
                                <span class="conference-emblem" aria-hidden="true">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><rect x="4" y="6" width="16" height="14" rx="2"/><path d="M8 3.5V9m8-5.5V9M4 11h16m-12 5h4" stroke-linecap="round"/></svg>
                                </span>
                                <span class="conference-title">
                                    <strong dir="auto">{{ $conference->title }}</strong>
                                    <span dir="auto">{{ $conference->organization_name }}</span>
                                </span>
                                <span class="status-tag">{{ __('ui.status.'.$conference->status) }}</span>
                                <svg class="row-arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="m9 6 6 6-6 6" stroke-linecap="round" stroke-linejoin="round"/></svg>
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif
            @if ($conferences->hasPages())
                <nav aria-label="{{ __('ui.conference_pages') }}" class="conference-pagination">
                    @if ($conferences->previousPageUrl())
                        <a href="{{ $conferences->previousPageUrl() }}" rel="prev">{{ __('ui.previous_page') }}</a>
                    @endif
                    @if ($conferences->nextPageUrl())
                        <a href="{{ $conferences->nextPageUrl() }}" rel="next">{{ __('ui.next_page') }}</a>
                    @endif
                </nav>
            @endif
        </section>

        <section aria-labelledby="organization-list-title" class="data-panel organization-panel">
            <header class="panel-heading">
                <h2 id="organization-list-title">{{ __('ui.organizations') }}</h2>
            </header>
            @if ($organizations->isEmpty())
                <p class="empty-state">{{ __('ui.no_organizations') }}</p>
            @else
                <ul class="organization-list">
                    @foreach ($organizations as $organization)
                        <li dir="auto">{{ $organization['name'] }}</li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>
@endsection
