@extends('layouts.app')

@section('title', __('papers.submit'))
@section('context', __('papers.submit'))

@section('content')
    <a class="back-link" href="{{ route('conferences.public', [app()->getLocale(), $conference]) }}">{{ __('papers.open_call') }}</a>
    <div class="page-heading"><h1>{{ __('papers.submit') }}</h1><p dir="auto">{{ $call['title'] }}</p></div>
    @if (! $call['allowed'] || $call['tracks'] === [])
        <p class="notice">{{ __('papers.'.($call['allowed'] ? 'no_track' : 'window_closed')) }}</p>
    @else
        <x-panel heading-id="manuscript-details" :heading="__('papers.title')">
            <form class="conference-form paper-form" method="post" enctype="multipart/form-data" action="{{ route('papers.store', [app()->getLocale(), $conference]) }}">
                @csrf
                <p>{{ __('papers.corresponding') }} · <bdi>{{ auth()->user()->name }}</bdi></p>
                <x-paper-fields :action-label="__('papers.submit')">
                    <x-field name="track_id" :label="__('papers.track')">
                        <select id="track_id" name="track_id" required @error('track_id') aria-invalid="true" aria-describedby="track_id-error" @enderror>
                            <option value="">{{ __('papers.choose_track') }}</option>
                            @foreach ($call['tracks'] as $track)
                                <option value="{{ $track['id'] }}" @selected((string) old('track_id', count($call['tracks']) === 1 ? $track['id'] : '') === (string) $track['id'])>{{ $track['title'] }}</option>
                            @endforeach
                        </select>
                    </x-field>
                    <x-field name="coauthors" :label="__('papers.coauthors')">
                        <textarea id="coauthors" name="coauthors" rows="3" maxlength="3500" dir="auto"
                            @error('coauthors') aria-invalid="true" aria-describedby="coauthors-error" @enderror>{{ old('coauthors') }}</textarea>
                    </x-field>
                </x-paper-fields>
            </form>
        </x-panel>
    @endif
@endsection
