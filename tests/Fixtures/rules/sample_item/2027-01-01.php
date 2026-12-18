<?php

// Fake values: these fixtures only exercise the loading mechanism.
return [
    'item' => 'sample_item',
    'effective_from' => '2027-01-01',
    'effective_to' => null,
    'sources' => [[
        'title' => 'Fixture source B',
        'url' => 'https://example.invalid/b',
        'sha256' => 'bbbb',
    ]],
    'values' => ['rate_bp' => 1100],
];
