<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogSeo\Test\Unit\Model\StructuredData;

use FeWeDev\Base\Variables;
use Infrangible\CatalogSeo\Model\StructuredData\ProductAttributes;
use Infrangible\CatalogSeo\Model\Text;
use Infrangible\CatalogSeo\Test\Unit\ConfigTestCase;
use Infrangible\Core\Helper\Attribute;
use Magento\Catalog\Model\Product;
use Magento\Eav\Model\Entity\Attribute as EavAttribute;
use Magento\Framework\Exception\NoSuchEntityException;

/**
 * Tests the values of the product properties.
 */
class ProductAttributesTest extends ConfigTestCase
{
    /**
     * Creates the reader with the settings, the attributes by ID and the values of product 5 in store 1 by code.
     *
     * @param array<string, string> $values
     * @param array<int, string> $attributeCodes
     * @param array<string, mixed> $attributeValues
     *
     * @return ProductAttributes
     */
    private function createProductAttributes(
        array $values,
        array $attributeCodes,
        array $attributeValues
    ): ProductAttributes {
        $attributes = [];

        foreach ($attributeCodes as $attributeId => $attributeCode) {
            $attributes[ $attributeId ] = $this->createAttribute((string)$attributeId, $attributeCode);
        }

        $missingAttribute = $this->createAttribute(null, null);

        $attributeHelper = $this->createStub(Attribute::class);
        $attributeHelper->method('loadAttribute')->willReturnCallback(
            fn(int $attributeId): EavAttribute => $attributes[ $attributeId ] ?? $missingAttribute
        );
        $attributeHelper->method('getProductAttributeValue')->willReturnCallback(
            function (int $productId, string $attributeCode, int $storeId) use ($attributeValues): mixed {
                if (! array_key_exists($attributeCode, $attributeValues)) {
                    throw new NoSuchEntityException();
                }

                return $productId === 5 && $storeId === 1 ? $attributeValues[ $attributeCode ] : null;
            }
        );

        return new ProductAttributes($this->createConfig($values), $attributeHelper, new Text(), new Variables());
    }

    /**
     * Creates an attribute, without ID if it does not exist.
     *
     * @param string|null $attributeId
     * @param string|null $attributeCode
     *
     * @return EavAttribute
     */
    private function createAttribute(?string $attributeId, ?string $attributeCode): EavAttribute
    {
        $attribute = $this->createStub(EavAttribute::class);
        $attribute->method('getId')->willReturn($attributeId);
        $attribute->method('getAttributeCode')->willReturn($attributeCode);

        return $attribute;
    }

    /**
     * Creates product 5 of store 1.
     *
     * @return Product
     */
    private function createProduct(): Product
    {
        $product = $this->createStub(Product::class);
        $product->method('getId')->willReturn('5');
        $product->method('getStoreId')->willReturn('1');

        return $product;
    }

    /**
     * The value comes from the chosen attribute, else from the fallback, else from the attribute of the property.
     */
    public function testReadsTheChosenThenTheFallbackAttribute(): void
    {
        $settings = [
            'infrangible_catalogseo/rich_snippets/brand'                     => '1',
            'infrangible_catalogseo/rich_snippets/brand_attribute_id'        => '83',
            'infrangible_catalogseo/rich_snippets/brand_attribute_id_backup' => '84'
        ];

        $productAttributes = $this->createProductAttributes(
            $settings,
            [83 => 'manufacturer', 84 => 'vendor'],
            ['manufacturer' => 'Luma', 'vendor' => 'Fallback', 'brand' => 'Brand']
        );

        $this->assertTrue($productAttributes->isEnabled('brand'));
        $this->assertFalse($productAttributes->isEnabled('color'));
        $this->assertSame('Luma', $productAttributes->getValue($this->createProduct(), 'brand'));

        $productAttributes = $this->createProductAttributes(
            $settings,
            [83 => 'manufacturer', 84 => 'vendor'],
            ['manufacturer' => ' ', 'vendor' => '<b>Fallback</b>', 'brand' => 'Brand']
        );

        $this->assertSame('Fallback', $productAttributes->getValue($this->createProduct(), 'brand'));

        $productAttributes = $this->createProductAttributes($settings, [], ['brand' => ['Red', 'Blue']]);

        $this->assertSame('Red, Blue', $productAttributes->getValue($this->createProduct(), 'brand'));
        $this->assertSame('', $productAttributes->getValue($this->createProduct(), 'gtin'));
    }

    /**
     * Without value of the attributes, the property has the value of the setting "Default Value".
     */
    public function testReturnsTheDefaultValue(): void
    {
        $productAttributes = $this->createProductAttributes(
            ['infrangible_catalogseo/rich_snippets/brand_default' => ' Art by Johanna '],
            [],
            ['brand' => '']
        );

        $this->assertSame('Art by Johanna', $productAttributes->getValue($this->createProduct(), 'brand'));
        $this->assertSame('', $productAttributes->getValue($this->createProduct(), 'gtin'));

        $productAttributes = $this->createProductAttributes(
            ['infrangible_catalogseo/rich_snippets/brand_default' => 'Art by Johanna'],
            [],
            ['brand' => 'Luma']
        );

        $this->assertSame('Luma', $productAttributes->getValue($this->createProduct(), 'brand'));
    }

    /**
     * The settings hold the codes of the attributes; IDs of settings saved before version 2.1.0 still work.
     */
    public function testReadsTheAttributesByCodeOrId(): void
    {
        $productAttributes = $this->createProductAttributes(
            [
                'infrangible_catalogseo/rich_snippets/material_attribute_id'        => 'artwork_support',
                'infrangible_catalogseo/rich_snippets/material_attribute_id_backup' => '84',
                'infrangible_catalogseo/rich_snippets/color_attribute_id'           => '99'
            ],
            [84 => 'fabric'],
            ['artwork_support' => 'Canvas', 'fabric' => 'Cotton', 'color' => 'Red']
        );

        $this->assertSame('Canvas', $productAttributes->getValue($this->createProduct(), 'material'));
        $this->assertSame('Red', $productAttributes->getValue($this->createProduct(), 'color'));

        $productAttributes = $this->createProductAttributes(
            [
                'infrangible_catalogseo/rich_snippets/material_attribute_id'        => 'artwork_support',
                'infrangible_catalogseo/rich_snippets/material_attribute_id_backup' => '84'
            ],
            [84 => 'fabric'],
            ['artwork_support' => '', 'fabric' => 'Cotton']
        );

        $this->assertSame('Cotton', $productAttributes->getValue($this->createProduct(), 'material'));
    }
}
