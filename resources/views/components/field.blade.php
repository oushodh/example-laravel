@props(['name', 'label', 'hint' => null])
<div class="field">
    <label for="{{ $name }}">{{ $label }}</label>
    <input id="{{ $name }}" name="{{ $name }}" value="{{ old($name) }}" required
        @if ($hint || $errors->has($name)) aria-describedby="{{ $name }}-note" @endif
        @error($name) aria-invalid="true" @enderror {{ $attributes }}>
    @error($name)
        <p class="hint bad" id="{{ $name }}-note">{{ $message }}</p>
    @elseif ($hint)
        <p class="hint" id="{{ $name }}-note">{{ $hint }}</p>
    @enderror
</div>
