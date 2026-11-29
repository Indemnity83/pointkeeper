# Status dot

`x-status-dot`

A state in a list or a table: a small dot beside its word, in the size and color of the text around it. In a page header the same state is a badge (`x-status-badge`); see [Foundations](../foundations.md#states-in-lists-and-pages).

```blade
<x-status-dot :for="$task->outcome" />

{{-- In a table cell, with an action after the word --}}
<x-status-dot :for="$chore->assignmentState()">
    No kid assigned · <flux:link :accent="false" class="relative z-10" :href="…">Assign one</flux:link>
</x-status-dot>
```

## Reference

| Prop | Description |
| --- | --- |
| `for` | The enum or model whose state it shows. Its word and color come from `App\View\Components\StatusBadge`, the one place state colors are decided, so a state is the same color as a dot and as a badge. A state with no badge may still have a color for a dot (a Completed Task is green); with nothing for it (`null`) the dot is slate. An entry on a record's Activity (a `TimelineEntry`) gives a color and no word. The color it resolved to is the dot's `data-status-color`, for tests. |

| Slot | Description |
| --- | --- |
| default | The word, when the page says more than the state's own label ("No kid assigned · Assign one", "Day Off until Apr 12"). |

## Rules

- **The word is the text's color;** the dot carries the state. No amber or red text beside a dot.
- **Colors mean one thing each:** green good, amber needs attention, orange gone wrong or Points owed back, blue in progress or a kind, slate neutral, red only Missed (the table is in [Foundations](../foundations.md#color)).
- **One dot per row,** for the state worth scanning for.
