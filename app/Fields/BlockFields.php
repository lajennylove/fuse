<?php

namespace App\Fields;

use StoutLogic\AcfBuilder\FieldsBuilder;

/**
 * Block fields.
 *
 * Adds fields for content blocks including display title and content editor.
 */
class BlockFields
{
    /**
     * The field group.
     * Builds and returns the ACF field group configuration for blocks.
     *
     * @return array<string, mixed> Field group configuration array
     */
    public function fields(): array
    {
        $fields = new FieldsBuilder('blocks_fields', ['title' => 'Block Fields']);
        $fields->setLocation('post_type', '==', 'block');

        $fields
            ->addText('display_title')
            ->setLabel('Display Title');

        $fields
            ->addWysiwyg('content')
            ->setLabel('Content')
            ->setConfig("toolbar", 'full')
            ->setConfig("tabs", 'visual')
            ->setRequired()
            ->setConfig("media_upload", true);

        return $fields->build();
    }
}