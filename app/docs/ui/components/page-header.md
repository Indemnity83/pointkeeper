# Page header

`x-page-header`

The top of every Parent Admin page: the title (the page's `h1`), a line of meta under it, the page's status, and its actions.

```blade
<x-page-header title="Unload the dishwasher" meta="Daily · Rotation: Mia, Leo · 10 pts">
    <x-slot:badge><x-status-badge :for="$chore" /></x-slot:badge>
</x-page-header>
```

## Reference

| Prop | Description |
| --- | --- |
| `title` | The page's title. Required. |
| `meta` | One line under the title: what the page is for, or a summary such as schedule · who · Points. As a slot when it ends in a link (a kid's Their timeline). |

| Slot | Description |
| --- | --- |
| `badge` | The page's state, an `x-status-badge`, running on after the title's last word. |
| `action` | Top right: an index page's add (`x-action-button`), or a record's History (`x-history-button`). |

## Rules

- **No accent in the header.** An index page's add is a plain button (`x-action-button icon="plus"`), and a record's actions sit with what they act on: no page has a Menu.
- **The header owns the space below it,** so nothing that follows adds any (`x-page` handles the rest).
