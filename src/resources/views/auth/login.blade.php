@extends('layouts.app')

@section('title', __('ui.sign_in'))

@section('content')
    <div class="sign-in-card">
        <h2 id="sign-in-heading">{{ __('ui.sign_in') }}</h2>
        <p class="sign-in-intro">{{ __('ui.sign_in_instruction') }}</p>
        <x-feedback />

        <form method="post" action="{{ route('login.store', ['locale' => app()->getLocale()]) }}" class="sign-in-form">
            @csrf
            <x-field name="email" :label="__('ui.email')">
                <input id="email" name="email" type="email" value="{{ old('email') }}" dir="ltr"
                    autocomplete="username" required @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
            </x-field>

            <x-field name="password" :label="__('ui.password')" x-data="passwordVisibility">
                <div class="password-control">
                    <input id="password" name="password" type="password" dir="ltr" x-bind:type="fieldType"
                        autocomplete="current-password" required @error('password') aria-invalid="true" aria-describedby="password-error" @enderror>
                    <button type="button" class="password-toggle" x-cloak x-on:click="toggle" aria-controls="password">
                        <span x-show="!visible">{{ __('ui.show_password') }}</span>
                        <span x-show="visible">{{ __('ui.hide_password') }}</span>
                    </button>
                </div>
            </x-field>

            <button class="primary-button" type="submit">
                {{ __('ui.sign_in') }}
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M5 12h13m-5-5 5 5-5 5" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </button>
        </form>
        <a class="secondary-button" href="{{ route('recovery.show',app()->getLocale()) }}">{{ __('auth.recovery_title') }}</a>
    </div>
@endsection
