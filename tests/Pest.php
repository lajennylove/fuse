<?php

use Tests\TestCase;
use Pest\Plugin;

/**
 * Pest configuration for FUSE Mantle plugin tests.
 *
 * Sets up the testing environment and base test case.
 */

// Bootstrap WordPress if not already loaded
if (!function_exists('add_action')) {
    // We're in a WordPress installation, so load WordPress
    if (file_exists(__DIR__ . '/../../../../wp-load.php')) {
        require_once __DIR__ . '/../../../../wp-load.php';
    } elseif (file_exists(__DIR__ . '/../../../../../../wp-load.php')) {
        require_once __DIR__ . '/../../../../../../wp-load.php';
    }
}

uses(TestCase::class)->in('Unit');