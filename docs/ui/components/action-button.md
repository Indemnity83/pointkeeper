# Action button

`x-action-button`

A labeled button that becomes a square icon on a phone. It's a page's add in the header, and a list's add or Export at its toolbar's end.

```blade
{{-- An index page's add, in the header --}}
<x-action-button icon="plus" :href="route('chores.create')">Add a chore</x-action-button>

{{-- A list's add, at the end of its toolbar --}}
<x-action-button size="sm" icon="plus" x-on:click="$flux.modal('add-day-off').show()">Add a Day Off</x-action-button>
```

## Reference

| Prop | Description |
| --- | --- |
| `icon` | The Heroicon shown before the label, and alone on a phone. Required. |
| `size` | `base` (default) in a header; `sm` in a toolbar. |

| Slot | Description |
| --- | --- |
| default | The label. It's also the button's `aria-label`, so the square on a phone is still named. |

Any other attribute goes on the button: `href`, `wire:click`, `x-on:click`, `disabled`.

## Rules

- **Never the accent.** An add in a header or toolbar starts something; the drawer it opens has the indigo last step.
- **For an add, the label is "Add a …"** (Add a chore, Add a kid), or what the act is (Post a Bounty, Record a Cash-out, Award a bonus).
