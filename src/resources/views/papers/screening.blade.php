@extends('layouts.app')

@section('title'){{ $version->title }}@endsection
@section('context', __('papers.screen'))

@section('content')
    @php $params = [app()->getLocale(), $conference, $paper->id]; @endphp
    <a class="back-link" href="{{ route('papers.queue', [app()->getLocale(), $conference]) }}">{{ __('papers.screen') }}</a>
    <div class="page-heading">
        <span class="status-tag">{{ __('papers.state.'.$paper->authorStatus()) }}</span>
        <h1 dir="auto">{{ $version->title }}</h1>
        <p>{{ __('papers.version', ['number' => $version->number]) }} · {{ __('papers.'.($eligible ? 'eligible' : 'ineligible')) }}</p>
    </div>
    @if ($eligible)<a class="secondary-button" href="{{ route('reviews.chair', $params) }}">{{ __('reviews.title') }}</a>@endif
    <div class="conference-management">
        <x-panel heading-id="anonymous-summary" :heading="__('papers.abstract')">
            <p class="conference-call-text" dir="auto">{{ $version->abstract }}</p>
            @if ($paper->isInInitialScreening() && ! $flagged)
                <div class="conference-form">
                    <div><a class="secondary-button" href="{{ route('papers.screening.file', [...$params, $version->id]) }}">
                        {{ __('papers.screening_pdf') }}
                    </a></div>
                </div>
            @endif
        </x-panel>
        @if ($paper->isInInitialScreening())
            <x-panel heading-id="screening-outcome" :heading="__('papers.outcome')">
                <form class="conference-form" action="{{ route('papers.screen', $params) }}" method="post">
                    @csrf
                    <input type="hidden" name="version_id" value="{{ $version->id }}">
                    @if ($flagged)<p class="notice">{{ __('papers.flagged') }}</p>@endif
                    <x-field name="outcome" :label="__('papers.outcome')">
                        <select id="outcome" name="outcome" required @error('outcome') aria-invalid="true" aria-describedby="outcome-error" @enderror>
                            <option value="" @selected(! old('outcome'))>—</option>
                            <option value="pass" @disabled($flagged) @selected(old('outcome') === 'pass')>{{ __('papers.pass') }}</option>
                            <option value="reject" @disabled($paper->status !== 'submitted') @selected(old('outcome') === 'reject')>{{ __('papers.reject') }}</option>
                            <option value="flag" @selected(old('outcome') === 'flag')>{{ __('papers.flag') }}</option>
                        </select>
                    </x-field>
                    <x-conference-input name="reason" :label="__('papers.reason')" maxlength="500" dir="auto" />
                    <label class="paper-confirm">
                        <input type="checkbox" name="reviewed" value="1" @checked(old('reviewed'))
                            @error('reviewed') aria-invalid="true" aria-describedby="reviewed-error" @enderror>
                        <span>{{ __('papers.reviewed') }}</span>
                    </label>
                    @error('reviewed') <p class="field-error" id="reviewed-error">{{ $message }}</p> @enderror
                    <div><button class="primary-button" type="submit">{{ __('papers.outcome') }}</button></div>
                </form>
            </x-panel>
        @endif
        @if ($flagged && $canInspect)
            <x-panel heading-id="inspect-flagged" :heading="__('papers.flagged')">
                <form class="conference-form" action="{{ route('papers.inspect', $params) }}" method="post">
                    @csrf
                    <input type="hidden" name="version_id" value="{{ $version->id }}">
                    <x-field name="inspection_reason" :label="__('papers.reason')">
                        <input id="inspection_reason" name="inspection_reason" dir="auto" maxlength="500" required
                            @error('inspection_reason') aria-invalid="true" aria-describedby="inspection_reason-error" @enderror>
                    </x-field>
                    <div><button class="secondary-button" type="submit">{{ __('papers.inspect') }}</button></div>
                </form>
            </x-panel>
        @endif
    </div>
@endsection
