<?php

namespace App\Fields;

use StoutLogic\AcfBuilder\FieldsBuilder;

/**
 * Contest fields.
 *
 * Adds comprehensive fields for contests including contest type,
 * status, images, prizes, buy-ins, and descriptions.
 * Note: This is a complex field group with multiple conditional fields.
 */
class ContestFields
{
    /**
     * The field group.
     * Builds and returns the ACF field group configuration for contests.
     *
     * @return array<string, mixed> Field group configuration array
     */
    public function fields(): array
    {
        $fields = new FieldsBuilder('contest_options', ['title' => 'Contest Options']);
        $fields->setLocation('post_type', '==', 'contest')
            ->setLocation('post_taxonomy', '!=', 'location:casino-contests');

        // Contest type selection
        $fields
            ->addSelect('contest_type')
            ->setLabel('Contest Type')
            ->addChoices([
                'Featured' => 'Featured',
                'Free' => 'Free',
                'Casino' => 'Casino',
                'Parlay' => 'Parlay',
            ])
            ->setRequired();

        // Contest subtype for Free contests
        $fields
            ->addSelect('contest_subtype')
            ->setLabel('Contest Sub Type')
            ->addChoices([
                'Football' => 'Football',
                'Soccer' => 'Soccer',
                'Baseball' => 'Baseball',
                'Basketball' => 'Basketball',
                'Hockey' => 'Hockey',
            ])
            ->setConfig("conditional_logic", [
                [
                    [
                        'field' => 'contest_type',
                        'operator' => '==',
                        'value' => 'Free',
                    ],
                ],
            ]);

        // Contest subtype for Featured contests
        $fields
            ->addSelect('contest_subtype_featured')
            ->setLabel('Contest Sub Type')
            ->setKey('contest_subtype_2')
            ->addChoices([
                'Exclusive' => 'Exclusive',
            ])
            ->setConfig("conditional_logic", [
                [
                    [
                        'field' => 'contest_type',
                        'operator' => '==',
                        'value' => 'Featured',
                    ],
                ],
            ]);

        $fields
            ->addText('display_title')
            ->setLabel('Display Title')
            ->setRequired();

        $fields
            ->addSelect('contest_status')
            ->setLabel('Contest Status')
            ->addChoices([
                'Open' => 'Open',
                'Closed' => 'Closed',
            ])
            ->setDefaultValue('Open')
            ->setRequired();

        $fields
            ->addSelect('display_contest')
            ->setLabel('Display Contest')
            ->addChoices([
                'Yes' => 'Yes',
                'No' => 'No',
            ])
            ->setDefaultValue('Yes')
            ->setRequired();

        $fields
            ->addSelect('buyin_active')
            ->setLabel('Has Buy Ins?')
            ->addChoices([
                'Yes' => 'Yes',
                'No' => 'No',
            ])
            ->setDefaultValue('No')
            ->setRequired();

        $fields
            ->addImage('landing_image_thumb')
            ->setLabel('Landing Thumbnail')
            ->setConfig("return_format", 'url')
            ->setRequired();

        // Images for contests without buy-ins
        $fields
            ->addImage('open_image')
            ->setLabel('Open Image')
            ->setConfig("return_format", 'url')
            ->setConfig("conditional_logic", [
                [
                    [
                        'field' => 'buyin_active',
                        'operator' => '==',
                        'value' => 'No',
                    ],
                ],
            ]);

        $fields
            ->addImage('closed_image')
            ->setLabel('Closed Image')
            ->setConfig("return_format", 'url')
            ->setConfig("conditional_logic", [
                [
                    [
                        'field' => 'buyin_active',
                        'operator' => '==',
                        'value' => 'No',
                    ],
                ],
            ]);

        // Images for contests with buy-ins
        $fields
            ->addImage('header_image_desktop')
            ->setLabel('Header Image Desktop')
            ->setConfig("return_format", 'url')
            ->setRequired()
            ->setConfig("conditional_logic", [
                [
                    [
                        'field' => 'buyin_active',
                        'operator' => '==',
                        'value' => 'Yes',
                    ],
                ],
            ]);

        $fields
            ->addImage('header_image_mobile')
            ->setLabel('Header Image Mobile')
            ->setConfig("return_format", 'url')
            ->setConfig("conditional_logic", [
                [
                    [
                        'field' => 'buyin_active',
                        'operator' => '==',
                        'value' => 'Yes',
                    ],
                ],
            ]);

        $fields
            ->addText('custom_link')
            ->setLabel('Custom Link')
            ->addInstructions('Add a custom link if the details are on another page')
            ->setPlaceholder('https://');

        $fields
            ->addText('custom_slug')
            ->setLabel('Custom Slug')
            ->addInstructions('Add a custom link if the details are on another page')
            ->setPlaceholder('https://');

        $fields
            ->addWysiwyg('description')
            ->setLabel('Description')
            ->addInstructions('Description displayed on contest page below main image')
            ->setConfig("tabs", 'visual')
            ->setConfig("toolbar", 'basic')
            ->setConfig("media_upload", true);

        $fields
            ->addWysiwyg('contest_terms')
            ->setLabel('Contest Terms & Conditions')
            ->addInstructions('Description displayed on contest page below main image')
            ->setConfig("tabs", 'visual')
            ->setConfig("toolbar", 'basic')
            ->setConfig("media_upload", false);

        // Contest prizes repeater
        $prizesRepeater = $fields
            ->addRepeater('contest_prizes')
            ->setLabel('Contest Prizes')
            ->setConfig("layout", 'table')
            ->setMin(0)
            ->setMax(3)
            ->setButtonLabel('Add Row');

        $prizesRepeater
            ->addSelect('prize_class')
            ->setLabel('Prize Class')
            ->setRequired()
            ->addChoices([
                'first' => '1st',
                'second' => '2nd',
                'third' => '3rd',
                'fourteen-all' => '14/16',
                'fifteen-all' => '15/16',
                'sixteen-all' => '16/16',
                'fifteen-seventeen' => '15/17',
                'sixteen-seventeen' => '16/17',
                'seventeen-seventeen' => '17/17',
                'sixteen-eighteen' => '16/18',
                'seventeen-eighteen' => '17/18',
                'eighteen-eighteen' => '18/18',
                'fifteen-picks' => '15 Picks',
                'twenty-picks' => '20 Picks',
                'twenty-three-picks' => '23 Picks',
                'twenty-four-picks' => '24 Picks',
                'twenty-five-picks' => '25 Picks',
            ]);

        $prizesRepeater
            ->addText('prize_amt')
            ->setLabel('Prize Amount')
            ->setRequired()
            ->setPlaceholder('$0.00');

        $prizesRepeater
            ->addText('prize_label')
            ->setLabel('Prize Label')
            ->setDefaultValue('Free Play');

        $prizesRepeater
            ->addImage('prize_image')
            ->setLabel('Prize Image')
            ->setConfig("return_format", 'url')
            ->setConfig("preview_size", 'medium');

        // Contest buy-ins repeater (conditional)
        $buyinsRepeater = $fields
            ->addRepeater('contest_buyins')
            ->setLabel('Contest BuyIns')
            ->setConfig("layout", 'table')
            ->setConfig("conditional_logic", [
                [
                    [
                        'field' => 'buyin_active',
                        'operator' => '==',
                        'value' => 'Yes',
                    ],
                ],
            ]);

        $buyinsRepeater
            ->addText('buyin_amount')
            ->setLabel('BuyIn Amount')
            ->setRequired()
            ->setPlaceholder('0.00');

        $buyinsRepeater
            ->addText('buyin_title')
            ->setLabel('BuyIn Title');

        $fields
            ->addWysiwyg('buyin_description')
            ->setLabel('BuyIn Description')
            ->setConfig("tabs", 'visual')
            ->setConfig("toolbar", 'basic')
            ->setConfig("media_upload", true)
            ->setConfig("conditional_logic", [
                [
                    [
                        'field' => 'buyin_active',
                        'operator' => '==',
                        'value' => 'Yes',
                    ],
                ],
            ]);

        $fields
            ->addWysiwyg('buyin_terms')
            ->setLabel('BuyIn Terms')
            ->setConfig("tabs", 'visual')
            ->setConfig("toolbar", 'basic')
            ->setConfig("media_upload", false)
            ->setConfig("conditional_logic", [
                [
                    [
                        'field' => 'buyin_active',
                        'operator' => '==',
                        'value' => 'Yes',
                    ],
                ],
            ]);

        $fields
            ->addImage('buyin_open_image')
            ->setLabel('BuyIn Open Image')
            ->addInstructions('Header Image on detail page')
            ->setConfig("return_format", 'url')
            ->setConfig("preview_size", 'medium')
            ->setConfig("conditional_logic", [
                [
                    [
                        'field' => 'buyin_active',
                        'operator' => '==',
                        'value' => 'Yes',
                    ],
                ],
            ]);

        $fields
            ->addImage('buyin_closed_image')
            ->setLabel('BuyIn Closed Image')
            ->addInstructions('Header Image on detail page')
            ->setConfig("return_format", 'url')
            ->setConfig("preview_size", 'medium')
            ->setConfig("conditional_logic", [
                [
                    [
                        'field' => 'buyin_active',
                        'operator' => '==',
                        'value' => 'Yes',
                    ],
                ],
            ]);

        return $fields->build();
    }
}