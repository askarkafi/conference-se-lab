@extends('layouts.app')

@section('title', __('ui.sign_in'))

@section('content')
    <div class="sign-in-shell">
        <section class="sign-in-masthead" aria-labelledby="product-name">
            <a class="brand" href="{{ route('login', ['locale' => app()->getLocale()]) }}">
                @include('shared.mark')
                <span dir="ltr">ConferenceSE <span class="brand-lab">Lab</span></span>
            </a>
            <div class="masthead-content">
                <h1 id="product-name">{{ __('ui.product_purpose') }}</h1>
                <p>{{ __('ui.product_description') }}</p>
            </div>
            <div class="forum-graphic" aria-hidden="true">
                <div class="forum-outline forum-outline-outer"></div>
                <div class="forum-outline forum-outline-middle"></div>
                <div class="forum-outline forum-outline-inner"></div>
                <div class="forum-horizon"></div>
            </div>
        </section>

        <section class="sign-in-main" aria-labelledby="sign-in-heading">
            <div class="sign-in-top">@include('shared.languages')</div>
            <div class="sign-in-card">
                <h2 id="sign-in-heading">{{ __('ui.sign_in') }}</h2>
                <p class="sign-in-intro">{{ __('ui.sign_in_instruction') }}</p>
                @if (session('status'))
                    <p class="notice" role="status">{{ session('status') }}</p>
                @endif
                @if ($errors->any())
                    <div class="error-summary" role="alert">
                        <ul>
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif
                <form method="post" action="{{ route('login.store', ['locale' => app()->getLocale()]) }}" class="sign-in-form">
                    @csrf
                    <div class="form-field">
                        <label for="email">{{ __('ui.email') }}</label>
                        <input id="email" name="email" type="email" value="{{ old('email') }}" dir="ltr"
                            autocomplete="username" required @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
                        @error('email') <p class="field-error" id="email-error">{{ $message }}</p> @enderror
                    </div>
                    <div class="form-field" x-data="passwordVisibility">
                        <label for="password">{{ __('ui.password') }}</label>
                        <div class="password-control">
                            <input id="password" name="password" type="password" dir="ltr" x-bind:type="fieldType"
                                autocomplete="current-password" required @error('password') aria-invalid="true" aria-describedby="password-error" @enderror>
                            <button type="button" class="password-toggle" x-cloak x-on:click="toggle" aria-controls="password">
                                <span x-show="!visible">{{ __('ui.show_password') }}</span>
                                <span x-show="visible">{{ __('ui.hide_password') }}</span>
                            </button>
                        </div>
                        @error('password') <p class="field-error" id="password-error">{{ $message }}</p> @enderror
                    </div>
                    <button class="primary-button" type="submit">
                        {{ __('ui.sign_in') }}
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M5 12h13m-5-5 5 5-5 5" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    </button>
                </form>
            </div>
        </section>
    </div>
@endsection
