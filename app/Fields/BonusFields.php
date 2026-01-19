<?php

namespace App\Fields;

use StoutLogic\AcfBuilder\FieldsBuilder;

/**
 * Bonus fields.
 *
 * Adds fields for bonuses including display information, tags,
 * promo codes, images, and display settings.
 */
class BonusFields
{
    /**
     * The field group.
     * Builds and returns the ACF field group configuration for bonuses.
     *
     * @return array<string, mixed> Field group configuration array
     */
    public function fields(): array
    {
        $fields = new FieldsBuilder('bonus_options', ['title' => 'Bonus Options']);
        $fields->setLocation('post_type', '==', 'bonus');

        $fields
            ->addText('display_title')
            ->setLabel('Display Title')
            ->setRequired();

        $fields
            ->addText('display_subtitle')
            ->setLabel('Display Subtitle');

        $fields
            ->addCheckbox('bonus_tag')
            ->setLabel('Bonus Tag')
            ->addChoices([
                'Sign-Up' => 'Sign-Up',
                'Sportsbook' => 'Sportsbook',
                'Casino' => 'Casino',
                'Crypto' => 'Crypto',
                'Re-Up' => 'Re-Up',
            ])
            ->setConfig("layout", 'vertical');

        $fields
            ->addText('code')
            ->setLabel('Promo Code');

        $fields
            ->addText('bonus_id')
            ->setLabel('Bonus ID');

        $fields
            ->addWysiwyg('rules')
            ->setLabel('Rules')
            ->setConfig("tabs", 'visual')
            ->setConfig("toolbar", 'basic')
            ->setConfig("media_upload", true);

        $fields
            ->addImage('image_header')
            ->setLabel('Image Header (Details)')
            ->setConfig("return_format", 'url');

        $fields
            ->addImage('image_large')
            ->setLabel('Image Large')
            ->setConfig("return_format", 'url');

        $fields
            ->addImage('image_small')
            ->setLabel('Image Small')
            ->setConfig("return_format", 'url');

        $fields
            ->addSelect('display_bonus')
            ->setLabel('Display Bonus')
            ->addChoices([
                'Yes' => 'Yes',
                'No' => 'No',
            ])
            ->setDefaultValue('Yes');

        $fields
            ->addWysiwyg('bonus_details')
            ->setLabel('Bonus Details')
            ->setConfig("tabs", 'visual')
            ->setConfig("toolbar", 'basic')
            ->setConfig("media_upload", true);

        return $fields->build();
    }
}