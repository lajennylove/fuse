<?php

namespace App\Fields;

use StoutLogic\AcfBuilder\FieldsBuilder;

/**
 * Affiliate data fields.
 *
 * Adds fields for affiliate information including display data
 * and affiliate-specific settings.
 */
class AffiliateData
{
    /**
     * The field group.
     * Builds and returns the ACF field group configuration for affiliate data.
     *
     * @return array<string, mixed> Field group configuration array
     */
    public function fields(): array
    {
        $fields = new FieldsBuilder('affiliate_info', ['title' => 'LP Association']);
        $fields->setLocation('post_type', '==', 'affiliate-info');

        // Affiliate data repeater
        $affiliateRepeater = $fields
            ->addRepeater('affiliate_data')
            ->setLabel('Affiliate Data')
            ->setConfig("layout", 'table');

        $affiliateRepeater
            ->addText('affiliate_name')
            ->setLabel('Affiliate Name');

        $affiliateRepeater
            ->addText('affiliate_hash_id')
            ->setLabel('Affiliate Hash ID');

        $affiliateRepeater
            ->addImage('affiliate_logo')
            ->setLabel('Affiliate Logo')
            ->setConfig("return_format", 'url')
            ->setConfig("preview_size", 'medium');

        $affiliateRepeater
            ->addText('promo_code')
            ->setLabel('Promo Code');

        return $fields->build();
    }
}
