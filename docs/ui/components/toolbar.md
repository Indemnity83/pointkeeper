# Toolbar

`x-toolbar`, `x-toolbar.group`, `x-toolbar.filter`, `x-toolbar.chip`

The row above a data table or list, at every width: **Filter** on the left, a chip for each applied filter, **search** on the right, then a view switch where there is one, then the list's add. A table in a bordered group (`x-toolbar.group`, a kid's Ledger) carries the same controls in its band instead.

```blade
<x-toolbar
    :applied="count($outcome)"
    search="Search a chore or kid"
    search:wire:model.live.debounce="search"
>
    <x-slot:filters>
        <flux:menu.group heading="Outcome">
            <flux:menu.checkbox.group wire:model.live="outcome">
                <flux:menu.checkbox value="missed">
                    Missed</flux:menu.checkbox
                >
                …
            </flux:menu.checkbox.group>
        </flux:menu.group>
        <flux:menu.group heading="When">
            <flux:menu.radio.group wire:model.live="when">
                …</flux:menu.radio.group
            >
        </flux:menu.group>
    </x-slot:filters>

    <x-slot:chips>
        <x-toolbar.chip wire:click="clear('missed')">Missed</x-toolbar.chip>
    </x-slot:chips>

    <x-slot:end>
        <x-action-button
            size="sm"
            icon="plus"
            x-on:click="$flux.modal('chore').show()"
            >Add a chore</x-action-button
        >
    </x-slot:end>
</x-toolbar>
```

## Reference

### x-toolbar

| Prop       | Description                                                                                           |
| ---------- | ----------------------------------------------------------------------------------------------------- |
| `applied`  | How many filters are applied, shown on Filter once any are (hidden at `0`). Default `0`.              |
| `search`   | The search box's placeholder.                                                                         |
| `search:*` | Attributes for the search box: `search:wire:model.live.debounce`, `search:clearable`, `search:value`. |

| Slot      | Description                                                                                                                        |
| --------- | ---------------------------------------------------------------------------------------------------------------------------------- |
| `filters` | The filter menu's contents. It stays open while you pick.                                                                          |
| `chips`   | An `x-toolbar.chip` for each applied filter. Hidden on a phone, where the count says enough.                                       |
| `end`     | After search: a view switch (`flux:radio.group variant="segmented" size="sm"`), then the list's add (`x-action-button size="sm"`). |

Spacing above it comes from what's above: `class="mt-10"` under the stats.

### x-toolbar.group

A table in a bordered group, its toolbar the group's gray band: the table's name and its count on the left; on the right the chips for the applied filters, **Filter**, **search**, then **Actions** (a dropdown styled like Filter, its outline icon `bolt`: the page's exports and occasional acts) and the add. The chips sit in the band just left of Filter while any filter is applied, wrapping within the band when they crowd it and never on a row of their own, and hide on a phone, where the count says enough. On a phone Filter drops its word (the funnel and the count stay) and search drops to its own line under the band's buttons. The slot is the table: a `flux:table` with `bleed`, whose edge cells the group pads; it isn't paginated. A list goes in it the same way, an `x-attachments flush` (a chore's Kids).

```blade
<x-toolbar.group
    :heading="__('Ledger')"
    :applied="count($reason)"
    :search="__('Search a chore or reason')"
    search:wire:model.live.debounce="search"
>
    <x-slot:meta>
        {{ __(':count entries this week', ['count' => 14]) }}
    </x-slot:meta>
    <x-slot:filters>
        …
    </x-slot:filters>
    <x-slot:chips>
        …
    </x-slot:chips>
    <x-slot:end>
        <flux:dropdown align="end">
            <flux:button
                size="sm"
                icon="bolt"
                icon:variant="outline"
                ><span
                    class="max-sm:sr-only"
                    >{{ __('Actions') }}</span
                ></flux:button
            >
            <flux:menu>…the exports, then Record a Cash-out…</flux:menu>
        </flux:dropdown>
        <x-action-button
            size="sm"
            icon="plus"
            :aria-label="__('Add an adjustment')"
            >{{ __('Adjustment') }}</x-action-button
        >
    </x-slot:end>

    <flux:table bleed>…</flux:table>
</x-toolbar.group>
```

| Prop                            | Description                                     |
| ------------------------------- | ----------------------------------------------- |
| `heading`                       | The table's name, on the band's left. Required. |
| `applied`, `search`, `search:*` | As `x-toolbar`'s.                               |

| Slot                      | Description                                                       |
| ------------------------- | ----------------------------------------------------------------- |
| `meta`                    | Quiet, beside the name: the table's count ("14 entries this week"). |
| `filters`, `chips`, `end` | As `x-toolbar`'s; the chips sit in the band, left of Filter.      |
| default                   | The table, or a flush list.                                       |

### x-toolbar.filter

The Filter button and its menu, kept open while you pick, with the count of `applied` filters once any are. `x-toolbar` and `x-toolbar.group` draw it; a page doesn't. `compact` drops the word on a phone (a group's band). Other attributes go on the dropdown.

### x-toolbar.chip

An applied filter's name and an ✕ that clears it. Attributes (`wire:click`) go on the ✕.

## Rules

- **Filters are grouped under headings:** checkboxes (`flux:menu.group`) for any-of, where nothing ticked means no filter, bound to their array on a `flux:menu.checkbox.group` (a `wire:model` on each `flux:menu.checkbox` sends `false` in the browser, not the array); radios (`flux:menu.radio.group`, inside a `flux:menu.group` that carries the heading, since the radio group draws none) for one-of, like a date range or Active / Archived.
- **A filter applied by default gets no chip** (Chores' Active, the Ledger's This week).
- **Sorting lives on the column headings,** never in the filter.
- **No segmented filters, and no filter on the right,** except in a group's band, where Filter sits just before search.
- **A table in a bordered group carries its toolbar in its band** (`x-toolbar.group`); a full-width table with no band keeps the toolbar above it.
