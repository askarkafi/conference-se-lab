@extends('layouts.app')

@section('title', __('papers.screen'))
@section('context', __('papers.screen'))

@section('content')
    <div class="page-heading"><h1>{{ __('papers.screen') }}</h1></div>
    <x-panel heading-id="screening-list" :heading="__('papers.screen')">
        @if ($papers->isEmpty())
            <p class="empty-state">{{ __('papers.queue_empty') }}</p>
        @else
            <ul class="conference-list">
                @foreach ($papers as $paper)
                    <li><a class="paper-row" href="{{ route('papers.screening', [app()->getLocale(), $conference, $paper->id]) }}">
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
