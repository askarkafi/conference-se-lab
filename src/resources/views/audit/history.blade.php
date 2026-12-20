@extends('layouts.app')
@section('title', __('access.audit'))
@section('context', __('access.audit'))
@section('content')
<x-panel heading-id="audit" :heading="__('access.audit')">
@foreach($events as $event)<p><bdi>{{ $event['created_at'] }} #{{ $event['actor_id'] }} {{ $event['module'] }} {{ $event['operation'] }} {{ $event['result'] }}</bdi></p>@endforeach
</x-panel>
@if(app(\App\Modules\Identity\Contracts\ConferencePermissions::class)->has(auth()->id(),$conference,'export'))
<x-panel heading-id="export" :heading="__('access.export')"><form class="conference-form" method="post" action="{{ route('conferences.audit.export',[app()->getLocale(),$conference]) }}">@csrf
@foreach(['paper_id','position','name'] as $field)<label><input type="checkbox" name="fields[]" value="{{ $field }}" checked>{{ __('access.'.$field) }}</label>@endforeach
<x-field name="purpose" :label="__('access.purpose')"><select id="purpose" name="purpose" required><option value="data_owner_request">{{ __('access.data_owner_request') }}</option><option value="authorized_review">{{ __('access.authorized_review') }}</option></select></x-field><button class="primary-button">{{ __('access.export') }}</button></form></x-panel>
@endif
@endsection
