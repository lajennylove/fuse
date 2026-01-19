<?php

namespace App\Providers;

use Mantle\Support\Service_Provider;

/**
 * Admin service provider.
 *
 * Handles admin UI, menus, and admin-specific functionality.
 */
class AdminServiceProvider extends Service_Provider
{
    /**
     * Register services.
     * Method to register the services.
     *
     * @return void
     */
    public function register(): void
    {
        // Admin controllers registration
    }

    /**
     * Bootstrap services.
     * Method to bootstrap register the services.
     *
     * @return void
     */
    public function boot(): void
    {
        // Register admin hooks and filters
        $this->registerAdminActions();
        $this->registerAdminFilters();
        $this->registerScheduledTasks();
        $this->registerCustomLogin();
        $this->registerDashboardCustomizations();
        $this->registerTaxonomyFilters();
    }

    /**
     * Register admin actions.
     * Handles admin-specific WordPress actions.
     *
     * @return void
     */
    protected function registerAdminActions(): void
    {
        // Hide admin menu items for non-admins
        add_action('admin_menu', function (): void {
            $currentUser = wp_get_current_user();
            if (!in_array('administrator', (array) $currentUser->roles, true)) {
                remove_menu_page('user-role');
            }
        });

        // Hide drafts from "All Posts" view
        add_action('init', function (): void {
            global $wp_post_statuses;
            if (isset($wp_post_statuses['draft'])) {
                $wp_post_statuses['draft']->show_in_admin_all_list = false;
            }
        }, 1);

        // Landing page preview link customization
        add_filter('preview_post_link', function (string $previewLink, \WP_Post $post): string {
            if ($post->post_type === 'landing-page') {
                $envType = wp_get_environment_type();
                $slug = $post->post_name;

                return match ($envType) {
                    'production' => 'https://www.betus.com.pa/miscellaneous/landing/' . $slug . '/',
                    'staging' => 'https://stg.betus.com.pa/miscellaneous/landing/' . $slug . '/',
                    'experimental' => 'https://dev.betus.com.pa/miscellaneous/landing/' . $slug . '/',
                    default => 'https://www.betus.com.pa/miscellaneous/landing/' . $slug . '/',
                };
            }

            return $previewLink;
        }, 10, 2);

        // Show custom landing page permalink in admin
        add_action('edit_form_after_title', function (\WP_Post $post): void {
            if ($post->post_type !== 'landing-page') {
                return;
            }

            $slug = $post->post_name ?: sanitize_title($post->post_title);
            $env = wp_get_environment_type();

            $publicUrl = match ($env) {
                'production' => 'https://www.betus.com.pa/miscellaneous/landing/' . $slug . '/',
                'staging' => 'https://stg.betus.com.pa/miscellaneous/landing/' . $slug . '/',
                'experimental' => 'https://dev.betus.com.pa/miscellaneous/landing/' . $slug . '/',
                default => 'https://www.betus.com.pa/miscellaneous/landing/' . $slug . '/',
            };

            echo '<div style="padding:10px; border-left:4px solid #0073aa; background:#f6f7f7; margin-bottom:15px;">';
            echo '<strong>Live URL:</strong> ';
            echo '<a href="' . esc_url($publicUrl) . '" target="_blank" rel="noopener noreferrer">' . esc_html($publicUrl) . '</a>';
            echo '</div>';
        });
    }

    /**
     * Register taxonomy filters in admin.
     * Adds location taxonomy filter dropdowns to admin list pages.
     *
     * @return void
     */
    protected function registerTaxonomyFilters(): void
    {
        // Add location taxonomy filter to admin list
        add_action('restrict_manage_posts', function (): void {
            global $typenow;

            $taxonomies = ['location'];

            // Only show filter for specific post types
            if ($typenow === 'banner' || $typenow === 'block') {
                foreach ($taxonomies as $taxSlug) {
                    $currentTaxSlug = isset($_GET['location']) ? sanitize_text_field($_GET['location']) : false;
                    $taxObj = get_taxonomy($taxSlug);
                    $taxName = $taxObj->labels->name ?? 'Location';
                    $terms = get_terms(['taxonomy' => $taxSlug, 'hide_empty' => false]);

                    if (count($terms) > 0) {
                        echo "<select name='location' id='{$taxSlug}' class='postform'>";
                        echo "<option value=''>{$taxName}</option>";
                        foreach ($terms as $term) {
                            $selected = ($currentTaxSlug === $term->slug) ? ' selected="selected"' : '';
                            echo '<option value="' . esc_attr($term->slug) . '"' . $selected . '>';
                            echo esc_html($term->name) . ' (' . $term->count . ')';
                            echo '</option>';
                        }
                        echo '</select>';
                    }
                }
            }
        });
    }

