# Drawer

`x-drawer`, `x-drawer.form`, `x-drawer.footer`, `x-drawer.cancel`

A record's panel: it slides in from the right over a dimmed page, has its ✕ outside its left edge, scrolls inside, and pins its actions to its foot. Use it for anything that reads, edits or adds a record. A decision about something already on screen is a modal instead (`x-confirm-modal`; see [Foundations](../foundations.md#drawers-and-modals)).

```blade
<x-drawer name="chore" :heading="$chore->name">
    <x-slot:description>As it shows on the Board.</x-slot:description>

    <x-drawer.form wire:submit="save">
        <flux:input wire:model="name" label="Name" />
        …

        <x-drawer.footer>
            <x-slot:start><x-danger-button wire:click="archive">Archive</x-danger-button></x-slot:start>
            <x-drawer.cancel />
            <flux:button type="submit" variant="primary">Save chore</flux:button>
        </x-drawer.footer>
    </x-drawer.form>
</x-drawer>
```

A drawer that only shows a record leaves out the form, and the footer too if it has nothing to do:

```blade
<x-drawer name="entry" :heading="$entry->reason">
    <x-slot:description>{{ $entry->kid->name }} · {{ $entry->when }}</x-slot:description>

    <x-details>…</x-details>
    …
</x-drawer>
```

Open it like any Flux modal: `<flux:modal.trigger name="chore">`, `$flux.modal('chore').show()`, or `Flux::modal('chore')->show()` from Livewire.

## Reference

### x-drawer

| Prop | Description |
| --- | --- |
| `name` | The modal's name, which opens it. Required. |
| `heading` | The drawer's title. Required. |
| `width` | `default` (`md:max-w-2xl`), `wide` (`md:max-w-3xl`, for an email) or `widest` (`md:max-w-3xl lg:max-w-4xl xl:max-w-5xl`, for a form of rich text). |

| Slot | Description |
| --- | --- |
| `description` | One line under the heading. |
| `leading` | Before the heading, such as a kid's avatar. |
| `actions` | At the heading's right: the record's [`x-history-button`](history-button.md). |
| default | The drawer's content, with 24px between its parts. |

### x-drawer.form

The drawer's form. It adds no box of its own, so its fields and footer stay the drawer's own rows. Attributes go on the form: `wire:submit`, `x-data`. A drawer that holds forms of its own (a kid's sections, each saved separately) leaves it out.

### x-drawer.footer

The drawer's actions, pinned to its foot above a rule. It wraps on a phone when they don't fit.

| Slot | Description |
| --- | --- |
| default | The right-hand actions: `x-drawer.cancel`, then the last step. |
| `start` | The left side: a destructive act (`x-danger-button`) or a summary (`<flux:text class="text-sm">200 pts = $20.00</flux:text>` on a Cash-out). |

### x-drawer.cancel

A ghost Cancel that closes the drawer.

## Rules

- **The last step is the one accent button,** at the bottom right, after Cancel. A drawer that only shows a record has a plain Done, or no footer at all.
- **A destructive act goes at the bottom left,** in `start`, never beside Save. Archive and Remove each confirm in a modal over the drawer.
- **Adding a record opens its drawer empty,** with an "Add a …" heading, and without the destructive act.
- **Decide by what the window is, not how many fields it has:** a Day Off's two dates are still a drawer.
