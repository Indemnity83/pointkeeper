# Timeline

`flux:timeline`, used as Flux ships it ([Flux docs](https://fluxui.dev/components/timeline)).

A history read top to bottom, oldest first: a kid's timeline, an email's delivery. A kid's and a chore's Activity are the same history as a dotted feed ([`x-activity`](activity.md)): its Tasks Completed and Missed, Bonuses, Corrections, Cash-outs and Days Off.

```blade
<flux:heading
    size="lg"
    class="mt-10"
    >2026</flux:heading
>
<flux:timeline class="mt-6">
    <flux:timeline.item>
        <flux:timeline.indicator>
            <flux:icon.check variant="micro"
        /></flux:timeline.indicator>
        <flux:timeline.content>
            <flux:heading>
                <flux:link
                    :href="route('chores.show', $chore)"
                    :accent="false"
                    >Unload the dishwasher</flux:link
                >
                <flux:text inline>&middot; Mar 11, 2026</flux:text>
            </flux:heading>
            <flux:text class="mt-1"
                >Rotation · 10 pts ·
                <x-status-dot :for="$task"
            /></flux:text>
        </flux:timeline.content>
    </flux:timeline.item>
</flux:timeline>
```

## Rules

- **A kid's or a record's timeline is `App\Support\Timeline`,** built in one place. A kid's is drawn by the shared timeline partial under an `x-toolbar` (Show filter, search); don't hand-build another.
- **A record's history is the History drawer,** `<livewire:history-drawer>` opened by [`x-history-button`](history-button.md): `App\Support\History`, read from the activity log a page at a time (Show earlier above it) and drawn by the same timeline partial; an entry from the log names who acted (`actor`) after its detail. With nothing yet it says "No history yet", never hides.
- **A kid's and a chore's Activity are the dotted feed,** [`x-activity`](activity.md): oldest on top like a conversation, the latest 15 with Show N earlier above them, pills in the address, and the message row at its foot.
- **Oldest first** (`byYear`) everywhere else, and on a long history a `flux:heading size="lg"` per year over its own `flux:timeline`.
- **What's still to happen sits apart from the history.** Tasks still to come and a Rotation's upcoming turns (`TimelineKind::isAhead()`, `Timeline::ahead()`) never mix into the years: they come last, soonest first, under a subtle `flux:separator` and a Still to come heading.
- **Each item is what happened, when, and one line of detail.** An item about a record links its title to it (`flux:link :accent="false"`; `as="button"` with `class="inline text-start"` for one that opens a drawer); the records its detail names are links too.
- **The indicator is an icon for the kind,** `variant="micro"`, neutral; `color="green"` once something went well (a Perfect Day), `color="amber"` when it needs something (a balance below zero, an email that didn't arrive). A state in the detail is an [`x-status-dot`](status-dot.md).
