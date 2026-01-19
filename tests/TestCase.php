<?php

namespace Tests;

use Mantle\Contracts\Application;
use Mantle\Testing\Concerns\Create_Application;
use Mantle\Testing\TestCase as BaseTestCase;
use Mantle\Testing\Utils;

/**
 * Base test case for FUSE Mantle plugin tests.
 *
 * Provides application creation for all test classes.
 * Overrides tearDownAfterClass to preserve users in the database.
 */
abstract class TestCase extends BaseTestCase
{
    use Create_Application;

    /**
     * Runs the routine after all tests have been run.
     * Overrides parent to prevent deletion of users.
     *
     * @return void
     */
    public static function tearDownAfterClass(): void
    {
        // Call parent setUpBeforeClass traits cleanup
        if (!empty(static::$test_uses)) {
            static::get_test_case_traits()->each(
                function (string|object $trait): void {
                    $callback = [static::class, strtolower(class_basename($trait)) . '_tear_down_after_class'];

                    if (is_callable($callback)) {
                        call_user_func($callback);
                    }
                }
            );
        }

        // Call PHPUnit parent tearDownAfterClass
        \PHPUnit\Framework\TestCase::tearDownAfterClass();

        // Override: Don't delete users - preserve them for production use
        // The parent BaseTestCase::tearDownAfterClass() calls Utils::delete_all_data()
        // which deletes all users except ID 1. We skip that and only flush cache.
        Utils::flush_cache();

        // Restore globals (from BaseTestCase)
        if (method_exists(BaseTestCase::class, 'restore_globals_after_all_tests')) {
            BaseTestCase::restore_globals_after_all_tests();
        }
    }
}
