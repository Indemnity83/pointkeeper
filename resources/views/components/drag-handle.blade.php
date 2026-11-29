{{--
    A row's drag handle (docs/ui/components/attachments.md): `bars-2`, the
    only place a drag starts (pass wire:sort:handle), above the row's link
    so the two never fight. It reaches into the row's start padding, so a
    row with one stays aligned with the rest. From the keyboard, Alt+Up and
    Alt+Down move its row one place through the list's own wire:sort
    method, as a drop there would, and keep the handle focused.
--}}
<button
    type="button"
    aria-label="{{ __('Drag to reorder') }}"
    aria-keyshortcuts="Alt+ArrowUp Alt+ArrowDown"
    data-drag-handle
    x-data="{
        move(places) {
            const item = $el.closest('[wire\\:sort\\:item]');
            const list = item?.parentElement?.closest('[wire\\:sort]');

            if (!item || !list) {
                return;
            }

            const items = [
                ...list.querySelectorAll('[wire\\:sort\\:item]'),
            ].filter(
                (each) => each.parentElement.closest('[wire\\:sort]') === list,
            );
            const to = items.indexOf(item) + places;

            if (to < 0 || to >= items.length) {
                return;
            }

            const key = item.getAttribute('wire:sort:item');

            $wire.call(list.getAttribute('wire:sort'), key, to).then(() => {
                list.querySelector(
                    `[wire\\:sort\\:item='${CSS.escape(key)}'] [data-drag-handle]`,
                )?.focus();
            });
        },
    }"
    x-on:keydown.alt.up.prevent="move(-1)"
    x-on:keydown.alt.down.prevent="move(1)"
    {{ $attributes->class('relative z-10 -ml-2 flex cursor-grab items-center px-1 text-zinc-400 hover:text-zinc-600 dark:text-zinc-500 dark:hover:text-zinc-300') }}
>
    <flux:icon.bars-2 variant="mini" />
</button>
