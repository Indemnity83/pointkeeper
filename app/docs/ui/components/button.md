# Button

`flux:button`, used as Flux ships it ([Flux docs](https://fluxui.dev/components/button)).

## How we use it

| Where | Variant | Example |
| --- | --- | --- |
| The last step of a drawer or modal | `primary` (indigo) | Save chore, Post the Bounty, Record Cash-out |
| Cancel in a drawer or modal | `ghost` | Cancel |
| A section's Save on a page | default | Save rewards |
| A destructive act in a drawer, bottom left | `ghost`, red text | Remove, Archive |
| A confirmation of a destructive act | `danger` | Archive 2 chores |
| A header's or toolbar's add | [`x-action-button`](action-button.md) | Add a chore |

## Rules

- **At most one accent button in view,** and only as the last step of a drawer or modal; red only for danger.
- **Save sits bottom right,** Cancel to its left.
- **The label is the act,** never "OK" or "Submit": Save chore, Post the Bounty, Mark Missed.
