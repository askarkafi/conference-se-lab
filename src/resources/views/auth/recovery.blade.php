@extends('layouts.app')
@section('title', __('auth.recovery_title'))
@section('content')
<div class="sign-in-card">
<h2>{{ __('auth.recovery_title') }}</h2>
<x-feedback />
<form class="sign-in-form" method="post" action="{{ route('recovery.request',app()->getLocale()) }}">
@csrf
<label for="request-email">{{ __('ui.email') }}</label>
<input id="request-email" name="email" type="email" autocomplete="email" dir="ltr" required>
<button class="primary-button">{{ __('auth.recovery_request') }}</button>
</form>
<form class="sign-in-form" method="post" action="{{ route('recovery.reset',app()->getLocale()) }}">
@csrf
<x-field name="email" :label="__('ui.email')"><input id="email" name="email" type="email" dir="ltr" autocomplete="email" required></x-field>
<x-field name="code" :label="__('auth.recovery_code')"><input id="code" name="code" type="password" dir="ltr" autocomplete="one-time-code" required></x-field>
<x-field name="password" :label="__('auth.recovery_new_password')"><input id="password" type="password" name="password" minlength="12" autocomplete="new-password" required></x-field>
<x-field name="password_confirmation" :label="__('auth.recovery_confirmation')"><input id="password_confirmation" type="password" name="password_confirmation" minlength="12" autocomplete="new-password" required></x-field>
<button class="primary-button">{{ __('auth.recovery_reset') }}</button>
</form>
<a class="secondary-button" href="{{ route('login',app()->getLocale()) }}">{{ __('ui.sign_in') }}</a>
</div>
@endsection
