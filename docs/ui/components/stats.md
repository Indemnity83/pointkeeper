# Stats

`x-stats`, with `x-stat`

Stat tiles in a grid: two across on a phone, four from `sm`. Never a carousel, so every figure stays in view.

```blade
<x-stats>
    <x-stat label="Points earned" value="1,240" :trend="18" compared="vs last week" :href="…" />
    <x-stat label="Missed" value="3" detail="2 kids, this week" lower-is-better :href="…" />
</x-stats>
```

`x-stat` is the tile (label, figure, an optional `detail`, `trend` with `compared`, `points`, `lower-is-better`, `href`); its rules are in `.ai/rules/components.md` ("x-stat is the analytics stat card"). Spacing above the grid comes from what's above: `class="mt-6"`.

## Rules

- **Every figure is a way in:** a tile that is a worklist (Missed this week, Open Bounties) has an `href`.
- **A trend compares like with like,** and says with what (`compared`).
