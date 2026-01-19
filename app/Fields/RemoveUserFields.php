<?php

namespace App\Fields;

use StoutLogic\AcfBuilder\FieldsBuilder;

/**
 * Remove user fields.
 *
 * Utility field group for user management operations.
 * This may be used for user-related operations across the system.
 */
class RemoveUserFields
{
    /**
     * The field group.
     * Builds and returns the ACF field group configuration for remove user fields.
     *
     * @return array<string, mixed> Field group configuration array
     */
    public function fields(): array
    {
        // This field group may be conditionally used or may not have a specific location
        // Creating a minimal structure that can be expanded as needed
        $fields = new FieldsBuilder('remove_user_fields', ['title' => 'Remove User Fields']);
        $fields->setLocation('user_form', '==', 'edit');

        $fields
            ->addTrueFalse('remove_user')
            ->setLabel('Remove User')
            ->setMessage('Check to remove this user');

        return $fields->build();
    }
}