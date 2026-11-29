# Section heading

`x-section-heading`

A heading, with a description under it, over a block that isn't a two-column section: a chart, a table, a list on the Parent Admin home. Inside the details layout, [`x-section`](sections.md) draws its own.

```blade
<x-section-heading heading="Points earned, last six weeks" description="Points from Completed Tasks and Bonuses each week, less Missed Penalties." />
<flux:chart class="mt-6" …>…</flux:chart>
```

| Prop | Description |
| --- | --- |
| `heading` | The heading. Required. |
| `description` | A line under it: what the block shows, and what to look for. |
