<?php

// Fake values: these fixtures only exercise the loading mechanism.
return [
    'item' => 'sample_item',
    'effective_from' => '2026-01-01',
    'effective_to' => '2026-12-31',
    'sources' => [[
        'title' => 'Fixture source A',
        'url' => 'https://example.invalid/a',
        'sha256' => 'aaaa',
    ]],
    'values' => ['rate_bp' => 1000],
];
