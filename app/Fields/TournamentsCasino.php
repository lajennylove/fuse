<?php

namespace App\Fields;

use StoutLogic\AcfBuilder\FieldsBuilder;

/**
 * Tournaments Casino fields.
 *
 * Adds fields for casino tournaments including display information,
 * tournament type, schedule, and tournament-specific settings.
 */
class TournamentsCasino
{
    /**
     * The field group.
     * Builds and returns the ACF field group configuration for tournaments casino.
     *
     * @return array<string, mixed> Field group configuration array
     */
    public function fields(): array
    {
        $fields = new FieldsBuilder('tournament_casino', ['title' => 'Tournament Options']);
        $fields->setLocation('post_type', '==', 'tournament');

        $fields
            ->addText('display_title')
            ->setCustomKey('casino_display_title')
            ->setLabel('Display Title')
            ->setRequired();

        $fields
            ->addText('description')
            ->setCustomKey('casino_discription')
            ->setLabel('Description');

        $fields
            ->addSelect('tournament_type')
            ->setCustomKey('casino_tournament_type')
            ->setLabel('Tournament Type')
            ->addChoices([
                'Slots Frenzy' => 'Slots Frenzy',
                'Spinners Fiesta' => 'Spinners Fiesta',
                'New Game' => 'New Game',
                'Roulette' => 'Roulette',
                'Live BlackJack' => 'Live BlackJack',
            ]);

        $fields
            ->addSelect('display_tournament')
            ->setCustomKey('casino_display_tournament')
            ->setLabel('Display Tournament')
            ->addChoices([
                'Yes' => 'Yes',
                'No' => 'No',
            ])
            ->setDefaultValue('Yes');

        $fields
            ->addImage('image')
            ->setCustomKey('casino_tournament_image')
            ->setLabel('Image')
            ->setConfig("return_format", 'url');

        $fields
            ->addText('launch_url')
            ->setCustomKey('casino_tournament_launch_url')
            ->setLabel('Launch URL');

        $fields
            ->addDateTimePicker('announce_date')
            ->setCustomKey('casino_announce_date')
            ->setLabel('Announce Date')
            ->setConfig('display_format', 'd/m/Y g:i a')
            ->setConfig('return_format', 'd/m/Y g:i a')
            ->setRequired();

        // Schedule repeater
        $scheduleRepeater = $fields
            ->addRepeater('schedule')
            ->setCustomKey('casino_schedule')
            ->setLabel('Schedule')
            ->setConfig("layout", 'table')
            ->setRequired();

        $scheduleRepeater
            ->addDateTimePicker('announce_date')
            ->setCustomKey('casino_schedule_announce_date')
            ->setLabel('Announce Date')
            ->setConfig('display_format', 'd/m/Y g:i a')
            ->setConfig('return_format', 'd/m/Y g:i a')
            ->setRequired();

        $scheduleRepeater
            ->addDateTimePicker('start_date')
            ->setCustomKey('casino_schedule_start_date')
            ->setLabel('Start Date')
            ->setConfig('display_format', 'd/m/Y g:i a')
            ->setConfig('return_format', 'd/m/Y g:i a')
            ->setRequired();

        $scheduleRepeater
            ->addDateTimePicker('end_date')
            ->setCustomKey('casino_schedule_end_date')
            ->setLabel('End Date')
            ->setConfig('display_format', 'd/m/Y g:i a')
            ->setConfig('return_format', 'd/m/Y g:i a')
            ->setRequired();

        return $fields->build();
    }
}
