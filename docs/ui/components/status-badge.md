# Status badge

`x-status-badge`

A state as a badge: in a page header after the title, or as a tag (Paused, Archived, Invited, Day Off), or as a state that carries a figure in a list, such as a Bounty's Points. In a list or table any other state is a dot ([`x-status-dot`](status-dot.md)); see [Foundations](../foundations.md#states-in-lists-and-pages).

```blade
<x-slot:badge>
    <x-status-badge :for="$chore->status" />
</x-slot:badge>

{{-- A Bounty shows its state, with the Points it pays --}}
<x-status-badge :for="$bounty" />

{{-- A bare status takes its figure --}}
<x-status-badge
    :for="BountyStatus::Open"
    :amount="50"
/>
```

## Reference

| Prop     | Description                                                                                                                                                                                                                                                         |
| -------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `for`    | The enum or model whose state it shows (a chore, Task, kid, Bounty, parent, one of the status enums). Its word and color come from `App\View\Components\StatusBadge`. A state not worth a badge (an active chore, a parent who has signed in) and `null` render nothing. |
| `amount` | The figure a bare status carries: an Open Bounty then reads "50 pts Open". A model brings its own.                                                                                                                                                                  |

## Rules

- **A page never picks a badge color:** a new state gets its word and color in `StatusBadge`, so it is the same color everywhere, as a badge and as a dot.
- **Red is only Missed** (the table is in [Foundations](../foundations.md#color)).
