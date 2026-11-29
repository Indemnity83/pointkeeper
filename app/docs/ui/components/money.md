# Money

`x-money`

An amount of money from integer cents, formatted by `App\Support\Money`, in tabular figures so a column lines up on the decimal. Pointkeeper tracks Points, not cash; money shows only where Points meet dollars, at a Cash-out and the Conversion Rate.

```blade
<flux:table.cell align="end">
    <x-money :amount="$cashOut->amount"
/></flux:table.cell>
```

## Reference

| Prop     | Description                                                                                                                  |
| -------- | ---------------------------------------------------------------------------------------------------------------------------- |
| `amount` | Cents, an integer. Required. A negative amount keeps its minus sign in the text color; red is kept for Missed.               |

## Rules

- **Money is integer cents everywhere;** a view never formats it with `number_format`. Where a string is needed (a stat's value, a heading's text) use `Money::format()`.
