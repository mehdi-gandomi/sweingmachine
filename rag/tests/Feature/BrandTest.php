<?php

use App\Services\Brand;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('sewing brand stays its own with shared token mechanism', function () {
    expect(Brand::name('fa'))->toBe('راهنمای چرخ خیاطی')
        ->and(Brand::name('fa'))->not->toBe('داناگو')
        ->and(Brand::token('primary'))->toBe('#2563EB')
        ->and(Brand::cssVariables())->toContain('--brand-primary: #2563EB');
});
