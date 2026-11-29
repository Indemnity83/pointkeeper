# Row link

`x-row-link`, `x-chevron`, `x-link-row`

"A row that opens something is a link across the whole row", once for every list and table. [`x-list.item`](list.md) and [`x-attachments.item`](attachments.md) use these already; a table uses them directly.

```blade
<flux:table>
    <flux:table.columns>
        <flux:table.column>Chore</flux:table.column>
        …
        <flux:table.column class="w-8" />
    </flux:table.columns>
    <flux:table.rows>
        <x-link-row>
            <flux:table.cell>
                <x-row-link :href="route('chores.show', $chore)">{{ $chore->name }}</x-row-link>
                <p class="text-xs/5 text-zinc-500 dark:text-zinc-400">{{ $chore->who }}</p>
            </flux:table.cell>
            …
        </x-link-row>
    </flux:table.rows>
</flux:table>
```

## Reference

### x-row-link

The row's title, stretched over the whole row (the row must be `relative`, which `x-link-row` and the list items are).

| Prop | Description |
| --- | --- |
| `href` | It's a link to this page. |
| `modal` | It's a button that opens this drawer. |

With neither, it's the row's plain title.

### x-chevron

The gray chevron that ends a row that opens something.

### x-link-row

A `flux:table.row` that opens something: it lightens on hover and ends in a chevron, in a last narrow column the table adds (`<flux:table.column class="w-8" />`). Its title cell holds an `x-row-link`. Other attributes go on the row (`class="opacity-60"` for a paused or archived one).

## Rules

- **One link per row.** Anything else in the row either stays out of the way (`pointer-events-none`) or sits above the link with `relative z-10` (a drag handle, Assign one, Undo).
- **No ⋮ menu** in a row that opens something.
