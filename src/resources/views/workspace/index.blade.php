@extends('layouts.app')

@section('title', __('ui.workspace'))

@section('content')
    <div class="page-heading">
        <h1>{{ __('ui.conferences') }}</h1>
        <p>{{ __('ui.workspace_description') }}</p>
        @if ($organizations->isNotEmpty())
            <div class="conference-actions">
                <a class="primary-button" href="{{ route('conferences.create', app()->getLocale()) }}">{{ __('conference.create') }}</a>
            </div>
        @endif
    </div>

    <div class="dashboard-grid">
        <x-panel heading-id="conference-list-title" :heading="__('ui.accessible_conferences')">
            <x-slot:headingAside>
                <span class="result-count">{{ $conferences->count() }}</span>
            </x-slot:headingAside>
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
                                <x-status-badge :status="$conference->status" />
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
        </x-panel>

        <x-panel heading-id="organization-list-title" :heading="__('ui.organizations')" class="organization-panel">
            @if ($organizations->isEmpty())
                <p class="empty-state">{{ __('ui.no_organizations') }}</p>
            @else
                <ul class="organization-list">
                    @foreach ($organizations as $organization)
                        <li dir="auto">{{ $organization['name'] }}</li>
                    @endforeach
                </ul>
            @endif
        </x-panel>
    </div>
@endsection
