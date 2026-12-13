@extends('layout')
@section('title', 'آثار')

@section('content')
    <section class="panel">
        <h1 class="text-xl font-bold">آثار در دسترس</h1>
        <ul class="mt-4 divide-y divide-stone-200">
            @forelse ($cases as $case)
                <li class="py-3">
                    <a class="link" href="{{ route('cases.show', [$case['conference'], $case['id']]) }}">{{ $case['title'] }}</a>
                </li>
            @empty
                <li class="py-3">اثری در دسترس این حساب نیست.</li>
            @endforelse
        </ul>
    </section>
@endsection
