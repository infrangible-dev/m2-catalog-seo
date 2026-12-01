<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogSeo\Test\Unit\ViewModel;

use Infrangible\CatalogSeo\Model\Text;
use Infrangible\CatalogSeo\Test\Unit\ConfigTestCase;
use Infrangible\CatalogSeo\ViewModel\OpenGraph;
use Magento\Catalog\Model\Product;
use Magento\Framework\View\Page\Config as PageConfig;

/**
 * Tests the Open Graph description of product pages.
 */
class OpenGraphTest extends ConfigTestCase
{
    /**
     * Returns the description of a product with the short description on a page with the meta description.
     *
     * @param string|null $shortDescription
     * @param string $metaDescription
     *
     * @return string
     */
    private function getDescription(?string $shortDescription, string $metaDescription): string
    {
        $pageConfig = $this->createStub(PageConfig::class);
        $pageConfig->method('getDescription')->willReturn($metaDescription);

        $product = $this->createStub(Product::class);
        $product->method('getData')->willReturnCallback(
            fn(string $key): ?string => $key === 'short_description' ? $shortDescription : null
        );

        $openGraph = new OpenGraph(
            $pageConfig,
            new Text(),
            $this->createConfig(['infrangible_catalogseo/page/title_max_description' => '20'])
        );

        return $openGraph->getProductDescription($product);
    }

    /**
     * The short description comes first, the meta description of the page is the fallback, both shortened.
     */
    public function testUsesTheShortDescriptionThenTheMetaDescription(): void
    {
        $this->assertSame('A bag', $this->getDescription('<p>A bag</p>', 'Meta'));
        $this->assertSame('An original painting', $this->getDescription(null, 'An original painting on canvas'));
        $this->assertSame('', $this->getDescription('', ''));
    }
}
