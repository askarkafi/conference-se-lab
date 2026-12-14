@extends('layouts.app')

@section('title', __('conference.create'))
@section('context', __('conference.create'))

@section('content')
    <a class="back-link" href="{{ route('workspace', app()->getLocale()) }}">{{ __('ui.back_to_conferences') }}</a>
    <div class="page-heading"><h1>{{ __('conference.create') }}</h1></div>
    <x-feedback />
    <form class="conference-form conference-create" action="{{ route('conferences.store', app()->getLocale()) }}" method="post">
        @csrf
        <input type="hidden" name="creation_key" value="{{ old('creation_key', (string) \Illuminate\Support\Str::uuid()) }}">
        <x-field name="organization_id" :label="__('ui.owning_organization')">
            <select id="organization_id" name="organization_id" required @error('organization_id') aria-invalid="true" aria-describedby="organization_id-error" @enderror>
                <option value="">{{ __('conference.select_organization') }}</option>
                @foreach ($organizations as $organization)
                    <option value="{{ $organization['id'] }}" @selected((string) old('organization_id', $organizations->count() === 1 ? $organization['id'] : '') === (string) $organization['id'])>{{ $organization['name'] }}</option>
                @endforeach
            </select>
        </x-field>
        <x-conference-input name="title" :label="__('conference.title')" dir="auto" required maxlength="255" />
        <x-field name="timezone" :label="__('ui.time_zone')">
            <x-zone-select :$zones :selected="old('timezone', 'Asia/Tehran')" />
        </x-field>
        <div><button class="primary-button" type="submit">{{ __('conference.create_draft') }}</button></div>
    </form>
@endsection
