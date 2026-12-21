@extends('layouts.app')
@section('title', __('program.title'))
@section('context', __('program.title'))
@section('content')
@php
    $locale=app()->getLocale();
    $local=fn($date)=>\App\Modules\Conference\Application\ConferenceDates::local($date,$data['conference']['timezone']);
    $paperNames=collect($data['papers'])->pluck('title','id');
@endphp
<div class="page-heading"><h1>{{ __('program.title') }} — <bdi>{{ $data['conference']['title'] }}</bdi></h1>
<p>{{ __('program.draft') }} · {{ __('ui.time_zone') }} <bdi>{{ $data['conference']['timezone'] }}</bdi></p></div>
@if(session('program_notice'))<p role="status">{{ session('program_notice') }}</p>@endif
@if($errors->any())<div role="alert" class="field-error"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
<x-panel heading-id="program-publication" :heading="__('program.publication')">
@if($data['latest'])<p>{{ __('program.version',['version'=>$data['latest']->version]) }}</p><a class="secondary-button" href="{{ route('program.public',[$locale,$conference]) }}">{{ __('program.public_link') }}</a>@else<p>{{ __('program.unpublished') }}</p>@endif
@if($data['organizer'])<form method="post" action="{{ route('program.publish',[$locale,$conference]) }}">@csrf<button class="primary-button">{{ __('program.publish') }}</button></form>@endif
</x-panel>
@if($data['organizer'])
<x-panel heading-id="program-notices" :heading="__('program.notices')">
@forelse($data['noticeSummary'] as $notice)
<p>{{ __('program.notice_summary',['version'=>$notice->version,'state'=>__('program.notice_'.$notice->state),'count'=>$notice->total]) }}</p>
@if($notice->state==='failed')<form method="post" action="{{ route('program.notices.retry',[$locale,$conference,$notice->publication_id]) }}">@csrf<button class="secondary-button">{{ __('program.retry') }}</button></form>@endif
@empty<p>{{ __('program.no_notices') }}</p>@endforelse
</x-panel>
<x-panel heading-id="venues" :heading="__('program.venues')">
<ul>@foreach($data['venues'] as $venue)<li dir="auto">{{ $venue->name }}</li>@endforeach</ul>
<form method="post" class="conference-form" action="{{ route('program.venue',[$locale,$conference]) }}">@csrf
<x-field name="name" :label="__('program.venue_name')"><input id="name" name="name" maxlength="120" required></x-field>
<button class="secondary-button">{{ __('program.add_venue') }}</button></form></x-panel>
<x-panel heading-id="new-session" :heading="__('program.new_session')">
<form method="post" class="conference-form" action="{{ route('program.session',[$locale,$conference]) }}">@csrf
@include('program.session-fields',['slot'=>null,'prefix'=>'new'])
<button class="primary-button">{{ __('program.add_session') }}</button></form></x-panel>
@endif
@forelse($data['sessions'] as $slot)
<x-panel :heading-id="'session-'.$slot->id" :heading="$slot->title">
<p><bdi>{{ str_replace('T',' ',$local($slot->starts_at)) }} – {{ str_replace('T',' ',$local($slot->ends_at)) }}</bdi> · {{ $data['venues']->firstWhere('id',$slot->venue_id)?->name }}</p>
@if($data['organizer'])
<form method="post" class="conference-form" action="{{ route('program.session.update',[$locale,$conference,$slot->id]) }}">@csrf @method('PUT')
@include('program.session-fields',['prefix'=>'session-'.$slot->id])
<button class="secondary-button">{{ __('program.save') }}</button></form>
<form method="post" action="{{ route('program.session.remove',[$locale,$conference,$slot->id]) }}">@csrf @method('DELETE')<button class="secondary-button">{{ __('program.remove_session') }}</button></form>
@endif
<h3>{{ __('program.presentations') }}</h3>
@foreach($data['presentations']->where('session_id',$slot->id) as $talk)
<div><p>{{ $paperNames[$talk->paper_id] ?? __('program.unavailable_paper') }} · {{ $data['presenterNames'][$talk->presenter_id] ?? __('program.presenter_id',['id'=>$talk->presenter_id]) }}</p>
<form method="post" action="{{ route('program.presentation.remove',[$locale,$conference,$talk->id]) }}">@csrf @method('DELETE')<button class="secondary-button">{{ __('program.remove_presentation') }}</button></form></div>
@endforeach
<form method="post" class="conference-form" action="{{ route('program.assign',[$locale,$conference,$slot->id]) }}">@csrf
<div class="form-field"><label for="paper-{{ $slot->id }}">{{ __('program.paper_id') }}</label><select required name="paper_id" id="paper-{{ $slot->id }}"><option value="">{{ __('program.choose') }}</option>@foreach($data['papers'] as $paper)<option value="{{ $paper['id'] }}">{{ $paper['title'] }}</option>@endforeach</select></div>
<div class="form-field"><label for="presenter-{{ $slot->id }}">{{ __('program.presenter_email') }}</label><input id="presenter-{{ $slot->id }}" type="email" name="presenter_email" required></div>
<button class="secondary-button">{{ __('program.assign') }}</button></form>
</x-panel>
@empty<p>{{ __('program.empty') }}</p>@endforelse
@endsection
