<?php

namespace App\Services;

/**
 * REST API response service.
 *
 * Handles transformation and formatting of REST API responses.
 * Converts WordPress REST API responses to the custom FUSE API format,
 * handles nullable fields, and processes location taxonomies.
 */
class RestResponseService
{
    /**
     * Fields that should be null instead of false when empty.
     *
     * @var array<string>
     */
    protected array $nullableFields = [
        'image',
        'landing_image',
        'landing_image_thumb',
        'options',
        'image_medium',
        'image_mobile',
        'bg_image_md',
        'bg_image_sm',
        'bg_image_xl',
        'image_header',
        'image_small',
        'image_large',
        'buyin_open_image',
        'buyin_closed_image',
        'contest_buyins',
        'open_image',
        'closed_image',
        'prize_image',
        'contest_prizes',
        'header_image_mobile',
        'header_image_desktop',
    ];

    /**
     * Fields with nested nullable values.
     *
     * @var array<string, string>
     */
    protected array $nestedNullableFields = [
        'contest_prizes' => 'prize_image',
        'product_images' => 'product_image',
        'winners' => 'winner_list_data',
    ];

    /**
     * Filter REST API response content.
     * Transforms WordPress REST API response to FUSE API format.
     *
     * @param \WP_REST_Response|\WP_Error $data Response data from WordPress REST API
     * @param \WP_Post $post Post object for the response
     * @param \WP_REST_Request $request Request object
     * @return array<string, mixed>|\WP_Error Filtered response data
     */
    public function filterContent($data, \WP_Post $post, \WP_REST_Request $request)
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
        
        // Get ACF fields, convert false to empty array if no fields exist
        // Pass post ID explicitly to ensure fields are loaded for the correct post
        $acfFields = get_fields($post->ID);
        $dataFiltered['data'] = is_array($acfFields) ? $acfFields : [];

        // Handle location taxonomy
        if (isset($data->data['locations']) && !empty($data->data['locations'])) {
            $locationIds = $data->data['locations'];
            $terms = get_terms([
                'taxonomy' => 'location',
                'hide_empty' => true,
                'include' => $locationIds,
            ]);

            $dataFiltered['locations'] = $locationIds;
        } else {
            $dataFiltered['locations'] = null;
        }

        // Handle tags for banners
        if ($post->post_type === 'banner') {
            $tags = wp_get_post_tags($post->ID, ['fields' => 'slugs']);
            $dataFiltered['tags'] = $tags;
        }

        // Convert false values to null for nullable fields
        $this->nullifyFalseValues($dataFiltered['data']);

        // Process nested nullable fields
        $this->nullifyNestedFalseValues($dataFiltered['data']);

        // Process options field values
        $this->processOptionsField($dataFiltered['data']);

        return $dataFiltered;
    }

    /**
     * Convert false values to null for nullable fields.
     * Modifies data array in place to convert false values to null for specific fields.
     *
     * @param array<string, mixed> $data Data array to modify in place
     * @return void
     */
    protected function nullifyFalseValues(array &$data): void
    {
        foreach ($this->nullableFields as $key) {
            if (isset($data[$key]) && $data[$key] === false) {
                $data[$key] = null;
            }
        }
    }

    /**
     * Convert false values to null in nested arrays.
     * Modifies nested array fields to convert false values to null.
     *
     * @param array<string, mixed> $data Data array to modify in place
     * @return void
     */
    protected function nullifyNestedFalseValues(array &$data): void
    {
        foreach ($this->nestedNullableFields as $key => $field) {
            if (
                isset($data[$key]) &&
                is_array($data[$key]) &&
                !empty($data[$key])
            ) {
                $data[$key] = array_map(function ($item) use ($field) {
                    if (isset($item[$field]) && $item[$field] === false) {
                        $item[$field] = null;
                    }
                    return $item;
                }, $data[$key]);
            }
        }
    }

    /**
     * Process options field to extract values.
     * Converts options field values array to simple array format.
     *
     * @param array<string, mixed> $data Data array to modify in place
     * @return void
     */
    protected function processOptionsField(array &$data): void
    {
        if (
            !empty($data['options']) &&
            is_array($data['options'])
        ) {
            foreach ($data['options'] as &$option) {
                if (
                    !empty($option['values']) &&
                    is_array($option['values'])
                ) {
                    // Extract value from each option value item
                    $option['values'] = array_map(function ($v) {
                        return $v['value'] ?? null;
                    }, $option['values']);
                }
            }
            unset($option); // Break reference
        }
    }

    /**
     * Filter page REST API response.
     * Returns minimal data for pages.
     *
     * @param \WP_REST_Response|\WP_Error $data Response data from WordPress REST API
     * @param \WP_Post $post Post object for the page
     * @param \WP_REST_Request $request Request object
     * @return array<string, mixed>|\WP_Error Filtered response data
     */
    public function filterPages($data, \WP_Post $post, \WP_REST_Request $request)
    {
        if (is_wp_error($data)) {
            return $data;
        }

        return [
            'id' => $data->data['id'],
            'slug' => $data->data['slug'],
            'title' => $data->data['title']['rendered'],
            'content' => $data->data['content']['rendered'],
        ];
    }

    /**
     * Filter location taxonomy REST API response.
     * Returns minimal data for location taxonomy.
     *
     * @param \WP_REST_Response|\WP_Error $data Response data from WordPress REST API
     * @param \WP_Term $term Term object for the location
     * @param \WP_REST_Request $request Request object
     * @return array<string, mixed>|\WP_Error Filtered response data
     */
    public function filterLocations($data, \WP_Term $term, \WP_REST_Request $request)
    {
        if (is_wp_error($data)) {
            return $data;
        }

        return [
            'id' => $data->data['id'],
            'slug' => $data->data['slug'],
            'description' => $data->data['description'],
            'count' => $data->data['count'],
        ];
    }
}