<?php

namespace App\Fields;

use StoutLogic\AcfBuilder\FieldsBuilder;

/**
 * Product fields.
 *
 * Adds fields for products including name, points, description,
 * display settings, images, and options.
 */
class ProductsFields
{
    /**
     * The field group.
     * Builds and returns the ACF field group configuration for products.
     *
     * @return array<string, mixed> Field group configuration array
     */
    public function fields(): array
    {
        $fields = new FieldsBuilder('betus_mall_products', ['title' => 'Betus Mall']);
        $fields->setLocation('post_type', '==', 'product');

        $fields
            ->addText('product_name')
            ->setLabel('Product Name')
            ->setRequired();

        $fields
            ->addNumber('product_points')
            ->setLabel('Product Points')
            ->setRequired();

        $fields
            ->addWysiwyg('product_description')
            ->setLabel('Product Description')
            ->setConfig('tabs', 'all')
            ->setConfig('toolbar', 'basic')
            ->setConfig('media_upload', true);

        $fields
            ->addSelect('display_product')
            ->setLabel('Display Product')
            ->addChoices([
                'Yes' => 'Yes',
                'No' => 'No',
            ])
            ->setDefaultValue('Yes');

        // Product images repeater
        $imagesRepeater = $fields
            ->addRepeater('product_images')
            ->setLabel('Product Images')
            ->setConfig("layout", 'table');

        $imagesRepeater
            ->addImage('product_image')
            ->setLabel('Product Image')
            ->setConfig("return_format", 'url')
            ->setConfig("preview_size", 'medium');

        $imagesRepeater
            ->addText('product_alt')
            ->setLabel('Product ALT');

        // Options repeater
        $optionsRepeater = $fields
            ->addRepeater('options')
            ->setLabel('Options')
            ->setConfig("layout", 'table');

        $optionsRepeater
            ->addText('option_name')
            ->setLabel('Option Name')
            ->setRequired();

        $valuesRepeater = $optionsRepeater
            ->addRepeater('values')
            ->setLabel('Values')
            ->setConfig("layout", 'table');

        $valuesRepeater
            ->addText('value')
            ->setLabel('Value')
            ->setRequired();

        $valuesRepeater
            ->addText('label')
            ->setLabel('Label');

        return $fields->build();
    }
}