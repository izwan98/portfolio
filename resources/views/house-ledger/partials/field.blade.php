{{--
    Labelled input for Settings. Old input is only restored in the form that was submitted.
    $form, $name, $label, $value; optional: $type, $hint, $attrs
--}}
@php
    $mine = old('_form') === $form;
    $type ??= 'text';
    $money = $type === 'money';
    $error = $mine ? $errors->first($name) : null;
@endphp
<label class="block {{ $class ?? '' }}">
    <span class="text-sm">{{ $label }}</span>
    <input type="{{ $money ? 'number' : $type }}" name="{{ $name }}" value="{{ $mine ? old($name) : $value }}"
           @if ($money) step="0.01" min="0" inputmode="decimal" @endif {!! $attrs ?? '' !!}
           @if ($error) aria-invalid="true" @endif
           class="mt-1 block h-11 w-full min-w-0 rounded-lg border bg-white px-3 text-base outline-none focus:border-ink/60 {{ $error ? 'border-red-700' : 'border-ink/20' }}">
    @if ($error)
        <span class="mt-1 block text-sm text-red-700">{{ $error }}</span>
    @elseif (! empty($hint))
        <span class="mt-1 block text-xs text-ink/60">{{ $hint }}</span>
    @endif
</label>
