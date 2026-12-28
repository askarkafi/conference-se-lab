@php
    $consented = $consent?->final_version_id === $latest->id;
    $endpoint = route('publication.consent',[app()->getLocale(),$paper->conference_id,$paper->id,$latest->id]);
@endphp
<div class="extension-consent">
    <strong>{{ __('extensions.consent',['number'=>$latest->number]) }}</strong>
    <p>{{ __('extensions.scope') }}</p>
    @if($consented)
        <p role="status">{{ __('extensions.'.($consent->include_names ? 'named' : 'unnamed')) }}</p>
        <form method="post" action="{{ $endpoint }}">
            @csrf
            <button class="secondary-button" name="grant" value="0">{{ __('extensions.withdraw') }}</button>
        </form>
    @else
        <form class="conference-form" method="post" action="{{ $endpoint }}">
            @csrf
            <label><input type="checkbox" name="include_names" value="1"> {{ __('extensions.include_name') }}</label>
            <button class="primary-button" name="grant" value="1">{{ __('extensions.grant') }}</button>
        </form>
    @endif
</div>
