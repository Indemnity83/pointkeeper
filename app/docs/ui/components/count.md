# Count

`x-count`

A count chip after a tab's label: how many Tasks, Bounties or Days Off are there before the tab is opened.

```blade
<flux:tab
    …
    :selected="$tab === 'today'"
    >Today <x-count :value="$done.'/'.$total"
/></flux:tab>
<flux:tab
    …
    :selected="$tab === 'bounties'"
    >Bounties <x-count :value="$bounties->count()"
/></flux:tab>
```

## Reference

| Prop    | Description                                                    |
| ------- | -------------------------------------------------------------- |
| `value` | What it shows: a number, or a figure such as `4/6`. Required.  |

A `class` passed to it joins its own.

## Rules

- **Always slate:** a count is information, not a state.
