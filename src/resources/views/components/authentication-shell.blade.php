<div class="sign-in-shell" data-layout="authentication">
    <section class="sign-in-masthead" aria-labelledby="product-name">
        <x-brand :href="route('login', ['locale' => app()->getLocale()])" />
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

    <main id="main-content" class="sign-in-main" aria-labelledby="sign-in-heading" tabindex="-1">
        <div class="sign-in-top">@include('shared.languages')</div>
        {{ $slot }}
    </main>
</div>
