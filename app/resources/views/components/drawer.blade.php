{{--
    A record's drawer (docs/ui/components/drawer.md): Flux's flyout from the
    right, the page dimmed behind it, the ✕ outside its left edge, its own
    scrolling panel and its heading at the top. `width` is `default`
    (md:max-w-2xl), `wide` (md:max-w-3xl, an email) or `widest` (3xl, then
    4xl and 5xl on a desktop, a form of rich text).
    `leading` sits before the heading, `description` under it, `actions`
    at its right (a record's History button); the default
    slot is the rest, an editing drawer's x-drawer.form with its
    x-drawer.footer.
--}}
@props (['name', 'heading', 'width' => 'default'])

@php
    $classes = Flux::classes()
        ->add('w-[calc(100%-2.5rem)] overflow-visible! p-0! backdrop:bg-zinc-500/75! sm:w-[calc(100%-4rem)] dark:backdrop:bg-zinc-900/50!')
        ->add(match ($width) {
            'wide' => 'md:max-w-3xl',
            'widest' => 'md:max-w-3xl lg:max-w-4xl xl:max-w-5xl',
            default => 'md:max-w-2xl',
        });
@endphp

<flux:modal
    :$name
    variant="flyout"
    :closable="false"
    {{ $attributes->class($classes) }}
>
    <div class="absolute top-0 left-0 -ml-8 flex pt-4 pr-2 sm:-ml-10 sm:pr-4">
        <flux:modal.close>
            <button
                type="button"
                class="relative rounded-md text-zinc-300 hover:text-white dark:text-zinc-400 dark:hover:text-white"
            >
                <span class="absolute -inset-2.5"></span>
                <span class="sr-only">{{ __('Close panel') }}</span>
                <flux:icon.x-mark class="size-6" />
            </button>
        </flux:modal.close>
    </div>

    <div class="flex h-dvh flex-col gap-6 overflow-y-auto p-8">
        <div class="flex min-w-0 items-center gap-4">
            <div class="shrink-0 empty:hidden">{{ $leading ?? '' }}</div>
            <div class="min-w-0 flex-1">
                <flux:heading size="xl">{{ $heading }}</flux:heading>
                <flux:text
                    class="mt-1 empty:hidden"
                    >{{ $description ?? '' }}</flux:text
                >
            </div>
            <div class="shrink-0 self-start empty:hidden">
                {{ $actions ?? '' }}
            </div>
        </div>

        {{ $slot }}
    </div>
</flux:modal>
