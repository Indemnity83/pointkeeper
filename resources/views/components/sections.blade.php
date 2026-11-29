{{--
    A details page's sections, stacked (docs/ui/components/sections.md):
    48px apart with a rule halfway, drawn here so no section needs to know
    whether it's last. Its children are x-sections, or a full-width block
    that belongs between them. It's a container, so each section lays itself
    out by the room it has: two columns from 48rem (a page), heading over
    content below that (a phone, a drawer).
--}}
<div
    {{ $attributes->class('@container divide-y divide-zinc-800/10 *:py-12 *:first:pt-0 *:last:pb-0 dark:divide-white/10') }}
>
    {{ $slot }}
</div>
