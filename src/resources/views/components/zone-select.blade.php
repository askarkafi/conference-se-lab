@props(['zones', 'selected', 'locked' => false])

@if ($locked)
    <input type="hidden" name="timezone" value="{{ $selected }}">
@endif
<select id="timezone" name="timezone" dir="ltr" required @disabled($locked)
    @error('timezone') aria-invalid="true" aria-describedby="timezone-error" @enderror>
    @foreach ($zones as $zone)
        <option value="{{ $zone }}" @selected($selected === $zone)>{{ $zone }}</option>
    @endforeach
</select>
