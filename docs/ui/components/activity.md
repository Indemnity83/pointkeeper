# Activity

`x-activity`, `x-activity.entry`, `x-activity.title`, `x-activity.message`

A record's Activity: everything that happened to it, as a dotted feed in the right column of a one-page record (a kid, a chore). It reads oldest on top, like a conversation: the latest 15 entries with "Show N earlier" above them, and the message row at its foot, where a new note will land. Pills over it narrow it (`flux:button size="xs"`, filled when picked, kept in the address as `#[Url] activity`).

```blade
<x-activity
    :pills="['all' => __('All'), 'points' => __('Points'), 'chores' => __('Chores')]"
    :picked="$activity"
    :empty="$activityEntries === [] ? __('Nothing has happened for Mia yet.') : null"
    :earlier="$moreActivity > 0 ? $earlierActivity : 0"
    earlier:wire:click="showEarlierActivity"
    data-test="activity"
>
    @foreach ($activityEntries as $entry)
        <x-activity.entry
            :$entry
            wire:key="activity-{{ $loop->index }}-{{ $entry->kind->value }}"
        >
            <x-slot:aside>
                {{ $entry->points }} pts
            </x-slot:aside>
        </x-activity.entry>
    @endforeach

    <x-slot:message>
        <x-activity.message
            wire:click="openNote"
            data-test="write-note"
        >
            {{ __('Write a note about Mia…') }}</x-activity.message
        >
    </x-slot:message>
</x-activity>
```

## Reference

### x-activity

The section: the Activity heading with its pills, then Show N earlier, the feed (a `flux:timeline`) or the sentence saying it is empty, and the message row. Each pill sets the page's `activity` property (`data-test` `activity-{value}`, `aria-pressed` on the picked one).

| Prop      | Description                                                                                                       |
| --------- | ----------------------------------------------------------------------------------------------------------------- |
| `pills`   | The pills, value => label, All first. Required.                                                                   |
| `picked`  | The value picked. Required.                                                                                       |
| `empty`   | What to say while there are no entries ("No Points for Mia yet."); null while there are. Default null.            |
| `earlier` | How many entries Show earlier brings in; 0 hides it. Default 0.                                                   |

| Slot      | Description                                                                                                                          |
| --------- | ------------------------------------------------------------------------------------------------------------------------------------ |
| default   | The entries, `x-activity.entry` each.                                                                                                |
| `message` | The message row, `x-activity.message`, while the person may write.                                                                   |
| `feed`    | Something in the feed's place that isn't entries (a thread of its own); Show earlier, the timeline and `empty` give way to it.      |

Attributes starting `earlier:` go on Show earlier (`earlier:wire:click="showEarlierActivity"`, `data-test` `show-all-activity`); other attributes (`class`, `data-test`) go on the section.

### x-activity.entry

One entry, inside a `flux:timeline`: its [`x-status-dot`](status-dot.md) as a bare indicator, its title, and a line of detail, its state and when, with the records it names as links. The title opens what the entry is about: a record in its drawer, or its page. Its `data-test` is `activity-entry` and its `data-kind` the entry's kind.

| Prop    | Description                               |
| ------- | ----------------------------------------- |
| `entry` | An `App\Support\TimelineEntry`. Required. |

| Slot    | Description                                                                                                                                   |
| ------- | --------------------------------------------------------------------------------------------------------------------------------------------- |
| `aside` | Its right edge: the Points a Ledger Entry moved (struck through when a Correction reversed it), with Correct under a Task that can be corrected. |

Other attributes (`wire:key`) go on the item.

### x-activity.title

An entry's title, opening what it is about: a record in its drawer (`data-test` `open-entry`), or its page (`entry-link`); plain text when it opens nothing. `x-activity.entry` draws it, and so does a kid's timeline (the shared timeline partial), so a title opens the same way on both.

| Prop    | Description                               |
| ------- | ----------------------------------------- |
| `entry` | An `App\Support\TimelineEntry`. Required. |

### x-activity.message

The feed's last row: your avatar and a box reading "Write a note about …", which opens the page's compose drawer. Shown only while the person may write on the record.

| Slot    | Description                                                                         |
| ------- | ----------------------------------------------------------------------------------- |
| default | The box's words: "Write a note about Mia…", "Write a note about this chore…".       |

Other attributes (`wire:click`, `data-test`) go on the box, a button.

## Rules

- **Oldest on top,** the latest 15 (`ACTIVITY_SHOWN`) with Show N earlier above them; no year headings.
- **Pills, not a filter menu,** All first; anything else in the address is All. A kid's are All, Points and Chores; a chore's All, Completed and Missed.
- **Writing is the last row,** never a Menu item or a toolbar button. It sits under the pills where writing belongs; a pill with nothing to write under has none.
