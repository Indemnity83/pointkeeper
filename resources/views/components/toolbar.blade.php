{{--
    The row above a data table or list (docs/ui/components/toolbar.md), at
    every width: Filter on the left, its menu the `filters` slot, kept open
    while you pick, with how many are `applied` once any are; a chip for each
    applied filter (`chips`, hidden on a phone); search on the right
    (`search` its placeholder, `search:` attributes on the input); then `end`,
    a view switch and the list's add.
--}}
@props (['applied' => 0, 'search' => null])

@php
    $input = collect($attributes->whereStartsWith('search:')->getAttributes())
        ->mapWithKeys(fn ($value, $key) => [substr($key, strlen('search:')) => $value])
        ->all();
@endphp

<div
    {{ $attributes->whereDoesntStartWith('search:')->class('flex items-center gap-2') }}
>
    <x-toolbar.filter :$applied>{{ $filters ?? '' }}</x-toolbar.filter>

    <div
        class="flex min-w-0 flex-1 items-center gap-2 empty:hidden max-sm:hidden"
    >
        {{ $chips ?? '' }}
    </div>

    <flux:input
        icon="magnifying-glass"
        :placeholder="$search"
        size="sm"
        class="ml-auto min-w-0 max-sm:flex-1 sm:max-w-64"
        {{ $attributes->only([])->merge($input) }}
    />

    {{ $end ?? '' }}
</div>
