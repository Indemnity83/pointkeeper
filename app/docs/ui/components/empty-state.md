# Empty state

`x-empty-state`

What a list shows in its place when there's nothing in it: what goes there, where it comes from, and the add. See [Foundations](../foundations.md#empty-lists).

```blade
<x-empty-state
    heading="No chores yet"
    text="Each chore you set up is listed here, with who it belongs to and what it pays."
>
    <flux:button
        size="sm"
        icon="plus"
        wire:click="openAdd"
        >Add a chore</flux:button
    >
</x-empty-state>

{{-- A list emptied by a search --}}
<x-empty-state :heading="'Nothing matches “'.$search.'”'">
    <flux:button
        size="sm"
        wire:click="$set('search', '')"
        >Clear the search</flux:button
    >
</x-empty-state>
```

## Reference

| Prop      | Description                                                                             |
| --------- | --------------------------------------------------------------------------------------- |
| `heading` | What isn't there yet ("No chores yet"). Required.                                       |
| `text`    | A sentence on what a row is and where it comes from. Left out, nothing is drawn for it. |

| Slot    | Description                                                                                                |
| ------- | ---------------------------------------------------------------------------------------------------------- |
| default | The add, as a plain small button, or the way out of a search or filter. Left out, nothing is drawn for it. |

## Rules

- **It replaces the list,** stats and toolbar included, when there's nothing to count, filter or search; a list emptied by a filter keeps its toolbar.
- **The add is a plain button,** even when the header or toolbar has it too.
