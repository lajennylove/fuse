<?php

namespace App\Fields;

use StoutLogic\AcfBuilder\FieldsBuilder;

/**
 * Promotion fields.
 *
 * Adds fields for promotions including display title, description,
 * images, and display settings.
 */
class PromotionFields
{
    /**
     * The field group.
     * Builds and returns the ACF field group configuration for promotions.
     *
     * @return array<string, mixed> Field group configuration array
     */
    public function fields(): array
    {
        $fields = new FieldsBuilder('casino_promotions', ['title' => 'Promotion Options']);
        $fields->setLocation('post_type', '==', 'promotion');

        $fields
            ->addText('display_title')
            ->setCustomKey('casino_promotions_display_title')
            ->setLabel('Display Title')
            ->setRequired();

        $fields
            ->addText('description')
            ->setCustomKey('casino_promotions_description')
            ->setLabel('Description')
            ->setRequired();

        $fields
            ->addImage('image')
            ->setCustomKey('casino_promotions_image')
            ->setLabel('Image')
            ->setConfig("return_format", 'url')
            ->setConfig("preview_size", 'medium');

        $fields
            ->addImage('image_mobile')
            ->setCustomKey('casino_promotions_image_mobile')
            ->setLabel('Image Mobile')
            ->setConfig("return_format", 'url')
            ->setConfig("preview_size", 'medium');

        $fields
            ->addText('promo_url')
            ->setCustomKey('casino_promotions_promo_url')
            ->setLabel('Link')
            ->setRequired();

        $fields
            ->addText('cta_title')
            ->setCustomKey('casino_promotions_cta_title')
            ->setLabel('CTA Title')
            ->setRequired()
            ->setDefaultValue('Play Now');

        $fields
            ->addSelect('day_of_week')
            ->setCustomKey('casino_promotions_day_of_week')
            ->setLabel('Day of Week')
            ->addChoices([
                'sunday' => 'Sunday',
                'monday' => 'Monday',
                'tuesday' => 'Tuesday',
                'wednesday' => 'Wednesday',
                'thursday' => 'Thursday',
                'friday' => 'Friday',
                'saturday' => 'Saturday',
            ])
            ->setRequired();

        $fields
            ->addTextarea('rules')
            ->setCustomKey('casino_promotions_rules')
            ->setLabel('Rules')
            ->setRequired();

        // Claim steps repeater
        $claimStepsRepeater = $fields
            ->addRepeater('claim_steps')
            ->setCustomKey('casino_promotions_claim_steps')
            ->setLabel('Claim Steps')
            ->setConfig("layout", 'table');

        $claimStepsRepeater
            ->addText('title')
            ->setCustomKey('casino_promotions_title')
            ->setLabel('Title');

        $claimStepsRepeater
            ->addImage('icon')
            ->setCustomKey('casino_promotions_icon')
            ->setLabel('Icon')
            ->setConfig("return_format", 'url')
            ->setConfig("preview_size", 'medium');

        return $fields->build();
    }
}
