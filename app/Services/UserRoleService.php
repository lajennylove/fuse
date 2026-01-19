<?php

namespace App\Services;

/**
 * User role service.
 *
 * Handles dynamic user role creation and management based on ACF options.
 * Creates custom roles with specific CPT access permissions and manages
 * admin menu visibility based on role capabilities.
 */
class UserRoleService
{
    /**
     * Protected WordPress roles that cannot be modified.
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
     * Initialize user role functionality.
     * Sets up hooks for dynamic role creation and admin menu filtering.
     *
     * @return void
     */
    public function boot(): void
    {
        // Create/update roles when ACF options are saved
        add_action('acf/options_page/save', [$this, 'createDynamicRoles'], 10, 2);

        // Filter admin menu for custom roles
        add_action('admin_menu', [$this, 'filterAdminMenu'], 999);

        // Block access to restricted CPTs
        add_action('admin_init', [$this, 'blockRestrictedAccess'], 999);
    }

    /**
     * Create or update dynamic user roles based on ACF options.
     * Creates or updates WordPress user roles from ACF options page data.
     *
     * @param int $postId Options page post ID
     * @param string $menuSlug Options page menu slug to verify
     * @return void
     */
    public function createDynamicRoles(int $postId, string $menuSlug): void
    {
        if ('user-role' !== $menuSlug) {
            return;
        }

        $rows = get_field('user_access', 'option');
        if (!$rows || !is_array($rows)) {
            return;
        }

        // Cache CPT objects and taxonomies once
        $allPostTypes = get_post_types(['public' => true], 'objects');
        $allTaxonomies = [];
        foreach ($allPostTypes as $pt => $obj) {
            $allTaxonomies[$pt] = get_object_taxonomies($pt, 'objects');
        }

        foreach ($rows as $row) {
            $userRole = $row['user_role'] ?? '';
            $allowedPostTypes = maybe_unserialize($row['allowed_post_types'] ?? []);

            if (!$userRole || !$allowedPostTypes) {
                continue;
            }

            // Skip protected roles
            if (in_array($userRole, $this->protectedRoles, true)) {
                continue;
            }

            // Normalize allowed CPTs
            if (!is_array($allowedPostTypes)) {
                $allowedPostTypes = [$allowedPostTypes];
            }

            if (in_array('all', $allowedPostTypes, true)) {
                $allowedPostTypes = array_keys($allPostTypes);
            }

            // Build capabilities
            $capabilities = $this->buildCapabilities($allowedPostTypes, $allPostTypes, $allTaxonomies);

            // Recreate the role
            if (get_role($userRole)) {
                remove_role($userRole);
            }

            $displayName = ucwords(str_replace('_', ' ', $userRole));
            add_role($userRole, __($displayName, 'fuse'), $capabilities);
        }

        // Force refresh roles cache
        wp_roles()->populate_roles();
    }

    /**
     * Build capabilities array for given post types.
     * Constructs WordPress capabilities array for post types and their taxonomies.
     *
     * @param array<string> $allowedPostTypes Allowed post type slugs to build capabilities for
     * @param array<\WP_Post_Type> $allPostTypes All post type objects for reference
     * @param array<array<string, \WP_Taxonomy>> $allTaxonomies All taxonomy objects by post type
     * @return array<string, bool> Capabilities array with capability names as keys
     */
    protected function buildCapabilities(
        array $allowedPostTypes,
        array $allPostTypes,
        array $allTaxonomies
    ): array {
        $capabilities = [
            'read' => true,
            'upload_files' => true,
        ];

        foreach ($allowedPostTypes as $postType) {
            if (!isset($allPostTypes[$postType]) || $postType === 'attachment') {
                continue;
            }

            $ptObj = $allPostTypes[$postType];
            $capability = $ptObj->capability_type ?? $postType;

            if (is_array($capability)) {
                [$singular, $plural] = $capability;
            } else {
                $singular = $capability;
                $plural = $capability . 's';
            }

            // Post type capabilities
            $capabilities += [
                "edit_{$singular}" => true,
                "delete_{$singular}" => true,
                "edit_{$plural}" => true,
                "edit_others_{$plural}" => true,
                "edit_private_{$plural}" => true,
                "edit_published_{$plural}" => true,
                "publish_{$plural}" => true,
                "delete_{$plural}" => true,
                "delete_others_{$plural}" => true,
                "delete_private_{$plural}" => true,
                "delete_published_{$plural}" => true,
                "read_private_{$plural}" => true,
            ];

            // Taxonomy capabilities
            foreach ($allTaxonomies[$postType] ?? [] as $taxName => $taxObj) {
                if (!$taxObj->show_ui || !$taxObj->public) {
                    continue;
                }

                if (!empty($taxObj->cap)) {
                    $capabilities += [
                        $taxObj->cap->manage_terms => true,
                        $taxObj->cap->edit_terms => true,
                        $taxObj->cap->delete_terms => true,
                        $taxObj->cap->assign_terms => true,
                    ];
                } else {
                    $capabilities += [
                        "manage_{$taxName}" => true,
                        "edit_{$taxName}" => true,
                        "delete_{$taxName}" => true,
                        "assign_{$taxName}" => true,
                    ];
                }
            }
        }

        return $capabilities;
    }

