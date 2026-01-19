<?php

namespace App\Fields;

use StoutLogic\AcfBuilder\FieldsBuilder;

/**
 * Homepage section fields.
 *
 * Adds multiple field groups for homepage sections including:
 * - Sportsbook Reviews
 * - Bet Online
 * - League Logos
 * - Locker Room
 * - Latest Betting Picks
 * - Betus News
 *
 * Note: This field group contains multiple sub-groups that are
 * all applied to the homepage-section post type.
 */
class HomePageFields
{
    /**
     * The field group.
     * Builds and returns the ACF field group configuration for homepage sections.
     *
     * @return array<string, mixed> Field group configuration array
     */
    public function fields(): array
    {
        $fields = new FieldsBuilder('sportsbook_reviews', ['title' => 'Sportsbook Reviews']);
        $fields->setLocation('post_type', '==', 'homepage-section');

        // Sportsbook Reviews fields
        $fields
            ->addImage('rating')
            ->setLabel('Rating')
            ->setRequired()
            ->setConfig("return_format", 'url');

        $fields
            ->addText('rating_text')
            ->setLabel('Rating Text')
            ->setRequired();

        $reviewsRepeater = $fields
            ->addRepeater('reviews')
            ->setLabel('Reviews')
            ->setConfig("layout", 'table');

        $reviewsRepeater
            ->addWysiwyg('review')
            ->setLabel('Review')
            ->setRequired()
            ->setConfig("tabs", 'visual')
            ->setConfig("toolbar", 'basic')
            ->setConfig("media_upload", true);

        $fields
            ->addText('cta_title')
            ->setLabel('CTA Title');

        $fields
            ->addUrl('cta_link')
            ->setLabel('CTA Link')
            ->setRequired();

        // Bet Online fields
        $betOnlineRepeater = $fields
            ->addRepeater('bet_online')
            ->setLabel('Bet Online')
            ->setConfig("layout", 'table');

        $betOnlineRepeater
            ->addText('title')
            ->setLabel('Title')
            ->setRequired();

        $betOnlineRepeater
            ->addWysiwyg('description')
            ->setLabel('Description')
            ->setRequired()
            ->setConfig("tabs", 'full')
            ->setConfig("toolbar", 'all')
            ->setConfig("media_upload", true);

        // League Logos fields
        $leaguesRepeater = $fields
            ->addRepeater('leagues')
            ->setLabel('Leagues')
            ->setConfig("layout", 'table');

        $leaguesRepeater
            ->addUrl('league_link')
            ->setLabel('League Link')
            ->setRequired();

        $leaguesRepeater
            ->addImage('league_logo')
            ->setLabel('League Logo')
            ->setRequired()
            ->setConfig("return_format", 'url');

        $leaguesRepeater
            ->addText('league_alt')
            ->setLabel('League ALT');

        $leaguesRepeater
            ->addText('league_title')
            ->setLabel('League Title')
            ->setRequired();

        // Locker Room fields
        $fields
            ->addText('lr_title')
            ->setLabel('LR Title');

        $fields
            ->addWysiwyg('lr_content')
            ->setLabel('LR Content')
            ->setConfig("tabs", 'visual')
            ->setConfig("toolbar", 'basic')
            ->setConfig("media_upload", true);

        $fields
            ->addImage('image_dp')
            ->setLabel('Image DP')
            ->setConfig("return_format", 'url');

        // Latest Betting Picks fields
        $fields
            ->addText('display_title')
            ->setLabel('Display Title');

        $fields
            ->addWysiwyg('content')
            ->setLabel('Content')
            ->setConfig("tabs", 'visual')
            ->setConfig("toolbar", 'basic')
            ->setConfig("media_upload", true);

        $fields
            ->addText('button_title')
            ->setLabel('Button Title')
            ->setWidth('50%');

        $fields
            ->addUrl('button_link')
            ->setLabel('Button Link')
            ->setWidth('50%');

        // Betus News fields
        $betusNewsRepeater = $fields
            ->addRepeater('betus_news')
            ->setLabel('Betus News')
            ->setConfig("layout", 'table');

        $betusNewsRepeater
            ->addImage('news_image_dp')
            ->setLabel('News Image DP')
            ->setRequired()
            ->setConfig("return_format", 'url')
            ->setConfig("preview_size", 'medium');

        $betusNewsRepeater
            ->addImage('news_image_sm')
            ->setLabel('News Image SM')
            ->setRequired()
            ->setConfig("return_format", 'url')
            ->setConfig("preview_size", 'medium');

        $betusNewsRepeater
            ->addText('title_main')
            ->setLabel('Title Main')
            ->setRequired();

        $betusNewsRepeater
            ->addText('title_mobile')
            ->setLabel('Title Mobile')
            ->setRequired();

        $betusNewsRepeater
            ->addTextarea('subtitle')
            ->setLabel('Subtitle')
            ->setRequired();

        $betusNewsRepeater
            ->addUrl('news_url')
            ->setLabel('News URL')
            ->setRequired();

        return $fields->build();
    }
}