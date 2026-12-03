@props(['name', 'label', 'type' => 'text', 'value' => null, 'options' => null])
@php($errorKey = trim(str_replace(['[', ']'], ['.', ''], $name), '.'))
@php($fieldValue = old($errorKey, $value))
@php($fieldId = $attributes->get('id') ?? 'field-'.\Illuminate\Support\Str::uuid())
<div class="field">
    <label for="{{ $fieldId }}">{{ $label }} @if($attributes->get('required'))<span aria-label="kötelező">*</span>@endif</label>
    @if($options !== null)
        <select id="{{ $fieldId }}" name="{{ $name }}" {{ $attributes->except('id')->class(['form-select', 'is-invalid' => $errors->has($errorKey)]) }} @error($errorKey) aria-invalid="true" aria-describedby="{{ $fieldId }}-error" @enderror>
            @foreach($options as $key => $text)<option value="{{ $key }}" @selected((string)$fieldValue === (string)$key)>{{ $text }}</option>@endforeach
        </select>
    @elseif($type === 'textarea')
        <textarea id="{{ $fieldId }}" name="{{ $name }}" rows="3" {{ $attributes->except('id')->class(['form-control', 'is-invalid' => $errors->has($errorKey)]) }} @error($errorKey) aria-invalid="true" aria-describedby="{{ $fieldId }}-error" @enderror>{{ $fieldValue }}</textarea>
    @else
        <input id="{{ $fieldId }}" name="{{ $name }}" type="{{ $type }}" @if($type !== 'file' && $type !== 'password') value="{{ $fieldValue }}" @endif {{ $attributes->except('id')->class(['form-control', 'is-invalid' => $errors->has($errorKey)]) }} @error($errorKey) aria-invalid="true" aria-describedby="{{ $fieldId }}-error" @enderror>
    @endif
    @error($errorKey)<p class="field-error" id="{{ $fieldId }}-error">{{ $message }}</p>@enderror
</div>
