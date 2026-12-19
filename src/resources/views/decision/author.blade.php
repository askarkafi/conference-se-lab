@extends('layouts.app')
@section('title', __('decisions.title'))
@section('context', __('decisions.title'))
@section('content')
<x-panel heading-id="result" :heading="__('decisions.title')">
@if($result)<p class="status-tag">{{ __('papers.state.'.$result['outcome']) }}</p><p>{{ __('papers.version',['number'=>$result['version']]) }}</p>@else<p>{{ __('decisions.unpublished') }}</p>@endif
<a class="secondary-button" href="{{ route('papers.show',[app()->getLocale(),$paper]) }}">{{ __('papers.papers') }}</a>
</x-panel>@endsection
