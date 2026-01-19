<?php

namespace App\Fields;

use StoutLogic\AcfBuilder\FieldsBuilder;

/**
 * Landing page fields.
 *
 * Adds fields for landing pages including meta information, images,
 * CTA elements, terms content, and styling options.
 */
class LandingPageFields
{
    /**
     * The field group.
     * Builds and returns the ACF field group configuration for landing pages.
     *
     * @return array<string, mixed> Field group configuration array
     */
    public function fields(): array
    {
        $fields = new FieldsBuilder('group_2', ['title' => 'Landing Page']);
        $fields->setLocation('post_type', '==', 'landing-page');

        $fields
            ->addText('meta_title')
            ->setLabel('Meta Title');

        $fields
            ->addText('meta_description')
            ->setLabel('Meta Description');

        $fields
            ->addImage('bonus_image')
            ->setLabel('Bonus Image')
            ->setRequired()
            ->setConfig("return_format", 'url');

        $fields
            ->addText('bonus_image_alt')
            ->setLabel('Bonus Image ALT');

        $fields
            ->addImage('bg_image_sm')
            ->setLabel('BG Image SM')
            ->setConfig("return_format", 'url');

        $fields
            ->addImage('bg_image_md')
            ->setLabel('BG Image MD')
            ->setConfig("return_format", 'url');

        $fields
            ->addImage('bg_image_xl')
            ->setLabel('BG Image XL')
            ->setConfig("return_format", 'url');

        $fields
            ->addText('cta_title')
            ->setLabel('CTA Title')
            ->setWidth('50%');

        $fields
            ->addUrl('cta_link')
            ->setLabel('CTA Link')
            ->setWidth('50%');

        $fields
            ->addWysiwyg('terms_content')
            ->setLabel('Terms Content')
            ->setConfig("toolbar", 'full')
            ->setConfig("tabs", 'visual')
            ->setRequired()
            ->setConfig("media_upload", true);

        $fields
            ->addText('border_color')
            ->setLabel('Border Color');

        $fields
            ->addText('background_color')
            ->setLabel('Background Color');

        $fields
            ->addText('promocode')
            ->setLabel('Promocode');

        return $fields->build();
    }
}