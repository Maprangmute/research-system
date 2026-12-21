@foreach ($fields as $name => $field)
    @php
        [$label, $default, $choices] = $field;
        $totals = $field[3] ?? null;
        $selected = (string) ($filters[$name] ?? '');
    @endphp
    <label>{{ $label }}
        <select name="{{ $name }}" aria-label="{{ $label }}">
            @foreach (['' => $default] + collect($choices)->all() as $value => $text)
                @php
                    $active = $name === 'type'
                        ? mb_strtolower($selected) === mb_strtolower($value)
                        : $selected === (string) $value;
                @endphp
                <option value="{{ $value }}" @selected($active) @if ($totals) data-label="{{ $text }}" @endif>{{ $text }}@if ($totals) ({{ number_format($totals[$value ?: 'all'] ?? 0) }})@endif</option>
            @endforeach
        </select>
    </label>
@endforeach
