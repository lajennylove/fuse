<?php

namespace App\Fields;

use StoutLogic\AcfBuilder\FieldsBuilder;

/**
 * User role options page fields.
 *
 * Manages user access configuration for custom roles and post types.
 * This is an options page, not a post type field group.
 */
class UserRole
{
    /**
     * The option page field group.
     * Builds and returns the ACF field group configuration for user role options page.
     *
     * @return array<string, mixed> Field group configuration array
     */
    public function fields(): array
    {
        $fields = new FieldsBuilder('user_access_group', ['title' => 'User Access']);
        $fields->setLocation('options_page', '==', 'user-role');

        // User access repeater
        $repeater = $fields
            ->addRepeater('user_access', [
                'label' => 'User Access',
                'layout' => 'table',
                'button_label' => 'Add Row',
            ]);

        $repeater
            ->addText('user_role')
            ->setLabel('User Role');

        $repeater
            ->addCheckbox('allowed_post_types', [
                'label' => 'Allowed Post Types',
                'layout' => 'vertical',
            ])
            ->addChoices([
                'all' => 'All Post Types',
                'post' => 'Post',
                'page' => 'Page',
                'attachment' => 'Media',
                'bonus' => 'Bonus',
                'banner' => 'Banner',
                'block' => 'Block',
                'contest' => 'Contest',
                'homepage-section' => 'Homepage Section',
                'landing-page' => 'Landing Page',
                'loyalty' => 'Loyalty',
                'marchmania' => 'Marchmania',
                'product' => 'Product',
                'poker_tournament' => 'Poker Tournament',
                'buspoker' => 'Buspoker',
                'affiliate-info' => 'Affiliate Info',
                'tournament' => 'Tournament',
                'jackpot' => 'Jackpot',
                'user-bonus' => 'User Bonus',
                'promotion' => 'Promotion',
            ]);

        $built = $fields->build();
        
        // Override the key to match legacy plugin (without group_ prefix)
        $built['key'] = 'user_access_group';
        
        return $built;
    }
}