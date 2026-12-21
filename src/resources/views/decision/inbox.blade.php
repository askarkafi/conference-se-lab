@extends('layouts.app')
@section('title', __('decisions.notifications'))
@section('context', __('decisions.notifications'))
@section('content')
<x-panel heading-id="notices" :heading="__('decisions.notifications')">
@forelse($notices as $notice)<p><a class="secondary-button" href="{{ route('decisions.author',[app()->getLocale(),$notice['conference'],$notice['paper']]) }}">{{ __('decisions.title') }} #{{ $notice['paper'] }} — {{ __('papers.state.'.$notice['outcome']) }} — {{ __('papers.version',['number'=>$notice['version']]) }}</a></p>@empty<p>{{ __('decisions.no_notices') }}</p>@endforelse
</x-panel>
<x-panel heading-id="program-notices" :heading="__('program.title')">
@foreach(app(\App\Modules\Notification\Contracts\ProgramNotices::class)->inbox((int)auth()->id()) as $notice)
<p><a class="secondary-button" href="{{ route('program.public',[app()->getLocale(),$notice->conference_id]) }}">{{ __('program.notice',['version'=>$notice->version]) }}</a></p>
@endforeach
</x-panel>@endsection
