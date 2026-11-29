{{--
    A drawer's actions, pinned to its foot above a rule
    (docs/ui/components/drawer.md): the default slot on the right (Cancel,
    then the last step), `start` on the left, away from them (a destructive
    act, or a summary such as the total).
--}}
<div
    {{ $attributes->class('mt-auto flex flex-wrap items-center justify-end gap-2 border-t border-zinc-800/10 pt-6 dark:border-white/10') }}
>
    <div class="me-auto empty:hidden">{{ $start ?? '' }}</div>
    {{ $slot }}
</div>
