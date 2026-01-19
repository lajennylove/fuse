<?php

namespace App\Fields;

use StoutLogic\AcfBuilder\FieldsBuilder;

/**
 * MarchMania fields.
 *
 * Adds fields for MarchMania contests including display information
 * and contest-specific settings.
 */
class MarchManiaFields
{
    /**
     * The field group.
     * Builds and returns the ACF field group configuration for MarchMania.
     *
     * @return array<string, mixed> Field group configuration array
     */
    public function fields(): array
    {
        $fields = new FieldsBuilder('marchmania_options', ['title' => 'MarchMania Options']);
        $fields->setLocation('post_type', '==', 'marchmania');

        $fields
            ->addText('display_title')
            ->setLabel('Display Title')
            ->setRequired();

        $fields
            ->addImage('image')
            ->setLabel('Image')
            ->setConfig("return_format", 'url');

        return $fields->build();
    }
}