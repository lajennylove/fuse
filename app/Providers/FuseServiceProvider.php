<?php

namespace App\Providers;

use Mantle\Support\Service_Provider;

/**
 * Main service provider for FUSE Mantle plugin.
 *
 * Registers core services and bootstraps the plugin functionality.
 */
class FuseServiceProvider extends Service_Provider
{
    /**
     * Register services.
     * Bind services to the container.
     *
     * @return void
     */
    public function register(): void
    {
        // Register services here
        $this->app->singleton(\App\Services\CapabilityService::class);
        $this->app->singleton(\App\Services\UserRoleService::class);
        $this->app->singleton(\App\Services\RestResponseService::class);

        // Register console commands
        $this->add_command(\App\Commands\ImportLandingPageCommand::class);

        // Load Poet configuration
        $poetConfigPath = FUSE_PLUGIN_DIR . 'config/poet.php';
        if (file_exists($poetConfigPath)) {
            $poetConfig = require $poetConfigPath;
            // Store config in app container if config system exists
            if (method_exists($this->app, 'config')) {
                $this->app->config->set('poet', $poetConfig);
            } else {
                // Fallback: store in container
                $this->app->bind('poet.config', fn() => $poetConfig);
            }
        }

        // Initialize ACF Composer
        $this->initializeAcfComposer();

        // Register post types - call directly in register to ensure it happens early
        $this->registerPostTypes();
    }

    /**
     * Initialize ACF field groups registration.
     * Manually register field groups by instantiating field classes.
     * We use FieldsBuilder directly instead of ACF Composer's auto-discovery.
     *
     * @return void
     */
    protected function initializeAcfComposer(): void
    {
        if (!function_exists('acf_add_local_field_group')) {
            return;
        }

        // Register ACF field groups on acf/init hook
        add_action('acf/init', function (): void {
            $fieldsPath = FUSE_PLUGIN_DIR . 'app/Fields';
            if (!is_dir($fieldsPath)) {
                return;
            }

            $files = glob($fieldsPath . '/*.php');
            foreach ($files as $file) {
                $className = 'App\\Fields\\' . basename($file, '.php');
                if (!class_exists($className)) {
                    continue;
                }

                try {
                    // Skip UserRole - it's an Options page, handled separately
                    if ($className === 'App\\Fields\\UserRole') {
                        $this->registerUserRoleOptions();
                        continue;
                    }

                    // Instantiate standalone field class
                    $instance = new $className();

                    if (method_exists($instance, 'fields')) {
                        $fields = $instance->fields();
                        if (!empty($fields) && is_array($fields)) {
                            // FieldsBuilder returns array with 'key' and other ACF config
                            if (isset($fields['key']) || isset($fields['fields'])) {
                                acf_add_local_field_group($fields);
                            }
                        }
                    }
                } catch (\Exception $e) {
                    // Log error but continue
                    error_log('ACF Field registration error for ' . $className . ': ' . $e->getMessage());
                    continue;
                }
            }
        }, 5);
    }

    /**
     * Register UserRole options page manually.
     * Registers the ACF options page and field group for user role management.
     *
     * @return void
     */
    protected function registerUserRoleOptions(): void
    {
        if (!function_exists('acf_add_options_page')) {
            return;
        }

        // Register options page
        acf_add_options_page([
            'page_title' => 'User Role',
            'menu_title' => 'User Role',
            'menu_slug' => 'user-role',
            'capability' => 'manage_sites',
            'icon_url' => 'dashicons-admin-generic',
        ]);

        // Register fields for options page
        $userRoleFields = new \App\Fields\UserRole();
        if (method_exists($userRoleFields, 'fields')) {
            $fields = $userRoleFields->fields();
            if (!empty($fields) && is_array($fields) && isset($fields['key'])) {
                acf_add_local_field_group($fields);
            }
        }
    }

    /**
     * Register post types using Extended CPTs.
     * Registers post types and taxonomies from Poet configuration.
     *
     * @return void
     */
    protected function registerPostTypes(): void
    {
        $poetConfigPath = FUSE_PLUGIN_DIR . 'config/poet.php';
        if (!file_exists($poetConfigPath)) {
            return;
        }

        $config = require $poetConfigPath;

        // Register post types on init hook with early priority
        // Use priority 0 to ensure registration happens early
        add_action('init', function () use ($config): void {
            if (!function_exists('register_extended_post_type')) {
                return;
            }

            // Register post types
            if (isset($config['post']) && is_array($config['post'])) {
                foreach ($config['post'] as $postType => $postConfig) {
                    if (is_array($postConfig)) {
                        // Extract labels if provided
                        $labels = $postConfig['labels'] ?? [];
                        unset($postConfig['labels']);

                        // Register the post type
                        register_extended_post_type($postType, $postConfig, $labels);
                    }
                }
            }

            // Register taxonomies
            if (isset($config['taxonomy']) && is_array($config['taxonomy'])) {
                foreach ($config['taxonomy'] as $taxonomy => $taxConfig) {
                    if (is_array($taxConfig)) {
                        $links = $taxConfig['links'] ?? [];
                        unset($taxConfig['links']);

                        register_extended_taxonomy($taxonomy, $links, $taxConfig);
                    }
                }
            }
        }, 0);
    }

    /**
     * Bootstrap services.
     * Register hooks, filters, and actions.
     *
     * @return void
     */
    public function boot(): void
    {
        // Boot user role service
        $this->app->make(\App\Services\UserRoleService::class)->boot();

        // Apply dynamic capabilities to post types registered by Poet
        $this->applyPostTypeCapabilities();
    }

    /**
     * Apply dynamic capabilities to post types.
     * Uses the register_post_type_args filter to modify post type registration
     * and apply capability restrictions based on user roles.
     *
     * @return void
     */
    protected function applyPostTypeCapabilities(): void
    {
        // Map of post type slugs to their capability type arrays
        $capabilityMap = [
            'banner' => ['banner', 'banners'],
            'block' => ['block', 'blocks'],
            'bonus' => ['bonus', 'bonuses'],
            'contest' => ['contest', 'contests'],
            'homepage-section' => ['homepage-section', 'homepage-sections'],
            'landing-page' => ['landing-page', 'landing-pages'],
            'loyalty' => ['loyalty', 'loyalties'],
            'marchmania' => ['marchmania', 'marchmanias'],
            'product' => ['product', 'products'],
            'poker_tournament' => ['poker_tournament', 'poker_tournaments'],
            'buspoker' => ['buspoker', 'buspokers'],
            'affiliate-info' => ['affiliate-info', 'affiliate-infos'],
            'tournament' => ['tournament', 'tournaments'],
            'jackpot' => ['jackpot', 'jackpots'],
            'user-bonus' => ['user-bonus', 'user-bonuses'],
            'promotion' => ['promotion', 'promotions'],
        ];

        add_filter('register_post_type_args', function (array $args, string $postType) use ($capabilityMap): array {
            // Only apply to our custom post types
            if (!isset($capabilityMap[$postType])) {
                return $args;
            }

            $capabilityService = $this->app->make(\App\Services\CapabilityService::class);
            $caps = $capabilityService->getCptCapabilities($capabilityMap[$postType]);

            // Apply capabilities if required
            if ($caps['capability_type'] !== null) {
                $args['capability_type'] = $caps['capability_type'];
                $args['map_meta_cap'] = $caps['map_meta_cap'];
            }

            return $args;
        }, 10, 2);
    }
}