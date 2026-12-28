@extends('layouts.app')

@section('title'){{ $current->title }}@endsection
@section('context', __('papers.papers'))

@section('content')
    @php $params = [app()->getLocale(), $paper->id]; @endphp
    <a class="back-link" href="{{ route('papers.index', app()->getLocale()) }}">{{ __('papers.papers') }}</a>
    <div class="page-heading">
        <span class="status-tag">{{ __('papers.state.'.$paper->authorStatus()) }}</span>
        <h1 dir="auto">{{ $current->title }}</h1>
        <p>{{ __('papers.reference') }} <bdi>#{{ $paper->id }}</bdi></p>
        @if ($flagged && in_array($paper->status, ['submitted', 'screened'], true))
            <p class="notice">{{ __('papers.flagged_requires_revision') }}</p>
        @endif
    </div>
    <div class="conference-management">
        <x-panel heading-id="paper-summary" :heading="__('papers.abstract')">
            <p class="conference-call-text" dir="auto">{{ $current->abstract }}</p>
            <dl class="conference-facts"><div>
                <dt>{{ __('papers.authors') }}</dt>
                @foreach ($authors as $author)
                    <dd><bdi>{{ $author }}</bdi>@if ($loop->first) · {{ __('papers.corresponding') }} @endif</dd>
                @endforeach
            </div></dl>
        </x-panel>
        <x-panel heading-id="versions" :heading="__('papers.versions')">
            <ul class="conference-list">
                @foreach ($versions as $version)
                    <li class="paper-row">
                        <span>{{ __('papers.version', ['number' => $version->number]) }}</span>
                        <bdi>{{ $version->title }}</bdi>
                        <a class="back-link" href="{{ route('papers.file', [...$params, $version->id]) }}">{{ __('papers.download') }}</a>
                    </li>
                @endforeach
            </ul>
            {{ $versions->links() }}
        </x-panel>
        @if (in_array($paper->status, ['submitted', 'screened'], true))
            @if ($revisionWindow)
                <x-panel heading-id="revision" :heading="__('papers.revise')">
                    <form class="conference-form paper-form" method="post" enctype="multipart/form-data" action="{{ route('papers.revise', $params) }}">
                        @csrf
                        <x-paper-fields :version="$current" :action-label="__('papers.revise')" />
                    </form>
                </x-panel>
            @endif
            <form method="post" action="{{ route('papers.withdraw', $params) }}">
                @csrf
                <button class="secondary-button" type="submit">{{ __('papers.withdraw') }}</button>
            </form>
        @endif
        <a class="secondary-button" href="{{ route('responses.show',[app()->getLocale(),$paper->conference_id,$paper->id]) }}">{{ __('decisions.responses') }}</a>
        <a class="secondary-button" href="{{ route('decisions.author',[app()->getLocale(),$paper->conference_id,$paper->id]) }}">{{ __('decisions.title') }}</a>
        @if(in_array($paper->status,['accepted','final_submitted'],true))
        <x-panel heading-id="final-versions" :heading="__('decisions.final')">
        @foreach($finalVersions as $version)<p><a href="{{ route('papers.final.file',[...$params,$version->id]) }}">{{ __('papers.version',['number'=>$version->number]) }}</a></p>@endforeach
        @if($finalVersions->isNotEmpty())
            @include('publication.consent', ['latest' => collect($finalVersions)->sortByDesc('number')->first()])
        @endif
        @if($finalWindow)<form class="conference-form" method="post" enctype="multipart/form-data" action="{{ route('papers.final',$params) }}">@csrf<input type="hidden" name="request_key" value="{{ old('request_key',(string) \Illuminate\Support\Str::uuid()) }}"><x-field name="pdf" :label="__('reviews.pdf')"><input id="final-pdf" name="pdf" type="file" accept="application/pdf" required></x-field><button class="primary-button">{{ __('decisions.final') }}</button></form>@endif
        </x-panel>@endif
        @if($withdrawalPending)<p class="notice">{{ __('decisions.withdrawal_requested') }}</p>@endif
        @if (in_array($paper->status,['under_review','decision_pending','accepted','rejected','final_submitted'],true) && !$withdrawalPending)
            <form method="post" action="{{ route('papers.withdraw', $params) }}">@csrf<button class="secondary-button">{{ __('papers.withdraw') }}</button></form>
        @endif
    </div>
@endsection
