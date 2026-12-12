{{-- Label + input (slot) + pesan galat. Tanpa slot: <input class="input" name=…> dengan nilai lama. --}}
@props(['label', 'name', 'type' => 'text', 'value' => null, 'hint' => null])
<div {{ $attributes->only('class') }}>
    <label class="label-mono mb-2 block" for="f-{{ $name }}">{{ $label }}</label>
    @if (trim($slot) !== '')
        {{ $slot }}
    @else
        <input id="f-{{ $name }}" name="{{ $name }}" type="{{ $type }}" value="{{ old($name, $value) }}" class="input" {{ $attributes->except('class') }}
               @error($name) aria-invalid="true" @enderror>
    @endif
    @if ($hint)<p class="mt-1 text-[12px] text-ink-2">{{ $hint }}</p>@endif
    <p class="field-error" role="alert">{{ $errors->first($name) }}</p>
</div>
