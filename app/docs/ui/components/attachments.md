# Attachments

`x-attachments`, `x-attachments.band`, `x-attachments.item`, `x-drag-handle`

The bordered list (Tailwind UI's attachment list): a short list inside a rounded border, usually a section's content. Each row has something at its start, a title with a quieter note, and one action at its end, or opens something. A chore's Rotation, a kid's Days Off, the household's parents, passkeys, sessions, backups.

```blade
<x-attachments wire:sort="drop">
    <x-attachments.band heading="Rotation" wire:sort:ignore>
        <flux:dropdown position="bottom" align="end">
            <flux:button size="xs" icon="plus">Kid</flux:button>
            <flux:menu><flux:menu.item wire:click="add(7)">Leo</flux:menu.item></flux:menu>
        </flux:dropdown>
    </x-attachments.band>

    <x-attachments.item wire:key="kid-{{ $kid->id }}" wire:sort:item="{{ $kid->id }}">
        <x-slot:leading><x-drag-handle wire:sort:handle /><x-avatar :user="$kid" size="xs" circle /></x-slot:leading>
        {{ $kid->name }}
        <x-slot:note>Up next</x-slot:note>
        <x-slot:action><flux:link as="button" :accent="false" wire:click="remove({{ $kid->id }})">Remove</flux:link></x-slot:action>
    </x-attachments.item>
</x-attachments>
```

A row that opens a record, with no action of its own:

```blade
<x-attachments.item modal="day-off" wire:click="edit({{ $dayOff->id }})">
    <x-slot:leading><flux:icon.calendar variant="mini" class="text-zinc-500 dark:text-zinc-400" /></x-slot:leading>
    {{ $dayOff->name }}
    <x-slot:meta>{{ $dayOff->dates }} · {{ $dayOff->who }}</x-slot:meta>
</x-attachments.item>
```

A list headed by its band, its add a small plus button on the band instead of an add row (a kid's Days Off; a chore's Rotation, whose + Kid opens a menu of the household's kids):

```blade
<x-attachments id="days-off">
    <x-attachments.band :heading="__('Days Off')">
        <flux:button size="xs" icon="plus" wire:click="openNewDayOff" :aria-label="__('Add a Day Off')">{{ __('Day Off') }}</flux:button>
    </x-attachments.band>
    <x-attachments.item modal="day-off" wire:click="openDayOff({{ $dayOff->id }})">…</x-attachments.item>
</x-attachments>
```

## Reference

### x-attachments

The bordered list. Its rows are `x-attachments.band`, first, and `x-attachments.item`.

| Prop | Description |
| --- | --- |
| `variant` | `default`, or `danger`: a Danger Zone outlined in red (a parent's access, a kid's Archive this kid), each row's action an [`x-danger-button`](danger-button.md) opening a confirmation. A Danger Zone is always last in its column or drawer, with more space above it than the sections before it: `mt-16` in a plain stack (a kid's page), `mt-12` above its rule among `x-sections` (Settings). |
| `flush` | No border of its own, for a list inside a group that draws one: a chore's Kids in its [`x-toolbar.group`](toolbar.md). Default `false`. |

### x-attachments.band

The first row: the list's name on the [section band](section-band.md), its corners the list's, with the list's adds on the right: `flux:button size="xs" icon="plus"` named for what it adds ("+ Day Off", "+ Passkey"), or that button in a `flux:dropdown` when there's a choice (a Rotation's + Kid). An action that isn't an add sits there too, with its own icon (Backups' Back up now, `arrow-up-tray`, disabled while one runs). Every bordered list's add is on its band; none ends in an add row.

| Prop | Description |
| --- | --- |
| `heading` | The list's name. Required. |

Its slot is the buttons. `wire:sort:ignore` goes on its row, keeping it out of a sortable list's drag; other attributes go on the band.

### x-attachments.item

| Prop | Description |
| --- | --- |
| `href` | The row opens this page: its title stretches over the row, it lightens on hover, and a chevron takes the action's place. |
| `modal` | The same, opening a drawer. |

Other attributes (`wire:click`, `wire:key`, `data-test`) go on the row.

| Slot | Description |
| --- | --- |
| default | The title. |
| `leading` | At the start: an icon, an avatar, a drag handle, a number, or several. |
| `note` | Quieter, beside the title from `sm` and under it on a phone: a role, a size, a date. |
| `meta` | A second line under the title. |
| `action` | At the end: one text link (Remove, Edit, Upload, Archive), or a status. Left out on a row that opens something. |

### x-drag-handle

A row's drag handle (`bars-2`, "Drag to reorder"): the only place a drag starts (`wire:sort:handle`), above the row's link so the two never fight. It reaches into the row's padding, so a row with one stays aligned with the rest. From the keyboard, Alt+↑ and Alt+↓ on the focused handle move the row one place through the list's `wire:sort` method, as a drop would.

## Rules

- **One action per row,** a neutral text link: Remove, never an ✕; Edit, not Update.
- **Reordering is the drag handle,** saved on drop, never ↑ ↓ buttons; it shows on a phone too, and Alt+↑ / Alt+↓ move a row from the keyboard.
- **A name in a row with an action is plain text;** the kid is reached from Kids, not from the row.
