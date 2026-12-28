@extends('layouts.app')
@section('title', __('extensions.publication'))
@section('context', __('extensions.publication'))
@section('content')
<x-panel heading-id="publication" :heading="__('extensions.publication')">
    @forelse($events as $event)
        <p><a class="secondary-button" href="{{ route('publication.preview',[app()->getLocale(),$event['id']]) }}" dir="auto">{{ $event['title'] }}</a></p>
    @empty
        <p>{{ __('extensions.empty') }}</p>
    @endforelse
</x-panel>
@endsection
