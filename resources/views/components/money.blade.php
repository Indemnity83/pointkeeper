{{--
    An amount of money from integer cents (docs/ui/components/money.md),
    formatted by App\Support\Money in tabular figures. A negative amount
    keeps its minus sign in the text color; red is kept for Missed.
--}}
@props (['amount'])

<span {{ $attributes->class('tabular-nums') }}>{{ \App\Support\Money::format($amount) }}</span>
