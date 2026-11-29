# Foundations

The rules every Parent Admin page follows. Each one says what to do; the decision behind it is in `.ai/rules/`.

## Color

- **Indigo is the accent, and it's scarce.** It's for the last step of a drawer or modal (Save chore, Post the Bounty, Record Cash-out). Nothing else on a page is indigo: not a header button, not a section's Save, not a link. Grays are slate.
- **The gray is slate, written as zinc.** `app.css` maps Flux's zinc scale onto slate, so views use `zinc-*` utilities like Flux does, and they render slate.
- **Red is for danger, and for Missed.** As an act, red is a destructive one (Remove, Archive, Delete). As a state, red means only Missed, and a Missed Penalty.
- **State colors come from one place.** A status, as a badge or a dot, takes its color from `App\View\Components\StatusBadge`; a page never picks one. The vocabulary:

  | Color | Means | Examples |
  | --- | --- | --- |
  | Green | Good, done | Completed, Perfect Day, Taken, Connected |
  | Amber | Needs attention | Due today, No kid assigned, Expires today |
  | Orange | Gone wrong, or Points owed back | Corrected, Below zero, Not connected |
  | Blue | In progress, or a kind of thing | Open, Rotation, Each, Bounty |
  | Slate | Neutral, not yet, or closed | Day Off, Paused, Archived, Expired |
  | Red | Only Missed | Missed, Missed Penalty |

- **Text wears text colors.** A word beside a status dot is the normal text color; the dot carries the state. Amber text is only for a warning that has no dot beside it (a Bounty that expires today, a balance below zero, a chore with no kid assigned).
- **Green and red on a stat's trend** are good or bad news about a figure, not a state, so they aren't bound by the red rule.

## Links

- **Text links are neutral:** `flux:link :accent="false"`. See [`flux:link`](components/link.md).
- **A button that reads as a link** (Remove, Undo) is `flux:link as="button" :accent="false"`.

## Buttons

- **One primary (indigo) button at most, and only as the last step** of a drawer or modal. See [`flux:button`](components/button.md).
- **A section's Save is the default button,** not primary.
- **Save sits bottom right** of its form or section, with Cancel to its left when there is one. In a drawer or modal, a destructive action (Remove, Archive, Delete) sits bottom left, away from Save.

## The words for everyday acts

| Act | Control | Not |
| --- | --- | --- |
| Change something | **Edit** | Update, Change. (**Correct** is kept for a Correction, changing a Task's outcome after the fact, which is a different act.) |
| Reorder | A drag handle on the row's left (`bars-2`, "Drag to reorder"), saved on drop | ↑ ↓ buttons |
| Remove from a list | A **Remove** text link at the row's end; in a drawer, Remove bottom left | An ✕ |
| Add | "Add a …" (Add a chore, Add a kid); for a Bounty, "Post a Bounty" | "New …" |

## Drawers and modals

- **A record opens in a drawer:** anything that reads, edits or adds a record. The drawer slides in from the right, dims the page, has its ✕ outside its left edge, scrolls inside, and pins its actions to its foot. Most are `md:max-w-2xl`; an email is `md:max-w-3xl`.
- **A decision opens in a modal:** a confirmation, one choice, a prompt that does one thing, about something already on screen (`x-confirm-modal`).
- **Decide by what the window is, not how many fields it has.** Editing a Day Off's two dates is still a drawer; marking a Task Missed is a modal. A modal may open over a drawer (Archive in the chore drawer confirms in one).

## Where adding lives

Where an add goes depends on what it adds to. **The header acts on the page, the toolbar on its list, the band on a short list.**

| Page or list | The add | Example |
| --- | --- | --- |
| An index page | In the header: `x-action-button icon="plus"`, never the accent; the table has no add row | Add a chore, Add a kid, Post a Bounty |
| A list with a data toolbar | At the toolbar's end, after search: `x-action-button size="sm" icon="plus"` (in a table's band, after Actions) | Add a Day Off; + Adjustment on a kid's Ledger |
| A short list with no toolbar, a ledger | Small plus buttons on its gray section band (`x-attachments.band` as a bordered list's first row, `x-section-band` above a stacked list or a ledger): `flux:button size="xs" icon="plus"`, named for what it adds, opening the drawer empty; a menu where there's a choice. No list ends in an add row | + Kid on a chore's Rotation; + Day Off on a kid; + Parent; + Passkey |
| A short list kept newest first | Its first row | None now: a note on a kid is the last row of its Activity feed, kept oldest on top |

No page has a header Menu: an occasional act sits with what it acts on. A list's Export ends its toolbar. On a record, its Archive or Delete is its Danger Zone, a note about it is its Activity's last row, and its exports are its table's Actions.

## Rows that open something

A table or list row that opens a record is a link across the whole row: its title is the one link, stretched over the row; the row lightens on hover; a gray chevron ends it. Anything else in the row either stays out of the way (`pointer-events-none`) or sits above the link (`relative z-10`: a drag handle, an Assign one link). Such a row has no ⋮ menu, since the record it opens has its own. A row that opens nothing gets none of this.

## Data toolbars

One row above a table or list, at every width: **Filter on the left**, with a count once filters are applied and a removable chip for each (hidden on a phone), **search on the right**, then a view switch where there is one, then the list's add. The filter menu groups its filters under headings and stays open while you pick. A filter applied by default gets no chip. Sorting lives on the column headings, never in the filter. A table in a bordered group carries its toolbar in its band instead (`x-toolbar.group`): the label on the left; the applied chips, Filter, search, Actions and the add on the right. A full-width table with no band keeps the toolbar above it.

## States in lists and pages

- **In a list or table, a state is a dot beside its word.**
- **In a page header, a state is a badge** (`x-status-badge`), after the title.
- **A tag is a badge** too: Paused, Archived, Invited, Day Off.
- **A state that carries a figure is a badge, even in a list** (a Bounty's "50 pts Open"): it carries the figure, which a dot's word wouldn't. The record's own state beside it is a dot.

## Empty lists

- **A list with nothing in it yet** is one `x-empty-state` in its place: a heading ("No chores yet"), a sentence on what a row is and where it comes from, and the add as a plain plus button, even when the header or toolbar has it too. With nothing to count, filter or search, the stats and the toolbar go.
- **A list emptied by a search or filter** keeps its toolbar, and the empty state names what was searched and offers to clear it.

## Page layout

- **A page is one of two layouts:** a full-width table (a toolbar, then the table), or details (two-column sections: heading and description on the left, the content on the right). A record with no tabs (a kid, a chore, a Bounty) is one page instead.
- **A one-page record page groups its blocks** (`views.md`): every block of facts or rows sits in a bordered group whose top row is a gray band naming it, with the block's add or actions on the band's right: [`x-group`](components/group.md) for facts, `x-attachments` with its band for a list, `x-toolbar.group` for a table. A form is boxed too, its save in the group's footer: the bottom right under a thin rule, on the card's own background, no fill (Tailwind UI's form in a card); a single field on a band saves when changed (a chore's Assignment Mode on its Kids band). Settings pages keep plain `x-sections`.
- **A record's details** are a description list: a label in the left third and its value, with an optional Edit at the row's end (`x-details`, `inset` in a group).
- **Spacing below the header** is the page frame's (`x-page`): content 24px under it on a phone, and from `sm` up 32px under the header, or 52px under tabs.
- **On a phone,** a table drops the columns it has no room for; where a wide row spreads one thing over several columns, the phone gets one stacked column for it instead.
- **Stat tiles** sit in a grid, never a carousel, so every figure stays visible on a phone.
