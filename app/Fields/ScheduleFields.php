<?php

namespace App\Fields;

use StoutLogic\AcfBuilder\FieldsBuilder;

/**
 * Schedule fields.
 *
 * Adds fields for scheduling including display information
 * and schedule-specific settings.
 * Note: This may be used across multiple post types.
 */
class ScheduleFields
{
    /**
     * The field group.
     * Builds and returns the ACF field group configuration.
     * The field group.
     * Builds and returns the ACF field group configuration for schedule fields.
     *
     * @return array<string, mixed> Field group configuration array
     */
    public function fields(): array
    {
        $fields = new FieldsBuilder('schedule_fields', ['title' => 'Schedule Fields']);
        $fields->setLocation('post_type', '==', 'post');

        $fields
            ->addDateTimePicker('schedule_date')
            ->setLabel('Schedule Date')
            ->setConfig("display_format", 'Y-m-d H:i:s')
            ->setConfig("return_format", 'Y-m-d H:i:s');

        return $fields->build();
    }
}