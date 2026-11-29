# Parent Admin UI

The reference for building Parent Admin pages: the rules every page follows, and the components a page is made from. It's laid out like [Flux's docs](https://fluxui.dev/docs), without the live demos. A page is built only from what's documented here; when a page needs something that isn't here, it gets an entry first.

Parent Admin is phone-first: parents use it on their phones, so every page is built for a phone's width and widened from `sm` up.

- **[Foundations](foundations.md):** color, links, buttons, drawers and modals, where adds go, spacing, states, empty lists.
- **Components:** one entry each, below. Ours live in `resources/views/components/`; one that isn't there yet is built to its entry when a page first needs it. Some entries are Flux components used as they stand, documented for how we use them.

The decisions behind these rules are in `.ai/rules/` (`views.md`, `components.md`, `dashboard.md`).

## Components

### Page

| Component                                           | What it's for                                                            |
| --------------------------------------------------- | ------------------------------------------------------------------------ |
| [`x-page`](components/page.md)                      | A page's frame: header, tabs, and the content at its distance below them |
| [`x-page-header`](components/page-header.md)        | The page's title, its line of meta, a status badge and its actions       |
| [`x-action-button`](components/action-button.md)    | A labeled button that's a square icon on a phone                         |
| [`x-history-button`](components/history-button.md) | A record's History, opening the History drawer                           |
| [`x-more-link`](components/more-link.md)            | A quiet link under a list or a section's description                     |
| [`x-count`](components/count.md)                    | A count after a tab's label                                              |
| [`x-avatar`](components/avatar.md)                  | A parent's or kid's photo or initials beside their name                  |

### Layout

| Component                                            | What it's for                                                                                                                     |
| ---------------------------------------------------- | --------------------------------------------------------------------------------------------------------------------------------- |
| [`x-sections`](components/sections.md)               | Details in two-column sections, with `x-section`, `x-fields` and `x-fields.actions`                                               |
| [`x-fields`](components/fields.md)                   | A form's fields on a six-column grid, and its actions under them                                                                  |
| [`x-list`](components/list.md)                       | The stacked list: rows that each open something                                                                                   |
| [`x-attachments`](components/attachments.md)         | The bordered list: a short list with one action a row, and its drag handle                                                        |
| [`x-drag-handle`](components/drag-handle.md)         | A row's drag handle in a sortable list or table, with Alt+↑ / Alt+↓ from the keyboard                                             |
| [`x-section-band`](components/section-band.md)       | A section's name on a gray band, with its small plus buttons                                                                      |
| [`x-group`](components/group.md)                     | A block of a one-page record in a bordered group, headed by its band                                                              |
| [`x-activity`](components/activity.md)               | A record's Activity feed: its entries and the message row at its foot                                                             |
| [`x-row-link`](components/row-link.md)               | A row's title stretched over the row, its chevron, and a table's linked row                                                       |
| [`x-toolbar`](components/toolbar.md)                 | Filter, chips, search, a view switch and the list's add, above a table or list, or in a bordered group's band (`x-toolbar.group`) |
| [`x-status-dot`](components/status-dot.md)           | A state in a list or table: a dot beside its word                                                                                 |
| [`x-status-badge`](components/status-badge.md)       | A state in a page header, or a tag                                                                                                |
| [`x-empty-state`](components/empty-state.md)         | What a list shows when there's nothing in it                                                                                      |
| [`x-money`](components/money.md)                     | An amount from integer cents                                                                                                      |
| [`x-points`](components/points.md)                   | A signed Points figure, orange below zero                                                                                         |
| [`x-details`](components/details.md)                 | A description list: label and value, an action at a row's end                                                                     |
| [`x-stats`](components/stats.md)                     | Stat tiles in a grid                                                                                                              |
| [`x-meter`](components/meter.md)                     | A share as a labeled bar                                                                                                          |
| [`x-section-heading`](components/section-heading.md) | A heading and description over a chart, table or list                                                                             |
| [`x-series-card`](components/series-card.md)         | A set worked through piece by piece, as a card: its poster, summary, size and progress                                            |

### Windows

| Component                                        | What it's for                                             |
| ------------------------------------------------ | --------------------------------------------------------- |
| [`x-drawer`](components/drawer.md)               | A record's panel from the right, with its form and footer |
| [`x-danger-button`](components/danger-button.md) | A destructive act at the bottom left of a drawer          |
| [`x-confirm-modal`](components/confirm-modal.md) | A decision about what's on screen                         |
| [`x-email-preview`](components/email-preview.md) | An email as the recipient saw it, scaled to fit           |

### Flux, as we use it

| Component                                 | What it's for                                                  |
| ----------------------------------------- | -------------------------------------------------------------- |
| [`flux:button`](components/button.md)     | Buttons, and which one may be the accent or red                |
| [`flux:link`](components/link.md)         | Text links, always neutral                                     |
| [`flux:timeline`](components/timeline.md) | A history, oldest first: a kid's timeline, an email's delivery |

A component a page needs that isn't here gets its entry first.
