{{--
    A toolbar's Filter (docs/ui/components/toolbar.md): a button reading
    Filter, with how many are `applied` once any are, opening the filter
    menu (the slot), kept open while you pick. x-toolbar and x-toolbar.group
    draw it. `compact` drops the word on a phone, leaving the funnel and the
    count (a group's band, where the row is short). Other attributes go on
    the dropdown.
--}}
@props (['applied' => 0, 'compact' => false])

@php
    $count = match ((int) $applied) {
        0 => 'hidden',
        default => '',
    };

    $label = match ((bool) $compact) {
        true => 'max-sm:sr-only',
        false => '',
    };
@endphp

<flux:dropdown {{ $attributes }}>
    <flux:button
        size="sm"
        icon="funnel"
        icon:variant="outline"
        data-test="toolbar-filter"
    >
        <span class="{{ $label }}">{{ __('Filter') }}</span>
        <span
            class="{{ $count }}"
            data-test="toolbar-applied"
            ><x-count :value="$applied"
        /></span>
    </flux:button>

    <flux:menu
        keep-open
        class="min-w-64"
        >{{ $slot }}</flux:menu
    >
</flux:dropdown>
