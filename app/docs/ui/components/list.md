# List

`x-list`, `x-list.item`

The stacked list (Tailwind UI's): rows divided by lines, each row opening something across its whole width. Kids, Parents, the Parent Admin home's Today and Open Bounties. A table is for rows compared column by column; a list is for rows read one at a time.

```blade
<x-section-band heading="Kids">
    <flux:button size="xs" icon="plus" wire:click="openAddKid">Kid</flux:button>
</x-section-band>
<x-list>
    <x-list.item :href="route('kids.show', $kid)">
        <x-slot:leading><x-avatar :user="$kid" size="sm" circle /></x-slot:leading>
        {{ $kid->name }}
        <x-slot:meta>{{ $kid->tasks_today }} chores today</x-slot:meta>
        <x-slot:end>{{ $kid->balance }} pts</x-slot:end>
        <x-slot:sub>{{ $kid->last_completed_at->format('M j, g:ia') }}</x-slot:sub>
    </x-list.item>
</x-list>
```

## Reference

### x-list

The list. Its rows are `x-list.item`. Its add is a small plus on an [`x-section-band`](section-band.md) above it (Kids' + Kid), never a row.

### x-list.item

A row. It always opens something: its title is stretched over the row (an [`x-row-link`](row-link.md)), the row lightens on hover, and a chevron ends it.

| Prop | Description |
| --- | --- |
| `href` | The page the row opens. |
| `modal` | The drawer the row opens, instead of a page. |

| Slot | Description |
| --- | --- |
| default | The title. |
| `leading` | Before the title: an avatar (Kids, Parents). |
| `note` | Beside the title, kept whole while the title truncates: a kid's Day Off dot on the Parent Admin home. |
| `meta` | One quiet line under the title: what it is, who it belongs to, what it pays. |
| `end` | The right-hand line: a status dot, a badge, a figure, a role. |
| `sub` | A quiet line under `end`: when, how many. |

Other attributes (`wire:click`, `wire:key`, `data-test`, a class such as `opacity-60` for a kid who is archived) go on the row.

## Rules

- **Every row opens something.** A list of rows that open nothing is a table, or a bordered list ([`x-attachments`](attachments.md)).
- **No ⋮ menus in rows:** the record a row opens has its own actions.
- **A list with a toolbar** has its add at the toolbar's end, not as a row (see [Foundations](../foundations.md#where-adding-lives)).
