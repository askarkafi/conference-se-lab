<!doctype html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') | ConferenceSE Lab</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-stone-100 text-stone-900">
    <header class="bg-teal-950 text-white">
        <div class="mx-auto flex max-w-3xl items-center justify-between gap-4 px-4 py-4">
            <a class="font-bold underline-offset-4 hover:underline" href="{{ route('cases.index') }}">آزمایش گردش علمی</a>
            @auth
                <form method="post" action="{{ route('logout') }}">
                    @csrf
                    <button class="px-2 py-1 underline" type="submit">خروج</button>
                </form>
            @endauth
        </div>
    </header>
    <main class="mx-auto max-w-3xl space-y-4 px-4 py-7">
        @if (session('notice'))
            <p role="status" class="rounded-lg border border-teal-200 bg-teal-50 p-3">{{ session('notice') }}</p>
        @endif
        @if ($errors->any())
            <ul role="alert" class="list-disc rounded-lg border border-red-200 bg-red-50 px-7 py-3">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        @endif
        @yield('content')
    </main>
</body>
</html>
