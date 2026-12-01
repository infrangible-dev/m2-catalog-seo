<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogSeo\Test\Unit\Observer;

use Infrangible\CatalogSeo\Model\Product\MetaTemplate;
use Infrangible\CatalogSeo\Observer\InfrangibleAiVisibilityProductDescription;
use Infrangible\CatalogSeo\Test\Unit\ConfigTestCase;
use Magento\Catalog\Model\Product;
use Magento\Framework\DataObject;
use Magento\Framework\Event;
use Magento\Framework\Event\Observer;

/**
 * Tests the description of products for Infrangible AI Visibility.
 */
class InfrangibleAiVisibilityProductDescriptionTest extends ConfigTestCase
{
    /**
     * Runs the observer with the template and the description of the transport object and returns the description.
     *
     * @param string $template
     * @param string $description
     *
     * @return mixed
     */
    private function observe(string $template, string $description): mixed
    {
        $metaTemplate = $this->createStub(MetaTemplate::class);
        $metaTemplate->method('render')->willReturnCallback(
            fn(Product $product, string $template): string => 'rendered ' . $template
        );

        $transport = new DataObject(['description' => $description]);

        $observer = new Observer(
            [
                'event' => new Event(
                    ['product' => $this->createStub(Product::class), 'transport' => $transport]
                )
            ]
        );

        (new InfrangibleAiVisibilityProductDescription(
            $this->createConfig(['infrangible_catalogseo/page/product_meta_description' => $template]),
            $metaTemplate
        ))->execute($observer);

        return $transport->getData('description');
    }

    /**
     * Products without description get the text of the template; descriptions of others stay.
     */
    public function testSetsTheTextOfTheTemplate(): void
    {
        $this->assertSame('rendered {{name}} by me', $this->observe('{{name}} by me', ''));
        $this->assertSame('Other', $this->observe('{{name}} by me', 'Other'));
        $this->assertSame('', $this->observe('', ''));
    }
}