    /**
     * Register admin filters.
     * Handles admin-specific WordPress filters.
     *
     * @return void
     */
    protected function registerAdminFilters(): void
    {
        // Admin styling (hide unnecessary menu items)
        add_action('admin_head', function (): void {
            if (get_user_option('admin_color') !== 'midnight') {
                ?>
                <style type="text/css">
                    #menu-posts, #menu-pages, #menu-comments, #menu-appearance, #menu-plugins, #menu-tools, #menu-settings, #toplevel_page_edit-post_type-acf-field-group, #menu-posts-promo-banner, #menu-posts-slide, #toplevel_page_ai1wm_export {
                        display: none !important;
                    }
                </style>
                <?php
            }
        });

        // Hide CPT info box
        add_action('admin_head', function (): void {
            ?>
            <style type="text/css">
                #cpt_info_box {
                    display: none !important;
                }
            </style>
            <?php
        });

        // ACF field styling for checkbox lists
        add_action('acf/input/admin_head', function (): void {
            ?>
            <style>
                .acf-field[data-name="remove_user_roles"] ul.acf-checkbox-list,
                .acf-field[data-name="allowed_post_types"] ul.acf-checkbox-list {
                    display: grid !important;
                    grid-template-columns: repeat(3, 1fr);
                    gap: 6px 12px;
                    list-style: none;
                    margin: 0 !important;
                    padding: 0 !important;
                }

                .acf-field[data-name="remove_user_roles"] ul.acf-checkbox-list::before,
                .acf-field[data-name="allowed_post_types"] ul.acf-checkbox-list::before {
                    content: none !important;
                }
            </style>
            <?php
        });

        // Dynamically load post types into ACF field
        add_filter('acf/load_field/name=allowed_post_types', function (array $field): array {
            $field['choices'] = [];

            // Add "All Post Types"
            $field['choices']['all'] = 'All Post Types';

            // Get all public post types
            $postTypes = get_post_types(['public' => true], 'objects');

            foreach ($postTypes as $postType) {
                $field['choices'][$postType->name] = $postType->labels->singular_name;
            }

            return $field;
        });

        // ACF admin footer script for "All Post Types" checkbox behavior
        add_action('acf/input/admin_footer', function (): void {
            ?>
            <script>
            document.addEventListener('change', function (e) {
                // Only act inside ACF "allowed_post_types" field
                const wrapper = e.target.closest('[data-name="allowed_post_types"]');
                if (!wrapper) return;

                // If "All Post Types" is checked, check all other checkboxes
                if (e.target.matches('ul li:first-child input[type="checkbox"]')) {
                    const otherCbs = wrapper.querySelectorAll('ul li:not(:first-child) input[type="checkbox"]');
                    otherCbs.forEach(cb => cb.checked = e.target.checked);
                }

                // If any individual checkbox is unchecked, uncheck "All Post Types"
                if (e.target.matches('ul li:not(:first-child) input[type="checkbox"]')) {
                    const allCb = wrapper.querySelector('ul li:first-child input[type="checkbox"]');
                    if (allCb && !e.target.checked) {
                        allCb.checked = false;
                    }
                }
            });
            </script>
            <?php
        });

        // Load remove_user_roles field dynamically
        add_filter('acf/load_field/name=remove_user_roles', function (array $field): array {
            global $wp_roles;

            $protectedRoles = ['administrator', 'editor', 'author', 'contributor', 'subscriber'];
            $allRoles = $wp_roles->roles;

            $choices = [];
            foreach ($allRoles as $roleKey => $roleData) {
                if (!in_array($roleKey, $protectedRoles, true)) {
                    $choices[$roleKey] = $roleData['name'];
                }
            }

            $field['choices'] = $choices;
            return $field;
        });

        // Handle remove user roles on save
        add_action('acf/save_post', function (int $postId): void {
            if ($postId !== 'options') {
                return;
            }

            $removeRoles = get_field('remove_user_roles', 'option');
            if (!$removeRoles || !is_array($removeRoles)) {
                return;
            }

            global $wp_roles;

            foreach ($removeRoles as $roleKey) {
                if ($wp_roles->is_role($roleKey)) {
                    remove_role($roleKey);
                }
            }

            // Clear after removing so they don't get removed on every save
            update_field('remove_user_roles', [], 'option');
        });
    }

    /**
     * Register scheduled tasks and banner expiry.
     * Sets up cron jobs for checking banner expiry dates.
     *
     * @return void
     */
    protected function registerScheduledTasks(): void
    {
        // Schedule banner expiry check
        add_action('init', function (): void {
            if (!wp_next_scheduled('check_banner_expiry_hook')) {
                wp_schedule_event(time(), 'hourly', 'check_banner_expiry_hook');
            }
        });

        // Check banner expiry
        add_action('check_banner_expiry_hook', function (): void {
            $args = [
                'post_type' => ['banner', 'block', 'bonus', 'poker_tournament'],
                'post_status' => 'publish',
                'posts_per_page' => -1,
                'meta_query' => [
                    'relation' => 'AND',
                    [
                        'key' => 'end_date',
                        'compare' => 'EXISTS',
                    ],
                    [
                        'key' => 'end_date',
                        'value' => '',
                        'compare' => '!=',
                    ],
                    [
                        'key' => 'end_date',
                        'value' => current_time('timestamp'),
                        'compare' => '<',
                        'type' => 'NUMERIC',
                    ],
                ],
            ];

            $expiredPosts = get_posts($args);

            if (!empty($expiredPosts)) {
                foreach ($expiredPosts as $post) {
                    $endDateRaw = get_field('end_date', $post->ID);

                    if ($endDateRaw) {
                        $endDate = \DateTime::createFromFormat('d/m/Y h:i A', $endDateRaw);
                        if ($endDate && $endDate->getTimestamp() < current_time('timestamp')) {
                            wp_update_post([
                                'ID' => $post->ID,
                                'post_status' => 'draft',
                            ]);
                        }
                    }
                }
            }
        });
    }

    /**
     * Register custom login functionality.
     * Implements custom login URL slug and redirects.
     *
     * @return void
     */
    protected function registerCustomLogin(): void
    {
        define('FUSE_LOGIN_SLUG', 'cp');

        add_action('init', function (): void {
            global $pagenow;

            $requestPath = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH);
            $uri = trim($requestPath ?? '', '/');
            $action = $_GET['action'] ?? '';

            // Allow logout action to proceed
            if ($uri === FUSE_LOGIN_SLUG && is_user_logged_in() && $action !== 'logout') {
                wp_redirect(admin_url());
                exit;
            }

            // Handle custom login slug request
            if ($uri === FUSE_LOGIN_SLUG || strpos($uri, FUSE_LOGIN_SLUG . '/') === 0) {
                global $error, $interim_login, $user_login, $rememberme;
                $error = $user_login = '';
                $interim_login = $rememberme = false;

                if (isset($_GET['checkemail'])) {
                    $action = 'checkemail';
                } else {
                    $action = $_REQUEST['action'] ?? 'login';
                }

                require_once ABSPATH . 'wp-login.php';
                exit;
            }

            // Allow internal WordPress usage for checkemail
            if ($pagenow === 'wp-login.php' && isset($_GET['checkemail'])) {
                return;
            }

            // Block direct access to wp-login.php
            if ($pagenow === 'wp-login.php' && strpos($_SERVER['REQUEST_URI'] ?? '', FUSE_LOGIN_SLUG) === false) {
                wp_redirect(home_url('/404'));
                exit;
            }

            // Block wp-admin for logged-out users (except AJAX)
            if (
                strpos($_SERVER['REQUEST_URI'] ?? '', '/wp-admin') !== false &&
                !is_user_logged_in() &&
                strpos($_SERVER['REQUEST_URI'] ?? '', 'admin-ajax.php') === false
            ) {
                wp_redirect(home_url('/404'));
                exit;
            }
        }, 1);

        // Filter logout URL
        add_filter('logout_url', function (string $logoutUrl, string $redirect): string {
            return str_replace('wp-login.php', FUSE_LOGIN_SLUG, $logoutUrl);
        }, 10, 2);

        // Filter login URL
        add_filter('login_url', function (string $url, string $redirect): string {
            $base = home_url('/' . FUSE_LOGIN_SLUG);
            if (!empty($redirect)) {
                return add_query_arg('redirect_to', urlencode($redirect), $base);
            }
            return $base;
        }, 10, 2);

        // Filter lost password URL
        add_filter('lostpassword_url', function (string $url, string $redirect): string {
            $url = home_url('/' . FUSE_LOGIN_SLUG . '?action=lostpassword');
            if (!empty($redirect)) {
                $url = add_query_arg('redirect_to', urlencode($redirect), $url);
            }
            return $url;
        }, 10, 2);

        // Filter site_url and network_site_url
        add_filter('site_url', function (string $url, string $path = '', string $scheme = null, int $blogId = null): string {
            return $this->convertLoginUrl($url);
        }, 10, 4);

        add_filter('network_site_url', function (string $url, string $path = '', string $scheme = null): string {
            return $this->convertLoginUrl($url);
        }, 10, 3);
    }

    /**
     * Convert login URLs to use custom slug.
     * Replaces wp-login.php references with custom login slug.
     *
     * @param string $url Original URL to convert
     * @return string Converted URL with custom login slug
     */
    protected function convertLoginUrl(string $url): string
    {
        if (strpos($url, 'wp-login.php') !== false) {
            $queryString = parse_url($url, PHP_URL_QUERY);
            $newUrl = home_url('/' . FUSE_LOGIN_SLUG);

            if ($queryString) {
                $newUrl .= '?' . $queryString;
            }

            return $newUrl;
        }

        return $url;
    }

    /**
     * Register dashboard customizations.
     * Modifies WordPress dashboard appearance and functionality.
     *
     * @return void
     */
    protected function registerDashboardCustomizations(): void
    {
        add_action('wp_dashboard_setup', function (): void {
            if (!current_user_can('administrator') && !is_super_admin()) {
                remove_meta_box('dashboard_activity', 'dashboard', 'normal');
                remove_meta_box('dashboard_quick_press', 'dashboard', 'side');
                remove_meta_box('dashboard_right_now', 'dashboard', 'normal');
                remove_meta_box('dashboard_primary', 'dashboard', 'side');
                remove_meta_box('dashboard_site_health', 'dashboard', 'normal');
            }
        });
    }
}