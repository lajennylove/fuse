<?php

namespace App\Fields;

use StoutLogic\AcfBuilder\FieldsBuilder;

/**
 * BusPoker fields.
 *
 * Adds fields for BusPoker tournaments including display information,
 * banner sections, join content, FAQs, rules, and tournament-specific settings.
 */
class BusPokerFields
{
    /**
     * The field group.
     * Builds and returns the ACF field group configuration for BusPoker.
     *
     * @return array<string, mixed> Field group configuration array
     */
    public function fields(): array
    {
        // Banner Section fields
        $bannerFields = new FieldsBuilder('tournament_banner_section', ['title' => 'Banner Section']);
        $bannerFields->setLocation('post_type', '==', 'buspoker');

        $bannerFields
            ->addText('page_title')
            ->setCustomKey('tournament_page_title')
            ->setLabel('Page Title');

        $bannerFields
            ->addImage('page_logo')
            ->setCustomKey('tournament_page_image')
            ->setLabel('Page Logo')
            ->setConfig("return_format", 'url')
            ->setConfig("preview_size", 'medium');

        $bannerFields
            ->addWysiwyg('banner_content_heading')
            ->setCustomKey('banner_content_heading')
            ->setLabel('Banner Content Heading')
            ->setConfig('tabs', 'visual')
            ->setConfig('toolbar', 'basic')
            ->setConfig('media_upload', true);

        $bannerFields
            ->addWysiwyg('banner_content_subheading')
            ->setCustomKey('banner_content_subheading')
            ->setLabel('Banner Content Subheading')
            ->setConfig('tabs', 'visual')
            ->setConfig('toolbar', 'basic')
            ->setConfig('media_upload', true);

        $bannerFields
            ->addImage('banner_image_lg')
            ->setCustomKey('tournament_image_lg')
            ->setLabel('Banner Image LG')
            ->setConfig("return_format", 'url')
            ->setConfig("preview_size", 'medium');

        $bannerFields
            ->addImage('banner_image_sm')
            ->setCustomKey('tournament_image_sm')
            ->setLabel('Banner Image SM')
            ->setConfig("return_format", 'url')
            ->setConfig("preview_size", 'medium');

        $bannerFields
            ->addImage('banner_fallback_image')
            ->setCustomKey('tournament_fallback_image')
            ->setLabel('Banner Fallback Image')
            ->setConfig("return_format", 'url')
            ->setConfig("preview_size", 'medium');

        $bannerFields
            ->addText('banner_cta_link')
            ->setCustomKey('tournament_cta_link')
            ->setLabel('Banner CTA Link');

        $bannerFields
            ->addText('banner_cta_title')
            ->setCustomKey('tournament_cta_title')
            ->setLabel('Banner CTA Title');

        $bannerFields
            ->addText('banner_cta_link_loggedin')
            ->setCustomKey('tournament_cta_link_loggedin')
            ->setLabel('Banner CTA Link Logged In');

        $bannerFields
            ->addText('banner_cta_title_loggedin')
            ->setCustomKey('tournament_cta_title_loggedin')
            ->setLabel('Banner CTA Title Logged In');

        // Join Section fields
        $bannerFields
            ->addText('join_title')
            ->setCustomKey('tournament_display_title')
            ->setLabel('Join Title');

        $bannerFields
            ->addText('join_description')
            ->setCustomKey('tournament_description')
            ->setLabel('Join Description');

        // Join content repeater
        $joinContentRepeater = $bannerFields
            ->addRepeater('join_content')
            ->setCustomKey('tournament_content')
            ->setLabel('Join Content')
            ->setConfig("layout", 'table');

        $joinContentRepeater
            ->addWysiwyg('buy_in_structure')
            ->setCustomKey('buy_in_structure')
            ->setLabel('Buy In Structure')
            ->setConfig('tabs', 'visual')
            ->setConfig('toolbar', 'basic')
            ->setConfig('media_upload', true);

        $joinContentRepeater
            ->addWysiwyg('upcoming_features')
            ->setCustomKey('upcoming_features')
            ->setLabel('Upcoming Features')
            ->setConfig('tabs', 'visual')
            ->setConfig('toolbar', 'basic')
            ->setConfig('media_upload', true);

        $bannerFields
            ->addImage('join_image_lg')
            ->setCustomKey('join_image_lg')
            ->setLabel('Join Image LG')
            ->setConfig("return_format", 'url')
            ->setConfig("preview_size", 'medium');

        // Join CTAs repeater
        $joinCtasRepeater = $bannerFields
            ->addRepeater('join_ctas')
            ->setCustomKey('tournaments_ctas')
            ->setLabel('Join CTAs')
            ->setConfig("layout", 'table');

        $joinCtasRepeater
            ->addText('cta_title')
            ->setCustomKey('tournaments_cta_title')
            ->setLabel('CTA Title');

        $joinCtasRepeater
            ->addText('cta_link')
            ->setCustomKey('tournaments_cta_link')
            ->setLabel('CTA Link');

        // Page Content fields
        $bannerFields
            ->addText('seo_title')
            ->setCustomKey('tournaments_content_seo_title')
            ->setLabel('SEO Title');

        $bannerFields
            ->addWysiwyg('seo_content')
            ->setCustomKey('tournaments_content_seo')
            ->setLabel('SEO Content')
            ->setConfig('tabs', 'all')
            ->setConfig('toolbar', 'full')
            ->setConfig('media_upload', true);

        $bannerFields
            ->addText('buspoker_rules_title')
            ->setCustomKey('tournaments_buspoker_rules_title')
            ->setLabel('BUSPOKER Rules Title');

        $bannerFields
            ->addWysiwyg('buspoker_rules')
            ->setCustomKey('tournaments_buspoker_rules')
            ->setLabel('BUSPOKER Rules')
            ->setConfig('tabs', 'visual')
            ->setConfig('toolbar', 'basic')
            ->setConfig('media_upload', true);

        // BusPoker FAQs repeater
        $faqsRepeater = $bannerFields
            ->addRepeater('buspoker_faqs')
            ->setCustomKey('tournaments_buspoker_faqs')
            ->setLabel('BUSPOKER FAQs')
            ->setConfig("layout", 'table');

        $faqsRepeater
            ->addText('questions')
            ->setCustomKey('tournaments_questions')
            ->setLabel('Questions');

        $faqsRepeater
            ->addWysiwyg('answers')
            ->setCustomKey('tournaments_answers')
            ->setLabel('Answers')
            ->setConfig('tabs', 'visual')
            ->setConfig('toolbar', 'basic')
            ->setConfig('media_upload', true);

        $bannerFields
            ->addText('buspoker_terms_title')
            ->setCustomKey('tournaments_buspoker_terms_title')
            ->setLabel('BUSPOKER T&C Title');

        $bannerFields
            ->addWysiwyg('buspoker_terms')
            ->setCustomKey('tournaments_buspoker_terms')
            ->setLabel('BUSPOKER Terms & Conditions')
            ->setConfig('tabs', 'visual')
            ->setConfig('toolbar', 'basic')
            ->setConfig('media_upload', true);

        // Footer CTA logged in repeater
        $footerCtaLoggedInRepeater = $bannerFields
            ->addRepeater('footer_cta_logged_in')
            ->setCustomKey('footer_cta_logged_in')
            ->setLabel('Footer CTA Logged In')
            ->setConfig("layout", 'table');

        $footerCtaLoggedInRepeater
            ->addText('left_title_logged_in')
            ->setCustomKey('left_title_logged_in')
            ->setLabel('Left Title Logged In');

        $footerCtasLoggedInRepeater = $footerCtaLoggedInRepeater
            ->addRepeater('ctas')
            ->setCustomKey('footer_ctas_logged_in')
            ->setLabel('CTAs')
            ->setConfig("layout", 'table');

        $footerCtasLoggedInRepeater
            ->addText('cta_title_logged_in')
            ->setCustomKey('cta_title_logged_in')
            ->setLabel('CTA Title Logged In');

        $footerCtasLoggedInRepeater
            ->addText('cta_link_logged_in')
            ->setCustomKey('cta_link_logged_in')
            ->setLabel('CTA Link Logged In');

        // Footer CTA repeater
        $footerCtaRepeater = $bannerFields
            ->addRepeater('footer_cta')
            ->setCustomKey('footer_cta')
            ->setLabel('Footer CTA')
            ->setConfig("layout", 'table');

        $footerCtaRepeater
            ->addText('left_title')
            ->setCustomKey('left_title')
            ->setLabel('Left Title');

        $footerCtasRepeater = $footerCtaRepeater
            ->addRepeater('ctas')
            ->setCustomKey('footer_ctas')
            ->setLabel('CTAs')
            ->setConfig("layout", 'table');

        $footerCtasRepeater
            ->addText('cta_title')
            ->setCustomKey('cta_title')
            ->setLabel('CTA Title');

        $footerCtasRepeater
            ->addText('cta_link')
            ->setCustomKey('cta_link')
            ->setLabel('CTA Link');

        // Deposit method repeater
        $depositMethodRepeater = $bannerFields
            ->addRepeater('deposit_method')
            ->setCustomKey('deposit_method')
            ->setLabel('Deposit Method')
            ->setConfig("layout", 'table');

        $depositMethodRepeater
            ->addImage('deposit_icon')
            ->setCustomKey('deposit_icon')
            ->setLabel('Deposit Icon')
            ->setConfig("return_format", 'url')
            ->setConfig("preview_size", 'medium');

        $depositMethodRepeater
            ->addText('deposit_icon_alt')
            ->setCustomKey('deposit_icon_alt')
            ->setLabel('Deposit Icon Alt');

        return $bannerFields->build();
    }
}
