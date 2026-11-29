{{--
    A stacked list's row (docs/ui/components/list.md), which always opens
    something: a page (`href`) or a drawer (`modal`). Its title (an
    x-row-link) stretches over the row, the row lightens on hover, and a
    chevron ends it. `leading` comes before the title (an avatar), `note`
    beside it (a status dot), `meta` under it; `end` is the right-hand line (a status dot, a badge, a figure)
    with `sub` under it. Empty parts collapse. Other attributes (wire:click,
    wire:key, data-test, a class) go on the row.
--}}
@props (['href' => null, 'modal' => null])

<li
    {{ $attributes->class('relative flex items-center justify-between gap-x-6 px-3 py-3 hover:bg-zinc-50 dark:hover:bg-white/5') }}
>
    <div class="flex min-w-0 flex-1 items-center gap-x-4">
        <div class="shrink-0 empty:hidden">{{ $leading ?? '' }}</div>
        <div class="min-w-0">
            <div class="flex min-w-0 items-center gap-x-2 text-sm/6">
                <x-row-link
                    :$href
                    :$modal
                    class="truncate"
                    >{{ $slot }}</x-row-link
                >
                <span class="shrink-0 empty:hidden">{{ $note ?? '' }}</span>
            </div>
            <p class="truncate text-xs/5 text-zinc-500 empty:hidden dark:text-zinc-400">{{ $meta ?? '' }}</p>
        </div>
    </div>
    <div class="flex max-w-1/2 min-w-0 items-center gap-x-4">
        <div class="flex min-w-0 flex-col items-end empty:hidden">
            <p class="max-w-full truncate text-sm/6 text-zinc-800 empty:hidden dark:text-white">{{ $end ?? '' }}</p>
            <p class="max-w-full truncate text-xs/5 text-zinc-500 tabular-nums empty:hidden dark:text-zinc-400">{{ $sub ?? '' }}</p>
        </div>
        <x-chevron />
    </div>
</li>
