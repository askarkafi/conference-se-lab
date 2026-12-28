@extends('layouts.app')
@section('title', __('extensions.attendance'))
@section('context', __('extensions.attendance'))
@section('content')
<div class="page-heading">
    <h1 dir="auto">{{ $title }}</h1>
    <p>{{ __('extensions.counts', ['total'=>count($confirmed), 'present'=>$entries->count()]) }}</p>
</div>
<x-panel heading-id="desk" :heading="__('extensions.desk')">
    @if(session('entry_id'))<p role="status">{{ __('extensions.entry') }} <bdi>#{{ session('entry_id') }}</bdi></p>@endif
    @forelse($confirmed as $id)
        @php
            $entry = $entries->get($id);
            $params = [app()->getLocale(), $conference, $id];
        @endphp
        <div class="extension-row">
            <div>
                <strong>{{ __('extensions.ticket') }} <bdi>#{{ $id }}</bdi></strong>
                @if($entry)
                    <p>{{ __('extensions.entry') }} <bdi>#{{ $entry->id }}</bdi> · <bdi>{{ $entry->created_at }}</bdi> UTC</p>
                @endif
            </div>
            @if($entry?->reference)
                <a class="secondary-button" href="{{ route('attendance.certificate',[app()->getLocale(),$conference,$entry->reference]) }}">{{ __('extensions.certificate') }}</a>
            @else
                <form method="post" action="{{ route($entry ? 'attendance.issue' : 'attendance.checkin', $params) }}">
                    @csrf
                    <button class="primary-button" aria-label="{{ __('extensions.'.($entry ? 'issue' : 'checkin')) }} #{{ $id }}">{{ __('extensions.'.($entry ? 'issue' : 'checkin')) }}</button>
                </form>
            @endif
        </div>
    @empty
        <p>{{ __('extensions.no_users') }}</p>
    @endforelse
</x-panel>
@endsection
