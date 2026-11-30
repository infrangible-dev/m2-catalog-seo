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
use Infrangible\CatalogSeo\Plugin\Framework\View\Page\Title;
use Infrangible\CatalogSeo\Test\Unit\ConfigTestCase;
use Magento\Framework\View\Page\Config as PageConfig;
use Magento\Framework\View\Page\Title as PageTitle;

/**
 * Tests the shortening of the titles and descriptions of the pages.
 */
class TitleTest extends ConfigTestCase
{
    /**
     * The title and the meta title are shortened to their maximum length, the description to its own.
     */
    public function testShortensTitlesAndDescriptions(): void
    {
        $config = $this->createConfig(
            [
                'infrangible_catalogseo/page/title_max_length'      => '20',
                'infrangible_catalogseo/page/title_max_description' => '12'
            ]
        );

        $titlePlugin = new Title($config, new Text());
        $configPlugin = new Config($config, new Text());
        $pageConfig = $this->createStub(PageConfig::class);

        $this->assertSame(
            'Joust Duffle Bag',
            $titlePlugin->afterGet($this->createStub(PageTitle::class), 'Joust Duffle Bag | Luma Store')
        );
        $this->assertSame('Joust Duffle Bag', $configPlugin->afterGetMetaTitle($pageConfig, 'Joust Duffle Bag'));
        $this->assertNull($configPlugin->afterGetMetaTitle($pageConfig, null));
        $this->assertSame('The sporty', $configPlugin->afterGetDescription($pageConfig, 'The sporty Joust Duffle Bag'));
        $this->assertNull($configPlugin->afterGetDescription($pageConfig, null));
    }

    /**
     * Without maximum length the title stays complete.
     */
    public function testKeepsTitlesWithoutLimit(): void
    {
        $titlePlugin = new Title($this->createConfig([]), new Text());

        $this->assertSame(
            'Joust Duffle Bag | Luma Store',
            $titlePlugin->afterGet($this->createStub(PageTitle::class), 'Joust Duffle Bag | Luma Store')
        );
    }
}
