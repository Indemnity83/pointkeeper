# Points

`x-points`

A signed Points figure: a Ledger Entry's change or a running balance, in tabular figures so a column lines up. A figure below zero is orange (Points owed back, [Foundations](../foundations.md#color)), never red: red is kept for Missed and a Missed Penalty.

```blade
<flux:table.cell align="end">
    <x-points :amount="$entry->points" signed />
</flux:table.cell>
<flux:table.cell align="end">
    <x-points :amount="$balance" />
</flux:table.cell>
```

## Reference

| Prop     | Description                                                                                                                 |
| -------- | --------------------------------------------------------------------------------------------------------------------------- |
| `amount` | Points, an integer. Required. Below zero it is orange, with its minus sign.                                                  |
| `signed` | Shows a gain with its `+`, for a change rather than a total (a Ledger Entry). Default `false`: a balance shows no `+`.     |

## Rules

- **A negative figure is orange, whatever made it.** A Cash-out, a Missed Penalty and a balance below zero all read alike; the entry's reason says what it was.
- **The unit is "pts"** (`1 pt`, `5 pts`), as everywhere in the Parent Admin.
