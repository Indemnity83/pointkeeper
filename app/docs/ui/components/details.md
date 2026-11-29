# Details

`x-details`, `x-details.item`

The left-aligned description list (Tailwind UI's): a label in the left third and its value in the rest, rows divided by lines, an optional action at a row's end. A chore's Details, a Cash-out, Backups' health. In a one-page record it is `inset` in an [`x-group`](group.md) with `flush`: Tailwind UI's description list in a card, its rows padded and divided edge to edge.

```blade
<x-group :heading="__('Details')" flush>
    <x-details inset>
        <x-details.item :label="__('When')">
            {{ $chore->schedule }}
            <x-slot:action><flux:link as="button" :accent="false" wire:click="edit">Edit</flux:link></x-slot:action>
        </x-details.item>
    </x-details>
</x-group>
```

## Reference

### x-details

The list. Its rows are `x-details.item`.

| Prop | Description |
| --- | --- |
| `inset` | Pads every row alike (`py-4`, the bordered lists' row padding), for a list that fills a bordered group edge to edge (`x-group flush`). Default `false`: the first row has no space above it. |

### x-details.item

| Prop | Description |
| --- | --- |
| `label` | The row's label. Required. |

| Slot | Description |
| --- | --- |
| default | The value: text, a list, a badge, an icon with text. |
| `action` | At the row's end: Edit, Correct, History. |

On a phone the label sits over the value. The first row has no space above it, unless the list is `inset`.

## Rules

- **Details are not a form:** each value's Edit opens where it's changed.
- **Actions are neutral links** (`flux:link :accent="false"`, or `as="button"` for one that opens a modal).
