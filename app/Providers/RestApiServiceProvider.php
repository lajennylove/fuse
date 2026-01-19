<?php

namespace App\Providers;

use Mantle\Support\Service_Provider;

/**
 * REST API service provider.
 *
 * Handles REST API registration, filters, and controllers.
 */
class RestApiServiceProvider extends Service_Provider
{
    /**
     * Register services.
     * Method to register the services.
     *
     * @return void
     */
    public function register(): void
    {
        // Register REST API controllers will be done in boot() after WordPress is loaded
    }

    /**
     * Bootstrap services.
     * Method to bootstrap register the services.
     *
     * @return void
     */
    public function boot(): void
    {
        // Register ReadOnlyController filter early, before WordPress creates default controllers
        $this->registerReadOnlyControllers();

        $this->registerResponseFilters();
        $this->registerQueryFilters();
        $this->registerSwaggerFilters();
        $this->registerAdditionalFilters();
        $this->registerRestControllers();
    }

    /**
     * Register REST API controllers.
     * Registers read-only controllers for custom post types.
     *
     * @return void
     */
    protected function registerRestControllers(): void
    {
        add_action('rest_api_init', function (): void {
            // Register custom landing page route by slug/ID
            register_rest_route('fuse', '/landing-pages/(?P<param>[a-zA-Z0-9_-]+)', [
                'methods' => 'GET',
                'callback' => [$this, 'getLandingPageByParam'],
                'permission_callback' => '__return_true',
            ]);

            // Add location parameter support to collection params
            $this->addLocationParamsToCollections();

            // Add location query filtering
            $this->addLocationQueryFilters();
        });
    }

    /**
     * Register ReadOnlyController instances for custom post types.
     * Uses the rest_controller_class filter to override default controllers with ReadOnlyController.
     *
     * @return void
     */
    protected function registerReadOnlyControllers(): void
    {
        // Filter to use ReadOnlyController for post types using 'fuse' namespace
        add_filter('rest_controller_class', function ($class, $postType) {
            $postTypeObj = get_post_type_object($postType);
            if ($postTypeObj && isset($postTypeObj->rest_namespace) && $postTypeObj->rest_namespace === 'fuse') {
                return \App\Controllers\Rest\ReadOnlyController::class;
            }
            return $class;
        }, 10, 2);
    }

    /**
     * Get landing page by parameter (slug or ID).
     * Retrieves a landing page by slug or ID from REST API request.
     *
     * @param \WP_REST_Request $request Request object containing the parameter
     * @return array<WP_REST_Response> Array containing landing page response
     */
    public function getLandingPageByParam(\WP_REST_Request $request): array
    {
        $param = $request['param'];
        $post = null;

        // Check if numeric (ID)
        if (is_numeric($param)) {
            $post = get_post((int) $param);
            if (!$post || $post->post_type !== 'landing-page') {
                return [];
            }
        } else {
            // It's a slug - use get_page_by_path
            $slug = sanitize_title($param);
            $post = get_page_by_path($slug, OBJECT, 'landing-page');
            if (!$post) {
                return [];
            }
        }

        // Use WP_REST_Posts_Controller to trigger filters
        $controller = new \WP_REST_Posts_Controller('landing-page');
        $response = $controller->prepare_item_for_response($post, $request);

        return [$response];
    }

    /**
     * Add location parameters to REST API collection params.
     * Adds locations and locations_exclude parameters to collection endpoints.
     *
     * @return void
     */
    protected function addLocationParamsToCollections(): void
    {
        $postTypes = ['banner', 'block', 'page', 'promotion', 'contest', 'poker_tournament', 'bonus'];

        foreach ($postTypes as $postType) {
            add_filter("rest_{$postType}_collection_params", function (array $params): array {
                $params['locations'] = [
                    'description' => 'Limit result set to posts assigned specific location terms.',
                    'type' => 'array',
                    'items' => [
                        'oneOf' => [
                            ['type' => 'string'],
                            ['type' => 'integer'],
                        ],
                    ],
                    'default' => [],
                    'sanitize_callback' => function ($param) {
                        return is_array($param) ? array_map('sanitize_text_field', $param) : sanitize_text_field($param);
                    },
                    'validate_callback' => '__return_true',
                ];

                $params['locations_exclude'] = [
                    'description' => 'Exclude posts with specific location terms.',
                    'type' => 'array',
                    'items' => [
                        'oneOf' => [
                            ['type' => 'string'],
                            ['type' => 'integer'],
                        ],
                    ],
                    'default' => [],
                    'sanitize_callback' => function ($param) {
                        return is_array($param) ? array_map('sanitize_text_field', $param) : sanitize_text_field($param);
                    },
                    'validate_callback' => '__return_true',
                ];

                return $params;
            });
        }
    }

