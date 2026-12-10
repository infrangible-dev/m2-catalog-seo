<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogSeo\Test\Unit\Plugin\Framework\View\Page;

use Infrangible\CatalogSeo\Model\Text;
use Infrangible\CatalogSeo\Plugin\Framework\View\Page\Config;
use Infrangible\CatalogSeo\Test\Unit\ConfigTestCase;
use Magento\Framework\View\Page\Config as PageConfig;

/**
 * Tests the attributes of the body of product pages.
 */
class ConfigTest extends ConfigTestCase
{
    /** The attributes of the body of product pages. */
    private const BODY_ATTRIBUTES = [
        'id'        => 'html-body',
        'itemtype'  => 'http://schema.org/Product',
        'itemscope' => 'itemscope',
        'class'     => 'catalog-product-view'
    ];

    /**
     * With the structured data of products, the body has no microdata of the product.
     */
    public function testRemovesTheMicrodataOfTheProduct(): void
    {
        $plugin = new Config(
            $this->createConfig(['infrangible_catalogseo/rich_snippets/product' => '1']),
            new Text()
        );
        $pageConfig = $this->createStub(PageConfig::class);

        $this->assertSame(
            ['id' => 'html-body', 'class' => 'catalog-product-view'],
            $plugin->afterGetElementAttributes($pageConfig, self::BODY_ATTRIBUTES, PageConfig::ELEMENT_TYPE_BODY)
        );
        $this->assertSame(
            self::BODY_ATTRIBUTES,
            $plugin->afterGetElementAttributes($pageConfig, self::BODY_ATTRIBUTES, PageConfig::ELEMENT_TYPE_HTML)
        );
        $this->assertSame(
            ['itemtype' => 'http://schema.org/Recipe', 'itemscope' => 'itemscope'],
            $plugin->afterGetElementAttributes(
                $pageConfig,
                ['itemtype' => 'http://schema.org/Recipe', 'itemscope' => 'itemscope'],
                PageConfig::ELEMENT_TYPE_BODY
            )
        );
    }

    /**
     * Without the structured data of products, the body keeps the microdata of the product.
     */
    public function testKeepsTheMicrodataWithoutStructuredData(): void
    {
        $plugin = new Config($this->createConfig([]), new Text());

        $this->assertSame(
            self::BODY_ATTRIBUTES,
            $plugin->afterGetElementAttributes(
                $this->createStub(PageConfig::class),
                self::BODY_ATTRIBUTES,
                PageConfig::ELEMENT_TYPE_BODY
            )
        );
    }
}
