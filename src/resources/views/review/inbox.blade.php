@extends('layouts.app')
@section('title', __('reviews.title'))
@section('context', __('reviews.title'))
@section('content')
<div class="page-heading"><h1>{{ __('reviews.title') }}</h1></div>
<x-panel heading-id="invitations" :heading="__('reviews.invitations')">
@forelse($invitations as $item)
    <div class="conference-form"><p><bdi>#{{ $item->id }}</bdi> — {{ __('reviews.'.$item->state) }}</p>
    @if($item->state === 'invited')
        <p><bdi>{{ $item->expires_at }} UTC</bdi></p>
        <form action="{{ route('reviews.respond', [app()->getLocale(), $item->id]) }}" method="post">@csrf
            <button class="primary-button" name="response" value="accept">{{ __('reviews.accept') }}</button>
            <button class="secondary-button" name="response" value="decline">{{ __('reviews.decline') }}</button>
        </form>
    @elseif(in_array($item->state, ['accepted','submitted'], true))
        <a class="secondary-button" href="{{ route('reviews.show', [app()->getLocale(), $item->id]) }}">{{ __('reviews.open') }}</a>
    @endif
    </div>
@empty<p class="empty-state">{{ __('reviews.empty') }}</p>@endforelse
</x-panel>
@endsection
