<?php

namespace App\Fields;

use StoutLogic\AcfBuilder\FieldsBuilder;

/**
 * Jackpot fields.
 *
 * Adds fields for jackpots including display title, images,
 * and display settings.
 */
class JackpotFields
{
    /**
     * The field group.
     * Builds and returns the ACF field group configuration for jackpots.
     *
     * @return array<string, mixed> Field group configuration array
     */
    public function fields(): array
    {
        $fields = new FieldsBuilder('jackpot_fields', ['title' => 'Jackpot Options']);
        $fields->setLocation('post_type', '==', 'jackpot');

        $fields
            ->addText('display_title')
            ->setLabel('Display Title')
            ->setRequired();

        $fields
            ->addSelect('jackpot_image_value')
            ->setLabel('Image Type')
            ->addChoices([
                'image' => 'Image',
                'html' => 'HTML',
            ]);

        $fields
            ->addImage('image')
            ->setLabel('Image')
            ->setConfig("return_format", 'url')
            ->setConfig("conditional_logic", [
                [
                    [
                        'field' => 'jackpot_image_value',
                        'operator' => '==',
                        'value' => 'image',
                    ],
                ],
            ]);

        $fields
            ->addTextarea('html')
            ->setLabel('HTML')
            ->setConfig("conditional_logic", [
                [
                    [
                        'field' => 'jackpot_image_value',
                        'operator' => '==',
                        'value' => 'html',
                    ],
                ],
            ]);

        return $fields->build();
    }
}