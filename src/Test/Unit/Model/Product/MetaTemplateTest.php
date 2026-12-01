<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogSeo\Test\Unit\Model\Product;

use Infrangible\CatalogSeo\Model\Product\MetaTemplate;
use Infrangible\CatalogSeo\Model\StructuredData\ProductAttributes;
use Infrangible\CatalogSeo\Model\Text;
use Magento\Catalog\Model\Product;
use PHPUnit\Framework\TestCase;

/**
 * Tests the texts of products from templates.
 */
class MetaTemplateTest extends TestCase
{
    /**
     * Renders the template with the attribute values by code.
     *
     * @param string $template
     * @param array<string, string> $attributeValues
     *
     * @return string
     */
    private function render(string $template, array $attributeValues): string
    {
        $productAttributes = $this->createStub(ProductAttributes::class);
        $productAttributes->method('getAttributeValue')->willReturnCallback(
            fn(Product $product, string $attributeCode): string => $attributeValues[ $attributeCode ] ?? ''
        );

        return (new MetaTemplate($productAttributes, new Text()))->render(
            $this->createStub(Product::class),
            $template
        );
    }

    /**
     * Placeholders get the values of the attributes, numbers without trailing zeros.
     */
    public function testReplacesThePlaceholders(): void
    {
        $this->assertSame(
            'Soft Waves – Original Painting, 80 x 60.5 cm | Art',
            $this->render(
                '{{name}} – Original Painting, {{ width }} x {{height}} cm | Art',
                ['name' => 'Soft Waves', 'width' => '80.0000', 'height' => '60.5000']
            )
        );
        $this->assertSame('Name | Shop', $this->render('{{name}}  {{missing}} | Shop', ['name' => 'Name']));
    }

    /**
     * Sections in square brackets are left out if one of their own placeholders has no value.
     */
    public function testLeavesOutSectionsWithoutValues(): void
    {
        $template = '"{{name}}" by Johanna[: {{technique}}[ on {{support}}][, {{width}} x {{height}} cm]]. Unique.';

        $this->assertSame(
            '"Ginkgo" by Johanna: Acrylic, Ink on Canvas, 60 x 90 cm. Unique.',
            $this->render(
                $template,
                [
                    'name'      => 'Ginkgo',
                    'technique' => 'Acrylic, Ink',
                    'support'   => 'Canvas',
                    'width'     => '60',
                    'height'    => '90'
                ]
            )
        );
        $this->assertSame(
            '"Ginkgo" by Johanna: Acrylic, 60 x 90 cm. Unique.',
            $this->render($template, ['name' => 'Ginkgo', 'technique' => 'Acrylic', 'width' => '60', 'height' => '90'])
        );
        $this->assertSame(
            '"Ginkgo" by Johanna. Unique.',
            $this->render($template, ['name' => 'Ginkgo', 'support' => 'Canvas', 'width' => '60', 'height' => '90'])
        );
    }

    /**
     * Brackets without section and incomplete placeholders stay text.
     */
    public function testKeepsOtherText(): void
    {
        $this->assertSame('a] {{b', $this->render('a] {{b', []));
        $this->assertSame('x', $this->render('x[ unclosed {{name}}', []));
    }
}
