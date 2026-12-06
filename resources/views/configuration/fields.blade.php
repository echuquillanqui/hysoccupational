@foreach ($fields as [$field, $label, $type, $length, $required])
    <div class="col-md-6">
        <label class="form-label" for="{{ $fieldPrefix ?? $bag }}-{{ $field }}">{{ $label }}{{ $required ? ' *' : '' }}</label>
        <input id="{{ $fieldPrefix ?? $bag }}-{{ $field }}" name="{{ $field }}" type="{{ $type }}" maxlength="{{ $length }}"
            class="form-control @error($field, $bag) is-invalid @enderror"
            value="{{ $errors->getBag($bag)->any() ? old($field) : (isset($record) ? $record->$field : null) }}"
            @if ($required) required @endif
            @if ($field === 'ruc') inputmode="numeric" pattern="[0-9]{11}" @endif
            @if (isset($lists[$field])) list="{{ $lists[$field] }}" @endif
            @error($field, $bag) aria-invalid="true" aria-describedby="{{ $fieldPrefix ?? $bag }}-{{ $field }}-error" @enderror>
        @error($field, $bag)
            <div class="invalid-feedback" id="{{ $fieldPrefix ?? $bag }}-{{ $field }}-error">{{ $message }}</div>
        @enderror
    </div>
@endforeach
