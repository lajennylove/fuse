<?php

namespace App\Fields;

use StoutLogic\AcfBuilder\FieldsBuilder;

/**
 * Tournament fields.
 *
 * Adds fields for tournaments including display title, description,
 * images, and tournament-specific settings.
 */
class TournamentFields
{
    /**
     * The field group.
     * Builds and returns the ACF field group configuration for tournaments.
     *
     * @return array<string, mixed> Field group configuration array
     */
    public function fields(): array
    {
        $fields = new FieldsBuilder('tournaments_options', ['title' => 'Tournament Options']);
        $fields->setLocation('post_type', '==', 'tournament');

        $fields
            ->addText('display_title')
            ->setLabel('Display Title')
            ->setRequired();

        $fields
            ->addText('description_tournament')
            ->setLabel('Description');

        $fields
            ->addImage('image')
            ->setLabel('Image')
            ->setConfig("return_format", 'url');

        return $fields->build();
    }
}