<?php

namespace App\Support;

/**
 * A muted line of facts under a title (a list row's meta, a page header's
 * meta, a timeline entry's detail): the parts that are there, split by
 * dots. A part that is null, empty or false is left out.
 */
final class MetaLine
{
    /**
     * @param  array<int, mixed>  $parts
     */
    public static function join(array $parts): string
    {
        return implode(' · ', array_filter($parts, fn (mixed $part): bool => ! in_array($part, [null, '', false], true)));
    }
}
