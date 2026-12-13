@extends('layout')
@section('title', $title)

@section('content')
    <a class="link" href="{{ route('cases.index') }}">بازگشت به آثار</a>
    <section class="panel space-y-4">
        <h1 class="text-xl font-bold">{{ $title }}</h1>
        <p>نقش جاری {{ ['author' => 'نویسنده', 'reviewer' => 'داور', 'chair' => 'دبیر علمی'][$role] }}</p>
        @if ($has_file)
            <a class="link" href="{{ route('cases.file', [$conference, $submission]) }}">دریافت فایل خصوصی آزمون</a>
        @elseif ($role === 'author')
            <form class="space-y-2" method="post" enctype="multipart/form-data" action="{{ route('cases.upload', [$conference, $submission]) }}">
                @csrf
                <label class="block">PDF ساختگی و فاقد هویت، حداکثر ۲۰ MiB معادل ۲۰۹۷۱۵۲۰ بایت
                    <input class="field mt-1" type="file" name="pdf" accept="application/pdf,.pdf" required>
                </label>
                <p>برای آزمایش، فایل ساختگی‌ای را انتخاب کنید که نام و فراداده نویسنده از قبل از آن حذف شده باشد.</p>
                <button class="action" type="submit">ثبت فایل خصوصی</button>
            </form>
        @endif
        @if ($role === 'author')
            <p>نتیجه {{ $outcome === null ? 'در انتظار انتشار' : ($outcome === 'accepted' ? 'پذیرفته شد' : 'رد شد') }}</p>
        @endif
        @if ($role === 'chair')
            <p>یادداشت داخلی {{ $internal_reason }}</p>
            <ul class="flex flex-wrap gap-3" aria-label="داوری‌های معتبر">
                @foreach ($reviews as $review)
                    @if ($review->valid)
                        <li>
                            <form method="post" action="{{ route('cases.invalidate', [$conference, $submission, $review->id]) }}">
                                @csrf
                                <button class="link" type="submit">سلب اعتبار داوری {{ $review->id }}</button>
                            </form>
                        </li>
                    @endif
                @endforeach
            </ul>
            @if ($published)
                <p>نتیجه منتشر شده است.</p>
            @else
                <form class="space-y-3" x-data="publication" method="post" action="{{ route('cases.publish', [$conference, $submission]) }}">
                    @csrf
                    <button class="link" type="button" x-cloak @click="toggle" :aria-expanded="confirming" aria-controls="publication-info">اثر این اقدام</button>
                    <p id="publication-info" x-cloak x-show="confirming">پس از انتشار، نویسنده نتیجه را می‌بیند و یک کار اعلان آزمایشی ثبت می‌شود.</p>
                    <button class="action" type="submit">انتشار نتیجه</button>
                </form>
            @endif
        @endif
    </section>
@endsection
