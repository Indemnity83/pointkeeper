# More link

`x-more-link`

A quiet link under a list or a section's description: "Show all 30", "All chores", "See the whole Ledger", "View the Board ↗". It sits 12px under what it follows.

```blade
<x-attachments>…the newest three…</x-attachments>
<x-more-link :href="route('kids.ledger', $kid)">Show all 30</x-more-link>
```

Attributes go on the link: `href`, `target`.

## Rules

- **It leads somewhere else;** an action on the page is a button.
- **↗ after the label** when it opens another site or a new tab.
