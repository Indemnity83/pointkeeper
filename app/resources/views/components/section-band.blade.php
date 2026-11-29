{{--
    A section's gray band on a record page (docs/ui/components/section-band.md):
    its name, small and uppercase, and on the right its small plus buttons
    (a kid's + Adjustment, a chore's + Kid). `heading` is
    the name; the slot is the buttons. As a bordered list's first row
    (x-attachments.band) or a group's (x-group) its corners are the
    border's.
--}}
@props (['heading'])

<div
    {{ $attributes->class('flex items-center justify-between gap-4 rounded-lg bg-zinc-800/5 px-3 py-2 dark:bg-white/5 [li>&]:rounded-none [[data-band]>&]:rounded-none') }}
>
    <h2
        class="text-xs font-semibold tracking-wide text-zinc-500 uppercase dark:text-zinc-400"
    >
        {{ $heading }}
    </h2>
    <div class="flex gap-2 empty:hidden">{{ $slot }}</div>
</div>
