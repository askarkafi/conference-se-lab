@extends('layouts.app')
@section('title', __('extensions.publication'))
@section('context', __('extensions.publication'))
@section('content')
<div class="page-heading">
    <h1 dir="auto">{{ $title }}</h1>
    <p>{{ __('extensions.summary', ['eligible'=>$eligible, 'excluded'=>count($rows)-$eligible]) }}</p>
</div>
<x-panel heading-id="export" :heading="__('extensions.package')">
    <p>{{ __('extensions.purpose') }}</p>
    @if($eligible)
        <form method="post" action="{{ route('publication.export',[app()->getLocale(),$conference]) }}">
            @csrf
            <input type="hidden" name="purpose" value="proceedings">
            <button class="primary-button">{{ __('extensions.download') }}</button>
        </form>
    @else
        <p class="notice">{{ __('extensions.empty') }}</p>
    @endif
</x-panel>
<x-panel heading-id="selection" :heading="__('extensions.selection')">
    @forelse($rows as $item)
        <div class="extension-row">
            <span><bdi>#{{ $item['id'] }}</bdi> · <bdi>{{ $item['title'] }}</bdi></span>
            <span class="status-tag">{{ __('extensions.'.($item['reason'] ?? 'ready')) }}</span>
        </div>
    @empty
        <p>{{ __('extensions.no_papers') }}</p>
    @endforelse
</x-panel>
@endsection
