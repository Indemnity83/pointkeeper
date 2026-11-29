{{--
    A table row that opens something (docs/ui/components/row-link.md): it
    lightens on hover and ends in a chevron, in a last narrow column the
    table adds (`<flux:table.column class="w-8" />`). The slot is its cells,
    the title cell holding an x-row-link stretched over the row. Other
    attributes (wire:key, data-test, a class) go on the row.
--}}
<flux:table.row
    {{ $attributes->class('relative hover:bg-zinc-50 dark:hover:bg-white/5') }}
>
    {{ $slot }}
    <flux:table.cell
        align="end"
        class="w-8"
    >
        <x-chevron class="ml-auto"
    /></flux:table.cell>
</flux:table.row>
