{{--
    The confirm contract for anything that moves money or cannot be undone:
    the heading says what will happen with the verb and the specifics, the
    optional callout says what will NOT happen (only when the controls do not
    already say it), the body holds inputs, the `result` slot shows the
    arithmetic before it happens, and the confirm button repeats the verb -
    never "OK". Open and close it with Flux::modal($name) as usual.

    The result line and the buttons are a footer pinned to the bottom. A
    modal whose body changes shape as the user picks between branches passes
    `height` (a Tailwind height class) so the window keeps one size and the
    body scrolls if it must, instead of the modal jumping as inputs appear.
    `confirm-disabled` keeps the footer in place for a branch that cannot be
    taken yet; the body says why. `width` (a max-width class) widens it for
    a body that needs the room, such as a message with its preview.
--}}
@props ([
    'name',
    'heading',
    'confirm',
    'action',
    'variant' => 'primary',
    'cancel' => null,
    'callout' => null,
    'calloutVariant' => 'warning',
    'calloutIcon' => 'exclamation-triangle',
    'height' => null,
    'confirmDisabled' => false,
    'width' => 'max-w-md',
])

<flux:modal
    :name="$name"
    {{ $attributes->class(['w-full', $width, $height ? $height.' max-h-[calc(100dvh-2rem)]' : '']) }}
>
    <form
        wire:submit="{{ $action }}"
        class="flex h-full flex-col gap-6"
    >
        <div class="min-h-0 flex-1 space-y-6 overflow-y-auto">
            <flux:heading size="lg">{{ $heading }}</flux:heading>

            @if ($callout)
                <flux:callout
                    :variant="$calloutVariant"
                    :icon="$calloutIcon"
                    data-test="confirm-callout"
                >
                    <flux:callout.text>{{ $callout }}</flux:callout.text>
                </flux:callout>
            @endif

            @if (trim($slot))
                <div class="space-y-4">{{ $slot }}</div>
            @endif
        </div>

        <div
            class="mt-auto space-y-4"
            data-test="confirm-footer"
        >
            @isset ($result)
                <div
                    class="flex items-center justify-between gap-4 border-t border-zinc-200 pt-4 text-sm dark:border-zinc-700"
                    data-test="confirm-result"
                >
                    {{ $result }}
                </div>
            @endisset

            <div class="flex justify-end gap-2">
                <flux:modal.close>
                    <flux:button
                        type="button"
                        variant="ghost"
                        >{{ $cancel ?? __('Cancel') }}</flux:button
                    >
                </flux:modal.close>
                <flux:button
                    type="submit"
                    :variant="$variant"
                    :disabled="$confirmDisabled"
                    data-test="confirm-button"
                >
                    {{ $confirm }}
                </flux:button>
            </div>
        </div>
    </form>
</flux:modal>
