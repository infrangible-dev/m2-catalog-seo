<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogSeo\Test\Unit\Plugin\Catalog\Helper\Product;

use FeWeDev\Base\Variables;
use Infrangible\CatalogSeo\Model\Product\MetaTemplate;
use Infrangible\CatalogSeo\Model\Robots;
use Infrangible\CatalogSeo\Plugin\Catalog\Helper\Product\View;
use Infrangible\CatalogSeo\Test\Unit\ConfigTestCase;
use Magento\Catalog\Helper\Data as CatalogHelper;
use Magento\Catalog\Helper\Product\View as Subject;
use Magento\Catalog\Model\Product;
use Magento\Framework\View\Page\Config as PageConfig;
use Magento\Framework\View\Page\Title;
use Magento\Framework\View\Result\Page as ResultPage;

/**
 * Tests the meta title and description of product pages from the templates.
 */
class ViewTest extends ConfigTestCase
{
    /**
     * Runs the plugin for a product with its meta data and returns the title and description it set.
     *
     * @param array<string, string> $settings
     * @param array<string, string> $productData
     *
     * @return array{0: string|null, 1: string|null} the title and the description, null if not set
     */
    private function runPlugin(array $settings, array $productData): array
    {
        $product = $this->createStub(Product::class);
        $product->method('getData')->willReturnCallback(fn(string $key): ?string => $productData[ $key ] ?? null);

        $catalogHelper = $this->createStub(CatalogHelper::class);
        $catalogHelper->method('getProduct')->willReturn($product);

        $metaTemplate = $this->createStub(MetaTemplate::class);
        $metaTemplate->method('render')->willReturnCallback(
            fn(Product $product, string $template): string => 'rendered ' . $template
        );

        $values = ['title' => null, 'description' => null];

        $title = $this->createStub(Title::class);
        $title->method('set')->willReturnCallback(
            function (string $text) use (&$values): void {
                $values[ 'title' ] = $text;
            }
        );

        $pageConfig = $this->createStub(PageConfig::class);
        $pageConfig->method('getTitle')->willReturn($title);
        $pageConfig->method('setDescription')->willReturnCallback(
            function (string $text) use (&$values): void {
                $values[ 'description' ] = $text;
            }
        );

        $resultPage = $this->createStub(ResultPage::class);
        $resultPage->method('getConfig')->willReturn($pageConfig);

        $subject = $this->createStub(Subject::class);

        $plugin = new View(
            $this->createConfig($settings),
            $metaTemplate,
            $catalogHelper,
            new Robots(new Variables())
        );

        $this->assertSame($subject, $plugin->afterPrepareAndRender($subject, $subject, $resultPage));

        return [$values[ 'title' ], $values[ 'description' ]];
    }

    /**
     * Products without meta title and description get those of the templates.
     */
    public function testSetsTheTextsOfTheTemplates(): void
    {
        $settings = [
            'infrangible_catalogseo/page/product_meta_title'       => '{{name}} | Shop',
            'infrangible_catalogseo/page/product_meta_description' => '{{name}} from the shop'
        ];

        $this->assertSame(
            ['rendered {{name}} | Shop', 'rendered {{name}} from the shop'],
            $this->runPlugin($settings, ['meta_title' => ' '])
        );
        $this->assertSame(
            [null, 'rendered {{name}} from the shop'],
            $this->runPlugin($settings, ['meta_title' => 'Own Title'])
        );
        $this->assertSame(
            [null, null],
            $this->runPlugin($settings, ['meta_title' => 'Own', 'meta_description' => 'Own'])
        );
    }

    /**
     * Without templates, Magento's title and description stay.
     */
    public function testKeepsTheTextsOfMagentoWithoutTemplates(): void
    {
        $this->assertSame([null, null], $this->runPlugin([], []));
    }
}
