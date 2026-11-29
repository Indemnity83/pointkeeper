{{--
    The stacked list (docs/ui/components/list.md): rows divided by lines,
    each opening something across its whole width. No line under the last
    row, as a table has none, so pagination's line is the only one below.
    Its rows are x-list.item; its add is a plus on an x-section-band above it.
--}}
<ul
    role="list"
    {{ $attributes->class('divide-y divide-zinc-800/10 dark:divide-white/20') }}
>
    {{ $slot }}
</ul>
