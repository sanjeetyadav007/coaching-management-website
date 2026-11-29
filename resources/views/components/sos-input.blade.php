@props(['label' => null, 'name' => null, 'type' => 'text', 'value' => null, 'hint' => null, 'required' => false, 'id' => null])
@php
    $id = $id ?? ($name ? 'sos-' . $name : null);
    $error = $name ? $errors->first($name) : null;
@endphp
<div {{ $attributes->merge(['class' => 'mb-3']) }}>
    @if($label)
        <label for="{{ $id }}" class="sos-label">{{ $label }} @if($required)<span class="required">*</span>@endif</label>
    @endif
    @if($type === 'textarea')
        <textarea name="{{ $name }}" id="{{ $id }}" class="sos-input @error($name) is-invalid @enderror" @if($required) required @endif {{ $attributes->except(['class']) }}>{{ old($name, $value) }}</textarea>
    @else
        <input type="{{ $type }}" name="{{ $name }}" id="{{ $id }}" value="{{ old($name, $value) }}" class="sos-input @error($name) is-invalid @enderror" @if($required) required @endif {{ $attributes->except(['class']) }}>
    @endif
    @if($error)
        <div class="sos-error">{{ $error }}</div>
    @elseif($hint)
        <div class="sos-hint">{{ $hint }}</div>
    @endif
</div>
