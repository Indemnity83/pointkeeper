<?php

use Illuminate\Support\Facades\Blade;

it('renders a drag handle that starts a drag and is named for reordering', function () {
    expect(Blade::render('<x-drag-handle wire:sort:handle />'))
        ->toContain('wire:sort:handle')
        ->toContain('data-drag-handle')
        ->toContain('aria-label="'.__('Drag to reorder').'"');
});
