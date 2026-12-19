@extends('layouts.app')

@section('title', __('conference.edit'))
@section('context', __('conference.edit'))

@section('content')
    @php
        $params = ['locale' => app()->getLocale(), 'conference' => $conference->id];
        $local = fn (?string $date) => \App\Modules\Conference\Application\ConferenceDates::local($date, $conference->timezone);
    @endphp
    <a class="back-link" href="{{ route('conferences.show', $params) }}">{{ __('ui.conference_details') }}</a>
    <div class="page-heading">
        <x-status-badge :status="$conference->status" />
        <h1 dir="auto">{{ $conference->title }}</h1>
    </div>
    <x-feedback />

    <div class="conference-management">
        <x-panel heading-id="settings-title" :heading="__('conference.settings')">
            <form class="conference-form" action="{{ route('conferences.settings', $params) }}" method="post">
                @csrf
                @method('PUT')
                <x-conference-input name="title" :label="__('conference.title')" :value="$conference->title" dir="auto" required maxlength="255" />
                <x-field name="timezone" :label="__('ui.time_zone')">
                    <x-zone-select :$zones :selected="$policy ? $conference->timezone : old('timezone', $conference->timezone)" :locked="$policy !== null" />
                </x-field>
                <x-field name="call_text" :label="__('conference.call_text')">
                    <textarea id="call_text" name="call_text" dir="auto" rows="6" maxlength="12000" @error('call_text') aria-invalid="true" aria-describedby="call_text-error" @enderror>{{ old('call_text', $conference->call_text) }}</textarea>
                </x-field>
                <x-conference-input name="contact_email" :label="__('conference.contact')" :value="$conference->contact_email" type="email" dir="ltr" maxlength="254" />
                <div class="conference-form-grid">
                    @foreach (['event_start' => $conference->event_starts_at, 'event_end' => $conference->event_ends_at] as $field => $value)
                        <x-conference-input :name="$field" :label="__('conference.'.$field)" :value="$local($value?->format(DATE_ATOM))" type="datetime-local" dir="ltr" />
                    @endforeach
                </div>
                <div><button class="primary-button" type="submit">{{ __('conference.save') }}</button></div>
            </form>
        </x-panel>

        <x-panel heading-id="tracks-title" :heading="__('conference.tracks')">
            <div class="conference-management">
                @forelse ($tracks as $track)
                    <form class="conference-form track-form" action="{{ route('conferences.tracks.edit', [...$params, 'track' => $track->id]) }}" method="post">
                        @csrf
                        @method('PATCH')
                        <div class="conference-form-grid">
                            <div class="form-field">
                                <label for="track-{{ $track->id }}">{{ __('conference.track') }}</label>
                                <input id="track-{{ $track->id }}" name="track_title" dir="auto"
                                    value="{{ $errors->getBag('track'.$track->id)->any() ? old('track_title') : $track->title }}"
                                    required maxlength="120">
                            </div>
                            <div class="form-field">
                                <label for="active-{{ $track->id }}">{{ __('conference.track_status') }} · {{ $track->title }}</label>
                                <select id="active-{{ $track->id }}" name="active">
                                    <option value="1" @selected($track->active)>{{ __('conference.active') }}</option>
                                    <option value="0" @selected(! $track->active)>{{ __('conference.inactive') }}</option>
                                </select>
                            </div>
                        </div>
                        @foreach ($errors->getBag('track'.$track->id)->all() as $message)
                            <p class="field-error" role="alert">{{ $message }}</p>
                        @endforeach
                        <div><button class="secondary-button" type="submit">{{ __('conference.save_track') }}</button></div>
                    </form>
                @empty
                    <p class="empty-state">{{ __('conference.no_tracks') }}</p>
                @endforelse
                <form class="conference-form" action="{{ route('conferences.tracks.add', $params) }}" method="post">
                    @csrf
                    <div class="form-field">
                        <label for="new-track">{{ __('conference.track') }}</label>
                        <input id="new-track" name="track_title" dir="auto"
                            value="{{ $errors->newTrack->any() ? old('track_title') : '' }}" required maxlength="120"
                            @error('track_title', 'newTrack') aria-invalid="true" aria-describedby="new-track-error" @enderror>
                        @error('track_title', 'newTrack') <p id="new-track-error" class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <div><button class="secondary-button" type="submit">{{ __('conference.add_track') }}</button></div>
                </form>
            </div>
        </x-panel>

        <x-panel heading-id="schedule-title" :heading="__('conference.schedule')">
            <form class="conference-form" action="{{ route('conferences.schedule', $params) }}" method="post">
                @csrf
                @method('PUT')
                <p>{{ __('conference.schedule_help') }} <bdi dir="ltr">{{ $conference->timezone }}</bdi></p>
                @if ($policy)
                    <p>{{ __('conference.version', ['version' => $policy->version]) }}</p>
                @endif
                @foreach ($stages as $stage)
                    <fieldset class="conference-form-grid">
                        <legend>{{ __('conference.'.$stage) }}</legend>
                        @foreach (['start', 'end'] as $bound)
                            <x-conference-input :name="$stage.'_'.$bound" :label="__('conference.'.$bound)" :value="$local($policy?->windows[$stage][$bound] ?? null)" type="datetime-local" dir="ltr" />
                        @endforeach
                    </fieldset>
                @endforeach
                <x-field name="minimum_reviews" :label="__('decisions.minimum')"><input id="minimum_reviews" name="minimum_reviews" type="number" min="1" max="65535" value="{{ old('minimum_reviews',$policy?->minimum_reviews ?? 2) }}" required></x-field>
                <x-field name="conflict_months" :label="__('reviews.conflict_months')"><input id="conflict_months" name="conflict_months" type="number" min="1" max="65535" value="{{ old('conflict_months', $policy?->conflict_months ?? 36) }}" required></x-field>
                <x-conference-input name="reason" :label="__('conference.reason')" dir="auto" maxlength="500" />
                <div><button class="primary-button" type="submit">{{ __('conference.save_schedule') }}</button></div>
            </form>
        </x-panel>

        <x-panel heading-id="publish-title" :heading="__('conference.publication')">
            <form class="conference-form" action="{{ route('conferences.publish', $params) }}" method="post">
                @csrf
                <p>{{ __('conference.publication_help') }}</p>
                <div class="conference-actions">
                    <button class="primary-button" type="submit">{{ __('conference.'.($publication ? 'republish' : 'publish')) }}</button>
                    @if ($publication)
                        <a class="secondary-button" href="{{ route('conferences.public', $params) }}">{{ __('conference.public_link') }}</a>
                    @endif
                </div>
            </form>
        </x-panel>
    </div>
@endsection
