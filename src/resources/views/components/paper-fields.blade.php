@props(['version' => null, 'actionLabel'])

<input type="hidden" name="request_key" value="{{ old('request_key', (string) \Illuminate\Support\Str::uuid()) }}">
<x-conference-input name="title" :label="__('papers.title')" :value="$version?->title" dir="auto" required maxlength="255" />
<x-field name="abstract" :label="__('papers.abstract')">
    <textarea name="abstract" id="abstract" rows="6" dir="auto" required maxlength="5000"
        @error('abstract') aria-invalid="true" aria-describedby="abstract-error" @enderror>{{ old('abstract', $version?->abstract) }}</textarea>
</x-field>
{{ $slot }}
<x-field name="pdf" :label="__('papers.pdf')">
    <p id="pdf-help">{{ __('papers.pdf_help') }}</p>
    <input id="pdf" name="pdf" type="file" accept="application/pdf,.pdf" required
        aria-describedby="pdf-help{{ $errors->has('pdf') ? ' pdf-error' : '' }}" @error('pdf') aria-invalid="true" @enderror>
</x-field>
<div>
    <label class="paper-confirm">
        <input type="checkbox" name="anonymous" value="1" required @checked(old('anonymous'))
            @error('anonymous') aria-invalid="true" aria-describedby="anonymous-error" @enderror>
        <span>{{ __('papers.anonymous') }}</span>
    </label>
    @error('anonymous') <p class="field-error" id="anonymous-error">{{ $message }}</p> @enderror
</div>
<div><button class="primary-button" type="submit">{{ $actionLabel }}</button></div>
