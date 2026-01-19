<?php

namespace App\Fields;

use StoutLogic\AcfBuilder\FieldsBuilder;

/**
 * User bonus fields.
 *
 * Adds fields for user bonuses including display information
 * and bonus-specific settings.
 */
class UserBonuseFields
{
    /**
     * The field group.
     * Builds and returns the ACF field group configuration for user bonuses.
     *
     * @return array<string, mixed> Field group configuration array
     */
    public function fields(): array
    {
        $fields = new FieldsBuilder('user_bonus_options', ['title' => 'User Bonus Options']);
        $fields->setLocation('post_type', '==', 'user-bonus');

        $fields
            ->addText('display_title')
            ->setLabel('Display Title')
            ->setRequired();

        $fields
            ->addText('bonus_code')
            ->setLabel('Bonus Code');

        $fields
            ->addImage('image')
            ->setLabel('Image')
            ->setConfig("return_format", 'url');

        return $fields->build();
    }
}