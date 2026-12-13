@extends('layout')
@section('title', 'ورود')

@section('content')
    <form class="panel mx-auto max-w-md space-y-4" method="post" action="{{ route('login') }}">
        @csrf
        <div>
            <h1 class="text-xl font-bold">ورود به محیط آزمایشی</h1>
            <p class="mt-1 text-sm text-stone-700">از حساب و داده ساختگی استفاده کنید.</p>
        </div>
        <label class="block">ایمیل حساب آزمایشی
            <input class="field mt-1" name="email" type="email" dir="ltr" autocomplete="username" value="{{ old('email') }}" required>
        </label>
        <label class="block">گذرواژه
            <input class="field mt-1" name="password" type="password" dir="ltr" autocomplete="current-password" maxlength="72" required>
        </label>
        <button class="action" type="submit">ورود</button>
    </form>
@endsection
