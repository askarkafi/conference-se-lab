@extends('layouts.app')
@section('title', __('extensions.attendance'))
@section('context', __('extensions.attendance'))
@section('content')
<x-panel heading-id="attendance" :heading="__('extensions.attendance')">
    @forelse($events as $event)
        <p><a class="secondary-button" href="{{ route('attendance.desk',[app()->getLocale(),$event['id']]) }}" dir="auto">{{ $event['title'] }}</a></p>
    @empty
        <p>{{ __('extensions.empty') }}</p>
    @endforelse
</x-panel>
@endsection
