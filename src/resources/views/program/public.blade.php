@extends('layouts.app')
@section('title', __('program.title'))
@section('public-content')
@php $local=fn($date)=>\App\Modules\Conference\Application\ConferenceDates::local($date,$snapshot['timezone'],'Y-m-d H:i'); @endphp
<div class="page-heading"><h1>{{ __('program.title') }} — <bdi>{{ $snapshot['title'] }}</bdi></h1><p>{{ __('program.version',['version'=>$version]) }} · <bdi>{{ $snapshot['timezone'] }}</bdi></p>
<a class="secondary-button" href="{{ route('conferences.public',[app()->getLocale(),request()->route('conference')]) }}">{{ __('program.conference') }}</a></div>
@foreach($snapshot['sessions'] as $index=>$session)
<x-panel :heading-id="'public-session-'.$index" :heading="$session['title']">
<p dir="auto">{{ $session['venue'] }} · <bdi>{{ $local($session['start']) }} – {{ $local($session['end']) }}</bdi></p>
<ul>@foreach($session['presentations'] as $talk)<li dir="auto">{{ $talk['title'] }} — {{ $talk['presenter'] }}</li>@endforeach</ul>
</x-panel>
@endforeach
@endsection
