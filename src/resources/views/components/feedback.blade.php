@if (session('status') || session('conference_notice'))
    <p class="notice" role="status">{{ session('status') ?? session('conference_notice') }}</p>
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
