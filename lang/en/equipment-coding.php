<?php

return [
    'type' => 'Equipment type',
    'unit' => 'Unit',
    'code' => 'Equipment code',
    'unit_hint' => 'Only units with a two-digit code are shown.',
    'manual_hint' => 'Eight characters: factory code, equipment type, unit code, and equipment number.',
    'suggested_hint' => 'You can edit the suggestion. To change the prefix, change the type or unit. The last two digits must be between 01 and 90.',
    'invalid_unit' => 'Choose a valid equipment type and a coded unit from this factory.',
    'format' => 'Use an eight-character equipment code ending in a number from 01 to 90, such as 01BM0301.',
    'prefix' => 'The code prefix must match the selected factory, equipment type, and unit.',
    'taken' => 'This equipment code is already in use.',
    'exhausted' => 'All 90 numbers for this factory, type, and unit are in use.',
];
