<?php

namespace App\Fields;

use StoutLogic\AcfBuilder\FieldsBuilder;

/**
 * Banner fields.
 *
 * Adds fields for banners including display title, banner type (image/html),
 * images for different sizes, CTA information, and HTML content.
 */
class BannerFields
{
    /**
     * The field group.
     * Builds and returns the ACF field group configuration for banners.
     *
     * @return array<string, mixed> Field group configuration array
     */
    public function fields(): array
    {
        $fields = new FieldsBuilder('banner_fields', ['title' => 'Banner Fields']);
        $fields->setLocation('post_type', '==', 'banner');

        $fields
            ->addText('display_title')
            ->addInstructions('This title will be displayed with the banner if supported on the page and also added as the "alt" text.');

        $fields
            ->addSelect('banner_type')
            ->addChoices([
                'image' => 'image',
                'html' => 'html',
            ])
            ->setDefaultValue('image')
            ->setRequired();

        // Image fields (conditional on banner_type == 'image')
        $fields
            ->addImage('image')
            ->setLabel('Image - Large')
            ->setConfig("conditional_logic", [
                [
                    [
                        'field' => 'banner_type',
                        'operator' => '==',
                        'value' => 'image',
                    ],
                ],
            ])
            ->setConfig("return_format", 'url');

        $fields
            ->addImage('image_medium')
            ->setLabel('Image - Medium')
            ->setConfig("conditional_logic", [
                [
                    [
                        'field' => 'banner_type',
                        'operator' => '==',
                        'value' => 'image',
                    ],
                ],
            ])
            ->setConfig("return_format", 'url');

        $fields
            ->addImage('image_mobile')
            ->setLabel('Image - Mobile')
            ->setConfig("conditional_logic", [
                [
                    [
                        'field' => 'banner_type',
                        'operator' => '==',
                        'value' => 'image',
                    ],
                ],
            ])
            ->setConfig("return_format", 'url');

        // CTA fields (conditional on banner_type == 'image')
        $fields
            ->addText('cta_title')
            ->setLabel('CTA Title')
            ->setDefaultValue('BET NOW')
            ->setRequired()
            ->setConfig("conditional_logic", [
                [
                    [
                        'field' => 'banner_type',
                        'operator' => '==',
                        'value' => 'image',
                    ],
                ],
            ]);

        $fields
            ->addUrl('link')
            ->setLabel('CTA Link')
            ->setConfig("conditional_logic", [
                [
                    [
                        'field' => 'banner_type',
                        'operator' => '==',
                        'value' => 'image',
                    ],
                ],
            ]);

        $fields
            ->addCheckbox('new_window')
            ->setLabel('New Window')
            ->addChoices(['1:Yes' => '1:Yes'])
            ->setConfig("conditional_logic", [
                [
                    [
                        'field' => 'banner_type',
                        'operator' => '==',
                        'value' => 'image',
                    ],
                ],
            ])
            ->setConfig("layout", 'vertical');

        // HTML field (conditional on banner_type == 'html')
        $fields
            ->addTextarea('html')
            ->setLabel('HTML')
            ->addInstructions('Use HTML instead of an image')
            ->setConfig("conditional_logic", [
                [
                    [
                        'field' => 'banner_type',
                        'operator' => '==',
                        'value' => 'html',
                    ],
                ],
            ]);

        return $fields->build();
    }
}