<?php

namespace App\Fields;

use StoutLogic\AcfBuilder\FieldsBuilder;

/**
 * Loyalty fields.
 *
 * Adds fields for loyalty program including status images,
 * information, and display settings.
 */
class LoyaltyFields
{
    /**
     * The field group.
     * Builds and returns the ACF field group configuration for loyalty.
     *
     * @return array<string, mixed> Field group configuration array
     */
    public function fields(): array
    {
        $fields = new FieldsBuilder('my_status', ['title' => 'My Status']);
        $fields->setLocation('post_type', '==', 'loyalty');

        $fields
            ->addImage('status_image')
            ->setLabel('Status Image')
            ->setConfig("return_format", 'url');

        $fields
            ->addText('status_img_alt')
            ->setLabel('Status IMG ALT');

        $fields
            ->addWysiwyg('status_info')
            ->setLabel('Status Info')
            ->setConfig("tabs", 'visual')
            ->setConfig("toolbar", 'basic');

        return $fields->build();
    }
}