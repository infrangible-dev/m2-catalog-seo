<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogSeo\Test\Unit\Model\System\Message;

use Infrangible\CatalogSeo\Model\StructuredData\Problems;
use Infrangible\CatalogSeo\Model\System\Message\StructuredData;
use Magento\Framework\AuthorizationInterface;
use Magento\Framework\Escaper;
use Magento\Framework\Notification\MessageInterface;
use Magento\Framework\UrlInterface;
use PHPUnit\Framework\TestCase;

/**
 * Tests the message of the admin about the problems of the structured data.
 */
class StructuredDataTest extends TestCase
{
    /**
     * Creates the message with the numbers of products.
     *
     * @param int $critical
     * @param int $warning
     * @param bool $allowed whether the admin user may see the report
     *
     * @return StructuredData
     */
    private function createMessage(int $critical, int $warning, bool $allowed = true): StructuredData
    {
        $problems = $this->createStub(Problems::class);
        $problems->method('getProductCounts')->willReturn(['critical' => $critical, 'warning' => $warning]);

        $authorization = $this->createStub(AuthorizationInterface::class);
        $authorization->method('isAllowed')->willReturn($allowed);

        $urlBuilder = $this->createStub(UrlInterface::class);
        $urlBuilder->method('getUrl')->willReturn('https://shop.test/admin/catalog_seo/report/index/');

        $escaper = $this->createStub(Escaper::class);
        $escaper->method('escapeHtml')->willReturnCallback(fn(string $text): string => htmlspecialchars($text));
        $escaper->method('escapeUrl')->willReturnCallback(fn(string $url): string => htmlspecialchars($url));

        return new StructuredData($problems, $authorization, $urlBuilder, $escaper);
    }

    /**
     * The message names the numbers of products and links to the report; critical problems make it major.
     */
    public function testShowsTheNumbersOfProducts(): void
    {
        $message = $this->createMessage(2, 3);

        $this->assertTrue($message->isDisplayed());
        $this->assertSame(MessageInterface::SEVERITY_MAJOR, $message->getSeverity());
        $this->assertSame('infrangible_catalogseo_structured_data_2_3', $message->getIdentity());
        $this->assertSame(
            'Structured data for Google: 2 products with critical problems, 3 products with warnings. ' .
            '<a href="https://shop.test/admin/catalog_seo/report/index/">Show the problems</a>',
            $message->getText()
        );

        $this->assertSame(MessageInterface::SEVERITY_MINOR, $this->createMessage(0, 3)->getSeverity());
    }

    /**
     * Without problems or without the permission for the report, there is no message.
     */
    public function testIsHiddenWithoutProblemsOrPermission(): void
    {
        $this->assertFalse($this->createMessage(0, 0)->isDisplayed());
        $this->assertFalse($this->createMessage(2, 3, false)->isDisplayed());
    }
}
