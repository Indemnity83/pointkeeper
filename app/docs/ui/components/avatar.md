# Avatar

`x-avatar`

A parent or a kid as a small picture beside their name: their photo, or their initials when they have none. It is Flux's `flux:avatar`, filled from the person.

```blade
<x-avatar :user="$kid" size="xs" circle />
```

## Reference

| Prop   | Description                                                            |
| ------ | ---------------------------------------------------------------------- |
| `user` | The person: a parent (`App\Models\User`) or a kid. Required.           |

Every other attribute (`size`, `circle`, `class`, `data-test`) goes to `flux:avatar` as it is.

## Rules

- **Beside the name, never instead of it:** the avatar is how a person is recognized at a glance, and the name still says who.
- **A query that picks columns selects `avatar_path`** as well as the name, or the photo falls back to initials.
- **A photo not yet saved** (an upload preview) is drawn with `flux:avatar` itself, since it isn't the person's saved photo.
