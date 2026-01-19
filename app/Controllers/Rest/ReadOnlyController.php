<?php

namespace App\Controllers\Rest;

// Ensure WP_REST_Posts_Controller is loaded
if (!class_exists('WP_REST_Posts_Controller')) {
    require_once ABSPATH . 'wp-includes/rest-api/endpoints/class-wp-rest-posts-controller.php';
}

use WP_REST_Posts_Controller;
use WP_REST_Request;
use WP_REST_Response;
use WP_Error;

/**
 * Read-only REST API controller.
 *
 * Extends WordPress REST Posts controller to provide read-only access
 * with custom query parameter support (slug, search, locations).
 * This controller ensures all endpoints are read-only (GET only).
 */
class ReadOnlyController extends WP_REST_Posts_Controller
{
    /**
     * Register routes for the controller.
     * Registers collection and single item routes with slug query parameter support.
     *
     * @return void
     */
    public function register_routes(): void
    {
        $namespace = $this->namespace;
        $base = $this->rest_base;

        // Collection route - handles both regular collection and slug query parameter
        register_rest_route($namespace, '/' . $base, [
            [
                'methods' => \WP_REST_Server::READABLE,
                'callback' => [$this, 'get_items'],
                'permission_callback' => [$this, 'get_items_permissions_check'],
                'args' => $this->get_collection_params(),
            ],
            'schema' => [$this, 'get_public_item_schema'],
        ]);

        // Single item route by ID
        register_rest_route($namespace, '/' . $base . '/(?P<id>[\d]+)', [
            'args' => [
                'id' => [
                    'description' => __('Unique identifier for the resource.', 'fuse'),
                    'type' => 'integer',
                ],
            ],
            [
                'methods' => \WP_REST_Server::READABLE,
                'callback' => [$this, 'get_item'],
                'permission_callback' => [$this, 'get_item_permissions_check'],
                'args' => [
                    'context' => $this->get_context_param(['default' => 'view']),
                ],
            ],
            'schema' => [$this, 'get_public_item_schema'],
        ]);
    }

    /**
     * Override get_items to handle slug query parameter.
     * If slug is provided as query parameter, returns single item by slug.
     * Otherwise, proceeds with normal collection retrieval.
     *
     * @param \WP_REST_Request $request Request object containing query parameters
     * @return \WP_REST_Response|\WP_Error Response data or error
     */
    public function get_items($request)
    {
        // Check if slug is provided as query parameter
        if (!empty($request['slug'])) {
            return $this->get_item_by_slug_param($request);
        }

        // Otherwise, proceed with normal collection retrieval
        return parent::get_items($request);
    }

    /**
     * Get single item by slug from query parameter.
     * Retrieves a post by slug when slug is provided as query parameter.
     *
     * @param \WP_REST_Request $request Request object containing slug parameter
     * @return array<\WP_REST_Response> Array containing single item response
     */
    protected function get_item_by_slug_param(\WP_REST_Request $request): array
    {
        $slug = $request['slug'];

        // Get post by slug
        $posts = get_posts([
            'name' => $slug,
            'post_type' => $this->post_type,
            'post_status' => 'publish',
            'numberposts' => 1,
        ]);

        if (empty($posts)) {
            return [];
        }

        $post = $posts[0];
        $data = $this->prepare_item_for_response($post, $request);

        return [$data];
    }

    /**
     * Get collection parameters.
     * Adds custom query parameters: search, locations, locations_exclude.
     *
     * @return array<string, array<string, mixed>> Collection parameters array
     */
    public function get_collection_params(): array
    {
        $params = parent::get_collection_params();

        // Search functionality
        $params['search'] = [
            'description' => __('Limit results to those matching a string.', 'fuse'),
            'type' => 'string',
            'sanitize_callback' => 'sanitize_text_field',
        ];

        // Location exclude - limit results to items except those with specific terms
        $params['locations_exclude'] = [
            'description' => __('Limit result set to items except those with specific terms assigned in the locations taxonomy.', 'fuse'),
            'type' => 'string',
            'sanitize_callback' => 'sanitize_text_field',
        ];

        // Locations - limit results to items with specific terms
        $params['locations'] = [
            'description' => __('Limit result set to items with specific terms assigned in the locations taxonomy.', 'fuse'),
            'type' => 'string',
            'sanitize_callback' => 'sanitize_text_field',
        ];

        return $params;
    }
}