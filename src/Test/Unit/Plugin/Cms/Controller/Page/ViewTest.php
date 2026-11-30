<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogSeo\Test\Unit\Plugin\Cms\Controller\Page;

use FeWeDev\Base\Variables;
use Infrangible\CatalogSeo\Plugin\Cms\Controller\Index\Index;
use Infrangible\CatalogSeo\Plugin\Cms\Controller\Page\View;
use Infrangible\CatalogSeo\Test\Unit\ConfigTestCase;
use Magento\Cms\Controller\Index\Index as IndexController;
use Magento\Cms\Controller\Page\View as ViewController;
use Magento\Cms\Helper\Page as PageHelper;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\Result\Forward;
use Magento\Framework\View\Page\Config;
use Magento\Framework\View\Result\Page;

/**
 * Tests the canonical links of CMS pages and of the home page.
 */
class ViewTest extends ConfigTestCase
{
    /**
     * Creates a page result whose config expects the canonical link.
     *
     * @param string|null $url the expected URL, null if no link is expected
     *
     * @return Page
     */
    private function createPage(?string $url): Page
    {
        $config = $this->createMock(Config::class);

        if ($url === null) {
            $config->expects($this->never())->method('addRemotePageAsset');
        } else {
            $config->expects($this->once())->method('addRemotePageAsset')->with(
                $url,
                'canonical',
                ['attributes' => ['rel' => 'canonical']]
            );
        }

        $page = $this->createStub(Page::class);
        $page->method('getConfig')->willReturn($config);

        return $page;
    }

    /**
     * CMS pages get their URL as canonical link if enabled.
     */
    public function testAddsTheCanonicalLinkOfCmsPages(): void
    {
        $request = $this->createStub(RequestInterface::class);
        $request->method('getParam')->willReturnCallback(
            fn(string $key, mixed $default = null): mixed => $key === 'page_id' ? '3' : $default
        );

        $controller = $this->createStub(ViewController::class);
        $controller->method('getRequest')->willReturn($request);

        $pageHelper = $this->createStub(PageHelper::class);
        $pageHelper->method('getPageUrl')->willReturnCallback(
            fn(?string $pageId): ?string => $pageId === '3' ? 'https://shop.test/about-us' : null
        );

        $plugin = new View(
            $this->createConfig(['infrangible_catalogseo/page/cms_canonical_tag' => '1']),
            $pageHelper,
            new Variables()
        );

        $page = $this->createPage('https://shop.test/about-us');
        $this->assertSame($page, $plugin->afterExecute($controller, $page));

        $forward = $this->createStub(Forward::class);
        $this->assertSame($forward, $plugin->afterExecute($controller, $forward));

        $plugin = new View($this->createConfig([]), $pageHelper, new Variables());
        $plugin->afterExecute($controller, $this->createPage(null));
    }

    /**
     * The home page gets the base URL as canonical link if enabled.
     */
    public function testAddsTheCanonicalLinkOfTheHomePage(): void
    {
        $values = ['infrangible_catalogseo/page/home_canonical_tag' => '1'];
        $plugin = new Index($this->createConfig($values), $this->createStoreHelper($values));

        $plugin->afterExecute($this->createStub(IndexController::class), $this->createPage('https://shop.test/'));

        $plugin = new Index($this->createConfig([]), $this->createStoreHelper([]));

        $plugin->afterExecute($this->createStub(IndexController::class), $this->createPage(null));
    }
}
