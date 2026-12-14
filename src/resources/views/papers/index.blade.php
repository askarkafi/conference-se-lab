@extends('layouts.app')

@section('title', __('papers.papers'))
@section('context', __('papers.papers'))

@section('content')
    <div class="page-heading"><h1>{{ __('papers.papers') }}</h1></div>
    <x-panel heading-id="paper-list" :heading="__('papers.papers')">
        @if ($papers->isEmpty())
            <p class="empty-state">{{ __('papers.empty') }}</p>
        @else
            <ul class="conference-list">
                @foreach ($papers as $paper)
                    <li><a class="paper-row" href="{{ route('papers.show', [app()->getLocale(), $paper->id]) }}">
                        <bdi>#{{ $paper->id }}</bdi>
                        <bdi>{{ $paper->currentVersion->title }}</bdi>
                        <span class="status-tag">{{ __('papers.state.'.$paper->authorStatus()) }}</span>
                    </a></li>
                @endforeach
            </ul>
        @endif
    </x-panel>
    {{ $papers->links() }}
@endsection