    /**
     * Filter admin menu to hide restricted CPTs from custom roles.
     * Removes menu items for post types that user roles don't have access to.
     *
     * @return void
     */
    public function filterAdminMenu(): void
    {
        if (!is_user_logged_in()) {
            return;
        }

        $user = wp_get_current_user();
        $roles = (array) $user->roles;

        // Protected roles see everything
        if (array_intersect($roles, $this->protectedRoles)) {
            return;
        }

        $hiddenCpts = $this->getHiddenPostTypes($roles);

        if (empty($hiddenCpts)) {
            return;
        }

        // Remove menus for hidden CPTs
        foreach ($hiddenCpts as $cpt) {
            if (!empty($cpt) && is_string($cpt)) {
                remove_menu_page("edit.php?post_type={$cpt}");
            }
        }
    }

    /**
     * Block access to restricted CPTs in admin.
     * Prevents users from accessing post types they don't have permission for.
     *
     * @return void
     */
    public function blockRestrictedAccess(): void
    {
        if (!is_user_logged_in()) {
            return;
        }

        $user = wp_get_current_user();
        $roles = (array) $user->roles;

        // Protected roles have full access
        if (array_intersect($roles, $this->protectedRoles)) {
            return;
        }

        $hiddenCpts = $this->getHiddenPostTypes($roles);

        if (empty($hiddenCpts)) {
            return;
        }

        // Block list view
        if (isset($_GET['post_type']) && in_array($_GET['post_type'], $hiddenCpts, true)) {
            wp_die(
                '<h1>' . __('You do not have sufficient permissions to access this page.', 'fuse') . '</h1>',
                __('WordPress', 'fuse'),
                [
                    'response' => 403,
                    'back_link' => true,
                    'id' => 'error-message',
                ]
            );
        }

        // Block single post edit
        if (isset($_GET['post'])) {
            $postId = (int) $_GET['post'];
            if ($postId) {
                $post = get_post($postId);
                if ($post && in_array($post->post_type, $hiddenCpts, true)) {
                    wp_die(
                        '<div id="error-message">
                            <h1>' . __('You do not have sufficient permissions to access this post.', 'fuse') . '</h1>
                        </div>',
                        __('WordPress', 'fuse'),
                        [
                            'response' => 403,
                            'back_link' => true,
                        ]
                    );
                }
            }
        }
    }

    /**
     * Get list of post types hidden from user roles.
     * Determines which post types should be hidden based on user role permissions.
     *
     * @param array<string> $userRoles User roles to check for hidden post types
     * @return array<string> List of hidden post type slugs
     */
    protected function getHiddenPostTypes(array $userRoles): array
    {
        $rows = get_field('user_access', 'option');
        if (!$rows || !is_array($rows)) {
            return [];
        }

        $allowedCpts = [];

        foreach ($rows as $row) {
            if (array_intersect($userRoles, [$row['user_role'] ?? ''])) {
                $cpts = maybe_unserialize($row['allowed_post_types'] ?? []);
                if (in_array('all', (array) $cpts, true)) {
                    $cpts = get_post_types(['public' => true], 'names');
                    $cpts = is_array($cpts) ? $cpts : [];
                }
                $allowedCpts = array_merge($allowedCpts, (array) $cpts);
            }
        }

        $allowedCpts = array_unique($allowedCpts);
        $allCpts = get_post_types(['public' => true], 'names');

        if (!is_array($allCpts)) {
            return [];
        }

        return array_diff($allCpts, $allowedCpts);
    }
}