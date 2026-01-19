<?php

/**
 * ACF Composer configuration.
 *
 * Global defaults for ACF field types.
 * These defaults apply to all fields unless overridden.
 */

return [
    'defaults' => [
        'trueFalse' => ['ui' => 1],
        'select' => ['ui' => 1],
        'postObject' => ['ui' => 1, 'return_format' => 'object'],
        'repeater' => ['layout' => 'block'],
        'group' => ['layout' => 'table'],
    ],
];