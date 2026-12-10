<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogSeo\Test\Unit\Plugin\Framework\Pricing\Render;

use Infrangible\CatalogSeo\Plugin\Framework\Pricing\Render\RendererPool;
use Infrangible\CatalogSeo\Test\Unit\ConfigTestCase;
use Magento\Framework\Pricing\Amount\AmountInterface;
use Magento\Framework\Pricing\Render\RendererPool as Subject;

/**
 * Tests the microdata of the prices of product pages.
 */
class RendererPoolTest extends ConfigTestCase
{
    /**
     * With the structured data of products, the amounts have no microdata of the offer.
     */
    public function testSwitchesOffTheMicrodataOfTheOffer(): void
    {
        $subject = $this->createStub(Subject::class);
        $amount = $this->createStub(AmountInterface::class);
        $data = ['schema' => true, 'price_type' => 'finalPrice'];

        $plugin = new RendererPool($this->createConfig(['infrangible_catalogseo/rich_snippets/product' => '1']));

        $this->assertSame(
            [$amount, null, null, ['schema' => false, 'price_type' => 'finalPrice']],
            $plugin->beforeCreateAmountRender($subject, $amount, null, null, $data)
        );
        $this->assertSame(
            [$amount, null, null, ['price_type' => 'finalPrice']],
            $plugin->beforeCreateAmountRender($subject, $amount, null, null, ['price_type' => 'finalPrice'])
        );

        $plugin = new RendererPool($this->createConfig([]));

        $this->assertSame(
            [$amount, null, null, $data],
            $plugin->beforeCreateAmountRender($subject, $amount, null, null, $data)
        );
    }
}