    /**
     * Add location query filters to REST API queries.
     * Filters REST API queries based on location taxonomy parameters.
     *
     * @return void
     */
    protected function addLocationQueryFilters(): void
    {
        $postTypes = ['banner', 'block', 'page', 'promotion', 'contest', 'poker_tournament', 'bonus'];

        foreach ($postTypes as $postType) {
            add_filter("rest_{$postType}_query", function (array $args, \WP_REST_Request $request): array {
                $locations = $request->get_param('locations');
                $locationsExclude = $request->get_param('locations_exclude');

                // Handle locations include
                if (!empty($locations)) {
                    $taxQueries = [];
                    $locations = is_array($locations) ? $locations : [$locations];

                    foreach ($locations as $location) {
                        $taxQueries[] = [
                            'taxonomy' => 'location',
                            'field' => is_numeric($location) ? 'term_id' : 'slug',
                            'terms' => is_numeric($location) ? (int) $location : sanitize_title($location),
                        ];
                    }

                    if (count($taxQueries) > 1) {
                        $taxQueries['relation'] = 'OR';
                    }

                    $args['tax_query'] = $taxQueries;
                }

                // Handle locations exclude
                if (!empty($locationsExclude)) {
                    $excludeQueries = [];
                    $locationsExclude = is_array($locationsExclude) ? $locationsExclude : [$locationsExclude];

                    foreach ($locationsExclude as $location) {
                        $excludeQueries[] = [
                            'taxonomy' => 'location',
                            'field' => is_numeric($location) ? 'term_id' : 'slug',
                            'terms' => is_numeric($location) ? (int) $location : sanitize_title($location),
                            'operator' => 'NOT IN',
                        ];
                    }

                    // Merge with existing tax_query if present
                    if (isset($args['tax_query'])) {
                        $args['tax_query'][] = $excludeQueries;
                        $args['tax_query']['relation'] = 'AND';
                    } else {
                        $args['tax_query'] = $excludeQueries;
                    }
                }

                return $args;
            }, 10, 2);
        }
    }

    /**
     * Register REST API response filters.
     * Applies custom response formatting to all custom post types.
     *
     * @return void
     */
    protected function registerResponseFilters(): void
    {
        $restResponseService = $this->app->make(\App\Services\RestResponseService::class);

        // List of post types to apply content filter
        $contentFilters = [
            'rest_prepare_block',
            'rest_prepare_banner',
            'rest_prepare_bonus',
            'rest_prepare_contest',
            'rest_prepare_marchmania',
            'rest_prepare_landing-page',
            'rest_prepare_product',
            'rest_prepare_loyalty',
            'rest_prepare_poker_tournament',
            'rest_prepare_buspoker',
            'rest_prepare_affiliate-info',
            'rest_prepare_tournament',
            'rest_prepare_jackpot',
            'rest_prepare_user-bonus',
            'rest_prepare_promotion',
        ];

        foreach ($contentFilters as $filterName) {
            add_filter($filterName, [$restResponseService, 'filterContent'], 0, 3);
        }

        // Special filter for homepage sections
        add_filter('rest_prepare_homepage-section', [$this, 'filterHomepageSection'], 0, 3);

        // Filter for pages
        add_filter('rest_prepare_page', [$restResponseService, 'filterPages'], 0, 3);

        // Filter for location taxonomy
        add_filter('rest_prepare_location', [$restResponseService, 'filterLocations'], 0, 3);
    }

    /**
     * Register REST API query parameter filters.
     * Modifies query parameters for REST API requests.
     *
     * @return void
     */
    protected function registerQueryFilters(): void
    {
        // Modify query parameters for all custom post types
        $restQueryFilters = [
            'rest_banner_query',
            'rest_block_query',
            'rest_location_query',
            'rest_bonus_query',
            'rest_contest_query',
            'rest_loyalty_query',
            'rest_landing-page_query',
            'rest_product_query',
            'rest_poker_tournament_query',
            'rest_buspoker_query',
            'rest_affiliate-info_query',
            'rest_tournaments_query',
            'rest_jackpot_query',
            'rest_user-bonus_query',
            'rest_promotion_query',
        ];

        foreach ($restQueryFilters as $filterName) {
            add_filter($filterName, [$this, 'prepareRestParams'], 10, 1);
        }

        // Special handling for location taxonomy
        add_filter('rest_location_query', function (array $args, \WP_REST_Request $request): array {
            $args['hide_empty'] = false; // Show all terms, even if 0 posts
            return $args;
        }, 10, 2);

        // Modify page query to use 'name' instead of 's' for search
        add_filter('rest_page_query', [$this, 'preparePageRestParams'], 10, 1);
    }

    /**
     * Register Swagger documentation filters.
     * Modifies REST API endpoints to be read-only and limits allowed parameters.
     *
     * @return void
     */
    protected function registerSwaggerFilters(): void
    {
        add_filter('rest_endpoints', function (array $endpoints): array {
            foreach ($endpoints as $route => &$handlers) {
                // Only modify routes in our namespace
                if (strpos($route, '/fuse/') !== false) {
                    foreach ($handlers as $key => &$handler) {
                        if (isset($handler['methods'])) {
                            // Keep only GET (READABLE)
                            if ($handler['methods'] !== \WP_REST_Server::READABLE) {
                                unset($handlers[$key]);
                            } else {
                                // Remove unwanted args, keep only allowed ones
                                $allowedArgs = ['slug', 'search', 'locations', 'locations_exclude', 'per_page', 'page'];
                                if (isset($handler['args']) && is_array($handler['args'])) {
                                    foreach ($handler['args'] as $argKey => $argValue) {
                                        if (!in_array($argKey, $allowedArgs, true)) {
                                            unset($handler['args'][$argKey]);
                                        }
                                    }
                                }
                            }
                        }
                    }
                }
            }
            return $endpoints;
        }, 10, 1);
    }

