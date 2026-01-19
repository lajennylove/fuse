<?php

namespace App\Services;

/**
 * Capability service.
 *
 * Handles custom post type capability management based on user roles.
 * Provides functionality to restrict CPT access to specific user roles
 * while allowing administrators and other protected roles full access.
 */
class CapabilityService
{
    /**
     * Protected WordPress roles that bypass capability restrictions.
     *
     * @var array<string>
     */
    protected array $protectedRoles = [
        'administrator',
        'editor',
        'author',
        'contributor',
        'subscriber',
    ];

    /**
     * Returns capability_type and map_meta_cap based on user role and allowed post types.
     * Protected roles (administrator, editor, etc.) bypass capability restrictions.
     * Custom roles are checked against ACF options to determine allowed post types.
     *
     * @param string|array<string> $cptSlug Singular and plural CPT slugs (e.g., ['banner', 'banners'])
     * @param string $customRole Optional custom role slug to check instead of current user
     * @return array{capability_type: string|array<string>|null, map_meta_cap: bool|null} Capability configuration array
     */
    public function getCptCapabilities(string|array $cptSlug = 'post', string $customRole = ''): array
    {
        // Get current user or passed role
        if ($customRole) {
            $userRoles = [$customRole];
        } else {
            $currentUser = wp_get_current_user();
            $userRoles = (array) $currentUser->roles;
        }

        // Protected roles bypass capability restrictions
        if (!empty(array_intersect($this->protectedRoles, $userRoles))) {
            return [
                'capability_type' => null,
                'map_meta_cap' => null,
            ];
        }

        // Get allowed post types from ACF options (custom roles only)
        $allowedPostTypes = $this->getAllowedPostTypesForRoles($userRoles);

        // If 'all' is in allowed post types, bypass restrictions
        if (in_array('all', $allowedPostTypes, true)) {
            return [
                'capability_type' => null,
                'map_meta_cap' => null,
            ];
        }

        // Return capability configuration for restricted access
        return [
            'capability_type' => $cptSlug,
            'map_meta_cap' => true,
        ];
    }

    /**
     * Get allowed post types for given user roles from ACF options.
     * Retrieves post types allowed for specific user roles from ACF options page.
     *
     * @param array<string> $userRoles User roles to check for allowed post types
     * @return array<string> List of allowed post type slugs
     */
    protected function getAllowedPostTypesForRoles(array $userRoles): array
    {
        $allowedPostTypes = [];
        $rows = get_field('user_access', 'option') ?: [];

        if (!is_array($rows)) {
            return $allowedPostTypes;
        }

        foreach ($rows as $row) {
            if (in_array($row['user_role'] ?? '', $userRoles, true)) {
                $postTypes = maybe_unserialize($row['allowed_post_types'] ?? []);
                if (!is_array($postTypes)) {
                    $postTypes = [$postTypes];
                }
                $allowedPostTypes = array_merge($allowedPostTypes, $postTypes);
                break;
            }
        }

        return array_unique($allowedPostTypes);
    }
}