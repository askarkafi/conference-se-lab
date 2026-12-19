@extends('layouts.app')
@section('title', __('decisions.notifications'))
@section('context', __('decisions.notifications'))
@section('content')
<x-panel heading-id="notices" :heading="__('decisions.notifications')">
@forelse($notices as $notice)<p><a class="secondary-button" href="{{ route('decisions.author',[app()->getLocale(),$notice['conference'],$notice['paper']]) }}">{{ __('decisions.title') }} #{{ $notice['paper'] }} — {{ __('papers.state.'.$notice['outcome']) }} — {{ __('papers.version',['number'=>$notice['version']]) }}</a></p>@empty<p>{{ __('decisions.no_notices') }}</p>@endforelse
</x-panel>@endsection
