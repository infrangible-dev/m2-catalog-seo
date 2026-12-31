<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogSeo\Test\Unit\Model;

use FeWeDev\Base\Variables;
use Infrangible\CatalogSeo\Model\Robots;
use Magento\Framework\DataObject;
use Magento\Framework\View\Page\Config;
use PHPUnit\Framework\TestCase;

/**
 * Tests the own robots of products, categories and CMS pages.
 */
class RobotsTest extends TestCase
{
    /**
     * The own value replaces the default of the store view.
     */
    public function testAppliesTheOwnValue(): void
    {
        $pageConfig = $this->createMock(Config::class);
        $pageConfig->expects($this->once())->method('setRobots')->with('NOINDEX,FOLLOW');

        (new Robots(new Variables()))->apply($pageConfig, new DataObject(['meta_robots' => 'NOINDEX,FOLLOW']));
    }

    /**
     * Without an own value, the default of the store view stays.
     */
    public function testKeepsTheDefault(): void
    {
        $pageConfig = $this->createMock(Config::class);
        $pageConfig->expects($this->never())->method('setRobots');

        $robots = new Robots(new Variables());

        $robots->apply($pageConfig, new DataObject());
        $robots->apply($pageConfig, new DataObject(['meta_robots' => '']));
    }

    /**
     * Only NOINDEX keeps a page out of the search results.
     */
    public function testNoIndex(): void
    {
        $robots = new Robots(new Variables());

        $this->assertTrue($robots->isNoIndex('NOINDEX,FOLLOW'));
        $this->assertTrue($robots->isNoIndex('NOINDEX, NOFOLLOW'));
        $this->assertFalse($robots->isNoIndex('INDEX,NOFOLLOW'));
        $this->assertFalse($robots->isNoIndex(null));
    }
}
