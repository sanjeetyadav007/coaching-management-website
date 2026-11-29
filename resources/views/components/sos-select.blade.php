@props(['label' => null, 'name' => null, 'options' => [], 'value' => null, 'hint' => null, 'required' => false, 'placeholder' => null, 'id' => null])
@php
    $id = $id ?? ($name ? 'sos-' . $name : null);
    $selected = old($name, $value);
    $error = $name ? $errors->first($name) : null;
@endphp
<div {{ $attributes->merge(['class' => 'mb-3']) }}>
    @if($label)
        <label for="{{ $id }}" class="sos-label">{{ $label }} @if($required)<span class="required">*</span>@endif</label>
    @endif
    <select name="{{ $name }}" id="{{ $id }}" class="sos-select @error($name) is-invalid @enderror" @if($required) required @endif>
        @if($placeholder !== null)
            <option value="">{{ $placeholder }}</option>
        @endif
        @foreach($options as $optValue => $optLabel)
            <option value="{{ $optValue }}" @selected((string) $selected === (string) $optValue)>{{ $optLabel }}</option>
        @endforeach
    </select>
    @if($error)
        <div class="sos-error">{{ $error }}</div>
    @elseif($hint)
        <div class="sos-hint">{{ $hint }}</div>
    @endif
</div>
