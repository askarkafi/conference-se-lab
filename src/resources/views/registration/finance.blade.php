@extends('layouts.app')
@section('title', __('registration.finance'))
@section('context', __('registration.finance'))
@section('content')
<x-panel heading-id="finance" :heading="__('registration.finance')">
<p>{{ __('registration.total') }} <bdi>{{ $report['total'] }}</bdi></p><p>{{ __('registration.confirmed_total') }} <bdi>{{ $report['confirmed'] }}</bdi></p>
@foreach($report['payments'] as $payment)<p><bdi>{{ $payment->provider_reference }} — {{ $payment->amount }}</bdi> {{ __('registration.'.$payment->state) }}</p>@endforeach
@foreach($report['attempts'] as $attempt)<p><bdi>{{ $attempt->reference }} — {{ $attempt->amount }}</bdi> {{ __('registration.'.$attempt->state) }}</p>@endforeach
</x-panel>
<x-panel heading-id="financial-review" :heading="__('registration.financial_review')">
@foreach($report['reviews'] as $review)<p><bdi>#{{ $review->registration_id }}</bdi> {{ __('registration.'.$review->reason) }}</p>@endforeach
</x-panel>
@endsection
