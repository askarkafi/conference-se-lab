@extends('layouts.app')
@section('title', __('decisions.responses'))
@section('context', __('decisions.responses'))
@section('content')
<x-panel heading-id="comments" :heading="__('decisions.responses')">
@forelse($data['comments'] as $comment)<p dir="auto">{{ $comment->comment }}</p>
@if($data['allowed'])<form class="conference-form" method="post" action="{{ route('responses.respond',[app()->getLocale(),$conference,$paper,$comment->id]) }}">@csrf<label>{{ __('decisions.responses') }}<textarea name="response" required maxlength="5000"></textarea></label><button class="primary-button">{{ __('decisions.responses') }}</button></form>@endif
@empty<p>{{ __('decisions.unpublished') }}</p>@endforelse
</x-panel>@endsection
