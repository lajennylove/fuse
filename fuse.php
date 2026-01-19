<?php

/*
 * Plugin Name: FUSE API
 * Plugin URI: https://pacificdev.com
 * Description: Modern Mantle-based implementation of the FUSE API plugin for WordPress headless CMS.
 * Version: 2.0.0
 * Author: PacificDev
 * Author URI: https://pacificdev.com/
 * Requires at least: 6.0
 * Requires PHP: 8.1
 * Text Domain: fuse
 * Domain Path: /languages
 */

// Exit if accessed directly
if (! defined('ABSPATH')) {
    exit;
}

// Define plugin constants
define('FUSE_VERSION', '2.0.0');
define('FUSE_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('FUSE_PLUGIN_URL', plugin_dir_url(__FILE__));
define('FUSE_PLUGIN_FILE', __FILE__);

// Load Composer autoloader
if (file_exists(__DIR__ . '/vendor/autoload.php')) {
    require_once __DIR__ . '/vendor/autoload.php';
}

// Bootstrap Mantle application
if (class_exists('Mantle\Application\Application')) {
    $app = new Mantle\Application\Application(__DIR__);
    
    // Register service providers
    $app->register([
        App\Providers\FuseServiceProvider::class,
        App\Providers\RestApiServiceProvider::class,
        App\Providers\AdminServiceProvider::class,
    ]);
    
    // Boot the application
    $app->boot();
}