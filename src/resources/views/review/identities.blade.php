@extends('layouts.app')
@section('title', __('reviews.inspect'))
@section('context', __('reviews.inspect'))
@section('content')
<x-panel heading-id="identities" :heading="__('reviews.inspect')">
<p>{{ __('reviews.reviewer_id') }}: <bdi>{{ $identities['reviewer'] }}</bdi></p>
<ul>@foreach($identities['authors'] as $author)<li><bdi>{{ $author }}</bdi></li>@endforeach</ul>
</x-panel>
@endsection
