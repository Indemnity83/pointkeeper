# Series card

`x-series-card`

A series as a card: something made of parts worked through one by one, with its poster, its title, a line or two of summary, how many parts and how big, and how many of them are done. The whole card opens the series. In Pointkeeper that might be a kid's day (done of today's Tasks) or a multi-part Bounty.

```blade
<x-series-card
    :href="route('kids.show', $kid)"
    :heading="$kid->name"
    :poster="$kid->avatar_url"
    meta="6 chores · 45 pts"
    :watched="2"
    :episodes="6"
>
    {{ $kid->todaySummary() }}
    <x-slot:badge><x-status-badge :for="$kid" /></x-slot:badge>
</x-series-card>
```

Cards sit in a grid: `grid gap-6 sm:grid-cols-2 xl:grid-cols-3`.

## Reference

| Prop | Description |
| --- | --- |
| `href` | The series' page. Required. |
| `heading` | The series' title. Required. |
| `poster` | The image's URL: the series' own, else its first part's. Without one the card shows a plain panel with an icon. |
| `meta` | One quiet line: parts · size (`MetaLine::join`). |
| `watched` | How many parts are done. Default `0`. |
| `episodes` | How many parts there are. Default `0`. |

| Slot | Description |
| --- | --- |
| default | The summary, cut to two lines. |
| `badge` | After the title: a state worth a badge, such as Day Off. |

## Rules

- **The whole card is the link:** its title stretches over it, like a row's (`x-row-link`).
- **Progress is a slate bar** ([`x-meter`](meter.md)), never the accent: "2 of 6" done.
- **The series' own poster comes first;** without one the card uses its first part's, and without that the plain panel.