    /**
     * Register additional WordPress filters.
     * Handles various WordPress filter modifications.
     *
     * @return void
     */
    protected function registerAdditionalFilters(): void
    {
        // Change default REST path prefix
        add_filter('rest_url_prefix', fn (): string => 'api');

        // Change media upload directory
        add_filter('pre_option_upload_path', fn (): string => ABSPATH . '/media');
        add_filter('pre_option_upload_url_path', fn (): string => site_url('/media'));

        // Remove WordPress auto P tags
        remove_filter('the_content', 'wpautop');
        remove_filter('the_excerpt', 'wpautop');

        // Add SVG support
        add_filter('upload_mimes', function (array $mimes): array {
            $mimes['svg'] = 'image/svg+xml';
            return $mimes;
        });

        // Trim ACF field values
        add_filter('acf/update_value', function ($value, $postId, array $field) {
            // postId can be int for posts or string 'option' for options pages
            return is_string($value) ? trim($value) : $value;
        }, 10, 3);

        // Format ACF number fields properly
        add_filter('acf/format_value/type=number', function ($value, $postId, array $field) {
            if (empty($value)) {
                return $value;
            }
            $int = (int) $value;
            $float = (float) $value;
            return $int == $float ? $int : $float;
        }, 20, 3);

        // Set Simple History log retention
        add_filter('simple_history/db_purge_days_interval', fn (): int => 14);
    }

    /**
     * Prepare REST API query parameters.
     * Sets default posts_per_page and handles taxonomy queries.
     *
     * @param array<string, mixed> $params Query parameters to modify
     * @return array<string, mixed> Modified query parameters
     */
    public function prepareRestParams(array $params): array
    {
        $params['posts_per_page'] = 500;

        if (isset($params['taxonomy'])) {
            $params['number'] = 500;
        }

        return $params;
    }

    /**
     * Prepare page REST API query parameters.
     * Maps 's' parameter to 'name' for page queries.
     *
     * @param array<string, mixed> $params Query parameters to modify
     * @return array<string, mixed> Modified query parameters
     */
    public function preparePageRestParams(array $params): array
    {
        if (isset($params['s'])) {
            $params['name'] = $params['s'];
        }

        return $params;
    }

    /**
     * Filter homepage section REST API response.
     * Returns minimal, structured data for homepage sections.
     *
     * @param \WP_REST_Response|\WP_Error $data Response data from WordPress REST API
     * @param \WP_Post $post Post object for the homepage section
     * @param \WP_REST_Request $request Request object
     * @return array<string, mixed>|\WP_Error Filtered response data
     */
    public function filterHomepageSection($data, \WP_Post $post, \WP_REST_Request $request)
    {
        if (is_wp_error($data)) {
            return $data;
        }

        $dataFiltered = [];
        $dataFiltered['id'] = $data->data['id'];
        $dataFiltered['title'] = $data->data['title']['rendered'];
        $dataFiltered['slug'] = $data->data['slug'];
        $dataFiltered['created'] = $data->data['date'];
        $dataFiltered['modified'] = $data->data['modified'];

        // Locker room row 1
        $dataFiltered['data']['lockerroom_row_1'] = [
            'lr_title' => get_field('lr_title'),
            'lr_content' => get_field('lr_content'),
            'image_dp' => get_field('image_dp'),
        ];

        // Locker room row 2
        $dataFiltered['data']['lockerroom_row_2'] = [
            'title' => get_field('display_title'),
            'content' => get_field('content'),
            'button_title' => get_field('button_title'),
            'button_link' => get_field('button_link'),
        ];

        // Locker room row 3 (leagues)
        $dataFiltered['data']['lockerroom_row_3'] = get_field('leagues');

        // Locker room row 4 (betus news)
        $dataFiltered['data']['lockerroom_row_4'] = get_field('betus_news');

        // Bet online
        $dataFiltered['data']['bet_online'] = get_field('bet_online');

        // Sportsbook reviews
        $dataFiltered['data']['sb_reviews'] = [
            'rating_image' => get_field('rating'),
            'rating_text' => get_field('rating_text'),
            'reviews' => get_field('reviews'),
            'cta_title' => get_field('cta_title'),
            'cta_link' => get_field('cta_link'),
        ];

        // Nullable type fix for image fields
        $nullableFields = ['image', 'image_medium', 'image_mobile', 'image_header', 'image_small', 'image_large'];

        foreach ($nullableFields as $key) {
            if (isset($dataFiltered['data'][$key]) && $dataFiltered['data'][$key] === false) {
                $dataFiltered['data'][$key] = null;
            }
        }

        return $dataFiltered;
    }
}