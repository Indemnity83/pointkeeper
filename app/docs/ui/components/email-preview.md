# Email preview

`x-email-preview`

An email as the recipient saw it: drawn at the width it's written for (800px) and scaled down to fit, so it reads as sent rather than reflowed. Under 480px wide it isn't scaled, since a third of its size can't be read: it reflows, as it does on the recipient's phone. Used in the email drawer (`x-drawer width="wide"`), for any email the app sends a parent.

```blade
<x-email-preview
    :subject="$email->subject"
    :to="$email->to"
    >{!! $draft !!}</x-email-preview
>

{{-- A draft to several people --}}
<x-email-preview
    :subject="$subject"
    placeholder="parent_email"
    >{!! $draft !!}</x-email-preview
>

{{-- A logged email, its body served outside Livewire --}}
<x-email-preview
    :subject="$email->subject"
    :to="$email->to_email"
    :src="route('emails.show', $email)"
/>
```

## Reference

| Prop          | Description                                                                                                                                  |
| ------------- | -------------------------------------------------------------------------------------------------------------------------------------------- |
| `subject`     | The email's subject. Required.                                                                                                               |
| `to`          | Who it went to.                                                                                                                              |
| `placeholder` | Who a draft to many people goes to, named as the template names them (`parent_email`), shown as `{{ parent_email }}` where there is no `to`. |
| `src`         | A logged email's address, served on its own (links already stripped) instead of drawn into the page. Takes the slot's place.                 |

| Slot    | Description                                                                    |
| ------- | ------------------------------------------------------------------------------ |
| default | The email's HTML, drawn in a sandboxed frame, when there's no `src` (a draft). |
