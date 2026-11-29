# Drag handle

`x-drag-handle`

A row's drag handle (`bars-2`, named "Drag to reorder"): the only place a drag starts in a sortable list or table, so the rest of the row stays a link or a click target. It sits above the row's link (`relative z-10`), so the two never fight, and reaches into the row's start padding, so a row with one stays aligned with the rest. A chore's Rotation (in an [`x-attachments.item`](attachments.md)'s `leading`) and the Kids table (in an [`x-link-row`](row-link.md)'s first cell) use it.

```blade
<x-attachments wire:sort="reorder">
    <x-attachments.item wire:key="rotation-{{ $kid->id }}" wire:sort:item="{{ $kid->id }}">
        <x-slot:leading>
            <x-drag-handle wire:sort:handle />
            <x-avatar :user="$kid" size="xs" circle />
        </x-slot:leading>
        {{ $kid->name }}
        …
    </x-attachments.item>
</x-attachments>

{{-- In a table whose rows open something --}}
<flux:table.rows wire:sort="reorder">
    <x-link-row wire:key="kid-{{ $kid->id }}" wire:sort:item="{{ $kid->id }}">
        <flux:table.cell>
            <div class="flex items-center gap-3">
                <x-drag-handle wire:sort:handle />
                <x-row-link :href="route('kids.show', $kid)">{{ $kid->name }}</x-row-link>
            </div>
        </flux:table.cell>
        …
    </x-link-row>
</flux:table.rows>
```

## Reference

It takes no props or slots. Pass `wire:sort:handle`, which makes it the row's drag handle; other attributes go on the button.

It needs the Livewire sortable around it: an ancestor with `wire:sort="method"` (the list or `flux:table.rows`) and a row with `wire:sort:item="key"`.

### Keyboard

On the focused handle, **Alt+↑** and **Alt+↓** move its row one place, through the list's own `wire:sort` method (called with the row's key and its new position, as a drop there would be), and keep the handle focused. At the top or bottom of the list nothing happens. It counts only the rows of its own list, not those of a sortable nested inside one.

## Rules

- **Reordering is the drag handle,** saved on drop, never ↑ ↓ buttons. It shows on a phone too.
- **It goes first in the row,** before its avatar or icon.
- **One per row, and only in a list whose order matters** (a chore's Rotation, the order of the Kids).
